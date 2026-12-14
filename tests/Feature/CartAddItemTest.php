<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CartAddItemTest extends TestCase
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

    public function test_access_control_for_guest_admin_employee_and_locked_customer(): void
    {
        $category = Category::create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro',
            'slug' => 'iphone-16-pro',
            'price' => 28990000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        // Guest: redirect về login và không tạo giỏ hàng
        $this->get(route('cart.index'))->assertRedirect(route('login'));
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('login'));
        $this->assertSame(0, Cart::count());

        // Admin & Employee: HTTP 403, không có nút thêm giỏ hàng hoạt động
        foreach (['admin', 'employee'] as $role) {
            $staff = User::factory()->create(['role' => $role, 'is_active' => true]);

            $this->actingAs($staff)->get(route('cart.index'))->assertStatus(403);
            $this->actingAs($staff)->post(route('cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])->assertStatus(403);

            $this->actingAs($staff)
                ->get(route('shop.products.show', $product->slug))
                ->assertStatus(200)
                ->assertSee('Giỏ hàng chỉ dành cho khách hàng')
                ->assertDontSee(route('cart.items.store'), false);
        }

        // Customer bị khóa -> bị đăng xuất và chuyển về login
        $lockedCustomer = User::factory()->create(['role' => 'customer', 'is_active' => false]);
        $this->actingAs($lockedCustomer)
            ->post(route('cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame(0, Cart::count());
    }

    public function test_empty_cart_and_adding_valid_duplicate_and_multiple_products_without_changing_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Laptop', 'slug' => 'laptop']);

        $macbook = Product::create([
            'category_id' => $category->id,
            'name' => 'MacBook Air M3',
            'slug' => 'macbook-air-m3',
            'price' => 26990000,
            'cost_price' => 21111111,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        $dell = Product::create([
            'category_id' => $category->id,
            'name' => 'Dell XPS 13',
            'slug' => 'dell-xps-13',
            'price' => 34990000,
            'cost_price' => 28222222,
            'stock_quantity' => 3,
            'status' => 'active',
        ]);

        // Giỏ hàng trống ban đầu
        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('Giỏ hàng của bạn đang trống');

        // 1. Thêm lần đầu: tạo giỏ hàng mới & thêm 2 sản phẩm
        $this->actingAs($customer)
            ->from(route('shop.products.show', $macbook->slug))
            ->post(route('cart.items.store'), [
                'product_id' => $macbook->id,
                'quantity' => 2,
            ])
            ->assertRedirect(route('shop.products.show', $macbook->slug))
            ->assertSessionHas('success');

        $this->assertSame(1, Cart::where('user_id', $customer->id)->count());
        $this->assertSame(2, $customer->cart->items()->where('product_id', $macbook->id)->first()->quantity);

        // 2. Thêm trùng sản phẩm -> cộng dồn quantity (2 + 2 = 4)
        $this->actingAs($customer)
            ->post(route('cart.items.store'), [
                'product_id' => $macbook->id,
                'quantity' => 2,
            ])
            ->assertSessionHas('success');

        $this->assertSame(4, $customer->cart->items()->where('product_id', $macbook->id)->first()->quantity);

        // 3. Thêm sản phẩm khác -> cả 2 sản phẩm trong giỏ (tổng quantity = 4 + 1 = 5)
        $this->actingAs($customer)
            ->post(route('cart.items.store'), [
                'product_id' => $dell->id,
                'quantity' => 1,
            ])
            ->assertSessionHas('success');

        $this->assertSame(2, $customer->cart->items()->count());

        // Tồn kho gốc trong DB KHÔNG bị trừ khi thêm vào giỏ
        $this->assertSame(5, $macbook->fresh()->stock_quantity);
        $this->assertSame(3, $dell->fresh()->stock_quantity);

        // Badge Header hiển thị đúng tổng quantity (5) và /cart hiển thị đúng, không lộ cost_price
        $this->actingAs($customer)
            ->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('aria-label="Giỏ hàng (5 sản phẩm)"', false)
            ->assertSee('<span class="dz-cart-badge">5</span>', false);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('MacBook Air M3')
            ->assertSee('26.990.000 ₫')
            ->assertSee('Dell XPS 13')
            ->assertSee('34.990.000 ₫')
            ->assertDontSee('21111111')
            ->assertDontSee('28222222')
            ->assertDontSee('cost_price');
    }

    public function test_rejects_nonexistent_inactive_out_of_stock_and_over_stock_without_creating_empty_cart(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);

        $inactive = Product::create([
            'category_id' => $category->id,
            'name' => 'SP Ngung Ban',
            'slug' => 'sp-ngung-ban',
            'price' => 500000,
            'stock_quantity' => 10,
            'status' => 'inactive',
        ]);

        $outOfStock = Product::create([
            'category_id' => $category->id,
            'name' => 'SP Het Hang',
            'slug' => 'sp-het-hang',
            'price' => 500000,
            'stock_quantity' => 0,
            'status' => 'active',
        ]);

        $limited = Product::create([
            'category_id' => $category->id,
            'name' => 'SP Ton Kho 3',
            'slug' => 'sp-ton-kho-3',
            'price' => 500000,
            'stock_quantity' => 3,
            'status' => 'active',
        ]);

        // Sản phẩm không tồn tại
        $this->actingAs($customer)
            ->post(route('cart.items.store'), ['product_id' => 999999, 'quantity' => 1])
            ->assertSessionHas('error');

        // Sản phẩm inactive
        $this->actingAs($customer)
            ->post(route('cart.items.store'), ['product_id' => $inactive->id, 'quantity' => 1])
            ->assertSessionHas('error');

        // Sản phẩm hết hàng
        $this->actingAs($customer)
            ->post(route('cart.items.store'), ['product_id' => $outOfStock->id, 'quantity' => 1])
            ->assertSessionHas('error');

        // Vượt tồn kho ngay lần đầu (mua 4 trong khi tồn kho 3)
        $this->actingAs($customer)
            ->post(route('cart.items.store'), ['product_id' => $limited->id, 'quantity' => 4])
            ->assertSessionHas('error');

        // Toàn bộ request thất bại ở trên KHÔNG được tạo giỏ hàng rỗng
        $this->assertSame(0, Cart::count());
        $this->assertSame(0, CartItem::count());

        // Thêm 2 hợp lệ -> sau đó thêm 2 nữa (2 + 2 = 4 > 3) phải bị từ chối và giữ nguyên số lượng = 2
        $this->actingAs($customer)
            ->post(route('cart.items.store'), ['product_id' => $limited->id, 'quantity' => 2])
            ->assertSessionHas('success');

        $this->actingAs($customer)
            ->post(route('cart.items.store'), ['product_id' => $limited->id, 'quantity' => 2])
            ->assertSessionHas('error');

        $this->assertSame(2, $customer->cart->items()->where('product_id', $limited->id)->first()->quantity);
    }

    public function test_invalid_quantities_and_array_inputs_are_rejected_safely(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Tai nghe', 'slug' => 'tai-nghe']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'AirPods Pro',
            'slug' => 'airpods-pro',
            'price' => 5890000,
            'stock_quantity' => 10,
            'status' => 'active',
        ]);

        $invalidQuantities = [0, -1, 1.5, 'abc', 2147483648, ['1']];

        foreach ($invalidQuantities as $badQty) {
            $this->actingAs($customer)
                ->from(route('shop.products.show', $product->slug))
                ->post(route('cart.items.store'), [
                    'product_id' => $product->id,
                    'quantity' => $badQty,
                ])
                ->assertRedirect(route('shop.products.show', $product->slug))
                ->assertSessionHasErrors('quantity');
        }

        // product_id dạng array -> từ chối, không HTTP 500
        $this->actingAs($customer)
            ->from(route('shop.index'))
            ->post(route('cart.items.store'), [
                'product_id' => [$product->id],
                'quantity' => 1,
            ])
            ->assertRedirect(route('shop.index'))
            ->assertSessionHasErrors('product_id');

        $this->assertSame(0, Cart::count());
    }

    public function test_anti_spoofing_and_cart_isolation_between_customers_and_cart_warnings(): void
    {
        $customerA = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $customerB = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $category = Category::create(['name' => 'Máy tính bảng', 'slug' => 'may-tinh-bang']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPad Air M2',
            'slug' => 'ipad-air-m2',
            'price' => 15990000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        $cartA = $customerA->cart()->create();

        // Customer B cố giả mạo user_id, cart_id của A và giá price = 1 -> hệ thống bỏ qua hoàn toàn
        $this->actingAs($customerB)
            ->post(route('cart.items.store'), [
                'user_id' => $customerA->id,
                'cart_id' => $cartA->id,
                'price' => 1,
                'product_id' => $product->id,
                'quantity' => 3,
            ])
            ->assertSessionHas('success');

        // Giỏ của A vẫn rỗng, giỏ của B có đúng 3 sản phẩm với giá lấy từ DB (15.990.000 ₫)
        $this->assertSame(0, $cartA->items()->count());
        $this->assertSame(3, $customerB->cart->items()->where('product_id', $product->id)->first()->quantity);

        // Mô phỏng tồn kho giảm sau khi khách đã thêm vào giỏ -> mở /cart hiện cảnh báo và KHÔNG tự ý đổi quantity
        $product->update(['stock_quantity' => 2]);

        $this->actingAs($customerB)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('15.990.000 ₫')
            ->assertSee('Không đủ tồn kho (chỉ còn 2 sản phẩm)');

        $this->assertSame(3, $customerB->cart->items()->where('product_id', $product->id)->first()->quantity);

        // Mô phỏng sản phẩm chuyển sang inactive -> mở /cart hiện cảnh báo và không còn link chi tiết
        $product->update(['status' => 'inactive']);
        $this->actingAs($customerB)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('Sản phẩm đã ngừng kinh doanh')
            ->assertDontSee(route('shop.products.show', $product->slug), false);
    }
}
