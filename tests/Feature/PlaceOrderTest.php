<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Tests\TestCase;

class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
    }

    /**
     * Chặn chạy RefreshDatabase nếu môi trường không phải sqlite :memory:.
     */
    protected function beforeRefreshingDatabase(): void
    {
        if (
            config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
        ) {
            $this->fail('Từ chối chạy test vì database không phải môi trường sqlite :memory: độc lập.');
        }
    }

    private function customer(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'customer',
            'is_active' => true,
        ], $overrides));
    }

    private function product(array $overrides = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'thiet-bi'], ['name' => 'Thiết bị']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Sản phẩm ' . uniqid(),
            'slug' => 'san-pham-' . uniqid(),
            'price' => '1000000.00',
            'cost_price' => '654321.00',
            'stock_quantity' => 10,
            'status' => 'active',
        ], $overrides));
    }

    private function addToCart(User $user, Product $product, int $quantity = 1): CartItem
    {
        $cart = $user->cart()->first() ?? $user->cart()->create();

        return $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => $quantity,
        ]);
    }

    private function address(User $user, array $overrides = []): Address
    {
        $address = $user->addresses()->make(array_merge([
            'recipient_name' => 'Nguyễn Văn Nhận',
            'phone' => '0901234567',
            'address' => '42 Nguyễn Huệ, Bến Nghé, Quận 1, TP.HCM',
            'is_default' => true,
        ], $overrides));
        $address->save();

        return $address;
    }

    private function openCheckoutAndGetToken(User $customer): string
    {
        $response = $this->actingAs($customer)->get(route('checkout.index'));
        $response->assertStatus(200);

        return (string) $response->viewData('checkoutToken');
    }

    public function test_customer_can_place_single_and_multiple_product_orders_successfully(): void
    {
        // 1. Đặt hàng với 1 sản phẩm (bao gồm cost_price có giá trị)
        $customer1 = $this->customer();
        $addr1 = $this->address($customer1, [
            'recipient_name' => 'Trần Minh An',
            'phone' => '0912345678',
            'address' => '12 Lê Lợi, Quận 1, TP.HCM',
        ]);
        $p1 = $this->product([
            'name' => 'iPhone 16 Pro',
            'price' => '25000000.00',
            'cost_price' => '21111111.00',
            'stock_quantity' => 5,
        ]);
        $this->addToCart($customer1, $p1, 2);
        $token1 = $this->openCheckoutAndGetToken($customer1);

        $response1 = $this->actingAs($customer1)->post(route('checkout.store'), [
            'address_id' => $addr1->id,
            'note' => '  Giao giờ hành chính  ',
            'checkout_token' => $token1,
        ]);

        $order1 = Order::query()->where('user_id', $customer1->id)->firstOrFail();
        $response1->assertRedirect(route('orders.success', $order1->id));

        $this->assertMatchesRegularExpression('/^DZ-\d{8}-[A-Z0-9]{8}$/', $order1->order_code);
        $this->assertSame('Trần Minh An', $order1->recipient_name);
        $this->assertSame('0912345678', $order1->recipient_phone);
        $this->assertSame('12 Lê Lợi, Quận 1, TP.HCM', $order1->shipping_address);
        $this->assertSame('Giao giờ hành chính', $order1->note);
        $this->assertSame('50000000.00', $order1->subtotal);
        $this->assertSame('0.00', $order1->shipping_fee);
        $this->assertSame('50000000.00', $order1->total_amount);
        $this->assertSame('cod', $order1->payment_method);
        $this->assertSame('unpaid', $order1->payment_status);
        $this->assertSame('pending', $order1->status);
        $this->assertNull($order1->completed_at);
        $this->assertNull($order1->cancelled_at);
        $this->assertNull($order1->cancelled_by);
        $this->assertNull($order1->cancel_reason);

        $item1 = $order1->items()->firstOrFail();
        $this->assertSame($p1->id, $item1->product_id);
        $this->assertSame('iPhone 16 Pro', $item1->product_name);
        $this->assertSame('25000000.00', $item1->price);
        $this->assertSame('21111111.00', $item1->cost_price);
        $this->assertSame(2, $item1->quantity);
        $this->assertSame('50000000.00', $item1->subtotal);

        $this->assertSame(3, $p1->fresh()->stock_quantity);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('carts', ['user_id' => $customer1->id]);

        // Badge giỏ hàng cập nhật về 0 (không hiển thị badge số trên storefront)
        $this->actingAs($customer1)
            ->get(route('shop.index'))
            ->assertStatus(200)
            ->assertDontSee('dz-cart-badge');

        // 2. Đặt hàng với nhiều sản phẩm (có cả cost_price null)
        $customer2 = $this->customer();
        $addr2 = $this->address($customer2, ['recipient_name' => 'Lê Bình']);
        $p2 = $this->product([
            'name' => 'Chuột không dây',
            'price' => '19999.50',
            'cost_price' => '12345.00',
            'stock_quantity' => 10,
        ]);
        $p3 = $this->product([
            'name' => 'Cáp sạc USB-C',
            'price' => '100000.25',
            'cost_price' => null,
            'stock_quantity' => 8,
        ]);
        $this->addToCart($customer2, $p2, 3);
        $this->addToCart($customer2, $p3, 2);
        $token2 = $this->openCheckoutAndGetToken($customer2);

        $this->actingAs($customer2)->post(route('checkout.store'), [
            'address_id' => $addr2->id,
            'checkout_token' => $token2,
        ])->assertRedirect();

        $order2 = Order::query()->where('user_id', $customer2->id)->firstOrFail();
        $this->assertSame('259999.00', $order2->subtotal);
        $this->assertSame('0.00', $order2->shipping_fee);
        $this->assertSame('259999.00', $order2->total_amount);
        $this->assertCount(2, $order2->items);
        $this->assertNull($order2->items->where('product_id', $p3->id)->first()->cost_price);
        $this->assertSame(7, $p2->fresh()->stock_quantity);
        $this->assertSame(6, $p3->fresh()->stock_quantity);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(2, Cart::count());
    }

    public function test_validation_access_control_and_spoofing_protection(): void
    {
        $owner = $this->customer();
        $otherCustomer = $this->customer();
        $ownerAddr = $this->address($owner);
        $otherAddr = $this->address($otherCustomer, ['recipient_name' => 'Khách Khác']);
        $product = $this->product(['price' => '2000000.00', 'cost_price' => '1555555.00', 'stock_quantity' => 5]);
        $this->addToCart($owner, $product, 2);

        // Guest, Admin, Employee, Customer bị khóa
        $this->post(route('checkout.store'), [])->assertRedirect(route('login'));
        $this->get(route('orders.success', 1))->assertRedirect(route('login'));

        foreach (['admin', 'employee'] as $role) {
            $staff = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($staff)->post(route('checkout.store'), [])->assertStatus(403);
            $this->actingAs($staff)->get(route('orders.success', 1))->assertStatus(403);
        }

        $locked = $this->customer(['is_active' => false]);
        $this->actingAs($locked)->post(route('checkout.store'), [])->assertRedirect(route('login'));
        $this->assertGuest();

        // Mở checkout lấy token hợp lệ
        $token = $this->openCheckoutAndGetToken($owner);

        // Địa chỉ của Customer khác hoặc không tồn tại -> bị từ chối
        $this->actingAs($owner)
            ->post(route('checkout.store'), [
                'address_id' => $otherAddr->id,
                'checkout_token' => $token,
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        $this->actingAs($owner)
            ->post(route('checkout.store'), [
                'address_id' => 999999,
                'checkout_token' => $token,
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        // Input dạng mảng -> bị từ chối an toàn, không lỗi 500 khi render lại checkout
        $this->actingAs($owner)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), [
                'address_id' => [$ownerAddr->id],
                'note' => ['mảng'],
                'checkout_token' => [$token],
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors(['address_id', 'note', 'checkout_token']);

        $this->actingAs($owner)->get(route('checkout.index'))->assertStatus(200);

        // Ghi chú vượt 500 ký tự -> bị từ chối
        $this->actingAs($owner)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), [
                'address_id' => $ownerAddr->id,
                'note' => str_repeat('a', 501),
                'checkout_token' => $token,
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors('note');
        $this->assertSame(0, Order::count());

        // Giả mạo các trường nghiệp vụ nhạy cảm từ request -> bị bỏ qua hoàn toàn
        $freshToken = $this->openCheckoutAndGetToken($owner);
        $this->actingAs($owner)->post(route('checkout.store'), [
            'address_id' => $ownerAddr->id,
            'checkout_token' => $freshToken,
            'user_id' => $otherCustomer->id,
            'order_code' => 'HACKED-999',
            'product_id' => 999,
            'quantity' => 99,
            'price' => 1,
            'cost_price' => 1,
            'subtotal' => 1,
            'shipping_fee' => 99999,
            'total_amount' => 1,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'paid',
            'status' => 'completed',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame($owner->id, $order->user_id);
        $this->assertNotSame('HACKED-999', $order->order_code);
        $this->assertSame('4000000.00', $order->subtotal);
        $this->assertSame('0.00', $order->shipping_fee);
        $this->assertSame('4000000.00', $order->total_amount);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('pending', $order->status);

        $this->actingAs($owner)
            ->get(route('orders.success', $order->id))
            ->assertStatus(200)
            ->assertDontSee('1555555')
            ->assertDontSee('1.555.555')
            ->assertDontSee('cost_price');
    }

    public function test_business_conditions_reject_order_without_side_effects(): void
    {
        $customer = $this->customer();
        $addr = $this->address($customer);
        $p1 = $this->product(['name' => 'Laptop A', 'price' => '15000000.00', 'stock_quantity' => 5]);
        $cartItem = $this->addToCart($customer, $p1, 2);

        // 1. Giá sản phẩm thay đổi sau khi mở checkout -> từ chối, giữ nguyên giỏ và tồn kho
        $token = $this->openCheckoutAndGetToken($customer);
        $p1->update(['price' => '16000000.00']);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $addr->id, 'checkout_token' => $token])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(5, $p1->fresh()->stock_quantity);
        $this->assertSame(2, $cartItem->fresh()->quantity);

        // 2. Giỏ hàng thay đổi sau khi mở checkout -> từ chối
        $token = $this->openCheckoutAndGetToken($customer);
        $cartItem->update(['quantity' => 3]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $addr->id, 'checkout_token' => $token])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(5, $p1->fresh()->stock_quantity);

        // 3. Sản phẩm chuyển sang inactive sau khi mở checkout -> từ chối
        $cartItem->update(['quantity' => 2]);
        $token = $this->openCheckoutAndGetToken($customer);
        $p1->update(['status' => 'inactive']);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $addr->id, 'checkout_token' => $token])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(5, $p1->fresh()->stock_quantity);
        $this->assertDatabaseHas('cart_items', ['id' => $cartItem->id, 'quantity' => 2]);

        // 4. Sản phẩm hết hàng sau khi mở checkout -> từ chối
        $p1->update(['status' => 'active', 'stock_quantity' => 5]);
        $token = $this->openCheckoutAndGetToken($customer);
        $p1->update(['stock_quantity' => 0]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $addr->id, 'checkout_token' => $token])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(0, $p1->fresh()->stock_quantity);
        $this->assertDatabaseHas('cart_items', ['id' => $cartItem->id, 'quantity' => 2]);

        // 5. Tồn kho giảm còn nhỏ hơn quantity trong giỏ -> từ chối, không tự giảm quantity
        $p1->update(['stock_quantity' => 5]);
        $token = $this->openCheckoutAndGetToken($customer);
        $p1->update(['stock_quantity' => 1]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $addr->id, 'checkout_token' => $token])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(1, $p1->fresh()->stock_quantity);
        $this->assertSame(2, $cartItem->fresh()->quantity);

        // 6. Giỏ rỗng khi gửi cùng token cũ
        $p1->update(['stock_quantity' => 5]);
        $token = $this->openCheckoutAndGetToken($customer);
        $cartItem->delete();

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $addr->id, 'checkout_token' => $token])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(5, $p1->fresh()->stock_quantity);

        // 7. Vượt giới hạn DECIMAL(15,2) -> kiểm tra khi giá thay đổi tăng vượt ngưỡng ngay trước lúc submit
        $huge = $this->product(['price' => '9000000000000.00', 'stock_quantity' => 5]);
        $this->addToCart($customer, $huge, 1);
        $token = $this->openCheckoutAndGetToken($customer);
        $hugeItem = CartItem::firstOrFail();
        $hugeItem->update(['quantity' => 2]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['address_id' => $addr->id, 'checkout_token' => $token])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(5, $huge->fresh()->stock_quantity);
    }

    public function test_transaction_rolls_back_completely_when_failure_occurs_after_order_creation(): void
    {
        $customer = $this->customer();
        $addr = $this->address($customer);
        $product = $this->product(['stock_quantity' => 6, 'price' => '3000000.00']);
        $cartItem = $this->addToCart($customer, $product, 2);

        $token = $this->openCheckoutAndGetToken($customer);

        // Mô phỏng lỗi DB phát sinh ngay khi bắt đầu trừ tồn kho (sau khi đã insert Order và OrderItem)
        $shouldFail = true;
        DB::listen(function ($query) use (&$shouldFail): void {
            if (!$shouldFail) {
                return;
            }

            $sql = strtolower($query->sql);
            if (str_contains($sql, 'update') && str_contains($sql, 'products') && str_contains($sql, 'stock_quantity')) {
                throw new RuntimeException('Simulated failure during stock update');
            }
        });

        try {
            $response = $this->actingAs($customer)->post(route('checkout.store'), [
                'address_id' => $addr->id,
                'note' => 'Giữ ghi chú khi lỗi',
                'checkout_token' => $token,
            ]);
        } finally {
            $shouldFail = false;
        }

        $response->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error');

        $errorMessage = session('error');
        $this->assertStringNotContainsString('SQL', (string) $errorMessage);
        $this->assertStringNotContainsString('Simulated failure', (string) $errorMessage);

        // Rollback toàn bộ Order, OrderItem, stock_quantity và CartItem
        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderItem::count());
        $this->assertSame(6, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('cart_items', [
            'id' => $cartItem->id,
            'quantity' => 2,
        ]);

        // Khi transaction thất bại, token chưa bị đánh dấu hoàn tất -> có thể đặt lại thành công khi hệ thống hết lỗi
        $this->assertSame($token, session('checkout_confirmation.token'));
        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $addr->id,
            'note' => 'Đặt lại sau khi hết lỗi',
            'checkout_token' => $token,
        ])->assertRedirect();

        $this->assertSame(1, Order::count());
        $this->assertSame(4, $product->fresh()->stock_quantity);
        $this->assertSame(0, CartItem::count());
    }

    public function test_duplicate_submit_and_token_reuse_are_blocked(): void
    {
        $customer = $this->customer();
        $addr = $this->address($customer);
        $product = $this->product(['stock_quantity' => 10, 'price' => '1500000.00']);
        $this->addToCart($customer, $product, 2);

        $token = $this->openCheckoutAndGetToken($customer);

        // Lần 1: thành công
        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $addr->id,
            'checkout_token' => $token,
        ])->assertRedirect();

        $this->assertSame(1, Order::count());
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame(0, CartItem::count());

        // Lần 2: gửi lại cùng dữ liệu và token đã dùng -> bị chặn
        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $addr->id,
            'checkout_token' => $token,
        ])->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error');

        $this->assertSame(1, Order::count());
        $this->assertSame(8, $product->fresh()->stock_quantity);

        // Lần 3: thêm sản phẩm mới vào giỏ nhưng gửi lại token cũ -> vẫn bị chặn
        $this->addToCart($customer, $product, 1);
        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $addr->id,
            'checkout_token' => $token,
        ])->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error');

        $this->assertSame(1, Order::count());
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame(1, CartItem::count());
    }

    public function test_order_success_page_enforces_ownership_displays_snapshots_and_handles_refresh(): void
    {
        $owner = $this->customer();
        $other = $this->customer();
        $addr = $this->address($owner, [
            'recipient_name' => 'Phạm Thị Snapshot',
            'phone' => '0987654321',
            'address' => '88 Hai Bà Trưng, Quận 1, TP.HCM',
        ]);
        $product = $this->product([
            'name' => 'Loa Bluetooth Cũ',
            'price' => '1250000.00',
            'cost_price' => '888888.00',
            'stock_quantity' => 6,
        ]);
        $this->addToCart($owner, $product, 2);

        $token = $this->openCheckoutAndGetToken($owner);
        $this->actingAs($owner)->post(route('checkout.store'), [
            'address_id' => $addr->id,
            'note' => 'Gọi trước khi giao',
            'checkout_token' => $token,
        ])->assertRedirect();

        $order = Order::firstOrFail();

        // Cập nhật địa chỉ và sản phẩm gốc sau khi đã đặt đơn
        $addr->update([
            'recipient_name' => 'Tên Đã Sửa',
            'phone' => '0900000000',
            'address' => 'Địa chỉ đã sửa',
        ]);
        $product->update([
            'name' => 'Loa Bluetooth Đã Đổi Tên',
            'price' => '9999000.00',
        ]);

        // Chủ sở hữu xem và refresh trang thành công -> giữ nguyên dữ liệu snapshot, không đổi tồn kho
        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($owner)
                ->get(route('orders.success', $order->id))
                ->assertStatus(200)
                ->assertSee('Đặt hàng thành công!')
                ->assertSee($order->order_code)
                ->assertSee('Chờ xác nhận')
                ->assertSee('Thanh toán khi nhận hàng (COD)')
                ->assertSee('Chưa thanh toán')
                ->assertSee('Phạm Thị Snapshot')
                ->assertSee('0987654321')
                ->assertSee('88 Hai Bà Trưng, Quận 1, TP.HCM')
                ->assertSee('Gọi trước khi giao')
                ->assertSee('Loa Bluetooth Cũ')
                ->assertSee('1.250.000 ₫')
                ->assertSee('2.500.000 ₫')
                ->assertSee('Tiếp tục mua sắm')
                ->assertSee(route('shop.products.index'), false)
                ->assertDontSee('Tên Đã Sửa')
                ->assertDontSee('Loa Bluetooth Đã Đổi Tên')
                ->assertDontSee('9.999.000')
                ->assertDontSee('888888')
                ->assertDontSee('888.888')
                ->assertDontSee('cost_price')
                ->assertDontSee('#don-hang');
        }

        $this->assertSame(1, Order::count());
        $this->assertSame(4, $product->fresh()->stock_quantity);

        // Nếu trạng thái đơn đổi sau này, trang hiển thị đúng trạng thái thực tế
        $order->status = 'confirmed';
        $order->save();
        $this->actingAs($owner)
            ->get(route('orders.success', $order->id))
            ->assertStatus(200)
            ->assertSee('Đã xác nhận')
            ->assertDontSee('Chờ xác nhận');

        // Customer khác hoặc ID không tồn tại -> 404
        $this->actingAs($other)->get(route('orders.success', $order->id))->assertStatus(404);
        $this->actingAs($owner)->get(route('orders.success', 999999))->assertStatus(404);
        $this->actingAs($owner)->get('/orders/abc/success')->assertStatus(404);
    }
}
