<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CheckoutTest extends TestCase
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
        return User::factory()->create(array_merge(['role' => 'customer', 'is_active' => true], $overrides));
    }

    private function product(array $overrides = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'phu-kien'], ['name' => 'Phụ kiện']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Sản phẩm ' . uniqid(),
            'slug' => 'san-pham-' . uniqid(),
            'price' => 1000000,
            'cost_price' => 654321,
            'stock_quantity' => 10,
            'status' => 'active',
        ], $overrides));
    }

    private function addToCart(User $user, Product $product, int $quantity = 1): CartItem
    {
        $cart = $user->cart()->first() ?? $user->cart()->create();

        return $cart->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);
    }

    private function address(User $user, array $overrides = []): Address
    {
        $address = $user->addresses()->make(array_merge([
            'recipient_name' => 'Người nhận ' . uniqid(),
            'phone' => '0901234567',
            'address' => '123 Đường Test, Quận 1, TP.HCM',
            'is_default' => false,
        ], $overrides));
        $address->save();

        return $address;
    }

    public function test_access_control_for_guest_admin_employee_and_inactive_customer(): void
    {
        $this->get(route('checkout.index'))->assertRedirect(route('login'));

        foreach (['admin', 'employee'] as $role) {
            $staff = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($staff)->get(route('checkout.index'))->assertStatus(403);
        }

        $locked = $this->customer(['is_active' => false]);
        $this->addToCart($locked, $this->product());
        $this->actingAs($locked)->get(route('checkout.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_missing_or_empty_cart_redirects_to_cart_without_creating_cart(): void
    {
        $customer = $this->customer();

        // Chưa có giỏ hàng -> chuyển về giỏ, không tự tạo carts
        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('carts', 0);

        // Giỏ rỗng -> chuyển về giỏ
        $customer->cart()->create();
        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_invalid_cart_items_block_checkout_without_modifying_cart_or_stock(): void
    {
        $customer = $this->customer();
        $good = $this->product(['stock_quantity' => 5]);
        $this->addToCart($customer, $good, 1);

        $cases = [
            'inactive' => $this->product(['status' => 'inactive', 'stock_quantity' => 5]),
            'out_of_stock' => $this->product(['stock_quantity' => 0]),
            'over_stock' => $this->product(['stock_quantity' => 2]),
        ];

        foreach ($cases as $label => $badProduct) {
            $quantity = $label === 'over_stock' ? 4 : 1;
            $badItem = $this->addToCart($customer, $badProduct, $quantity);

            $this->actingAs($customer)
                ->get(route('checkout.index'))
                ->assertRedirect(route('cart.index'))
                ->assertSessionHas('error');

            // Không tự xóa/giảm số lượng, không đổi tồn kho
            $this->assertSame($quantity, $badItem->fresh()->quantity, $label);
            $this->assertSame($badProduct->stock_quantity, $badProduct->fresh()->stock_quantity, $label);

            $badItem->delete();
        }

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(5, $good->fresh()->stock_quantity);
    }

    public function test_valid_customer_sees_checkout_with_cod_only_free_shipping_and_no_cost_price(): void
    {
        $customer = $this->customer();
        $product = $this->product([
            'name' => 'Tai nghe Test Pro',
            'price' => '19999.50',
            'cost_price' => '654321.00',
            'stock_quantity' => 10,
        ]);
        $this->addToCart($customer, $product, 3);
        $this->address($customer, ['recipient_name' => 'Nguyễn Văn A', 'is_default' => true]);

        $response = $this->actingAs($customer)->get(route('checkout.index'));

        $response->assertStatus(200)
            ->assertSee('Thanh toán')
            ->assertSee('Tai nghe Test Pro')
            ->assertSee('Số lượng: 3')
            ->assertSee('19.999,5 ₫')
            ->assertSee('59.998,5 ₫')
            ->assertSee('Tổng số lượng')
            ->assertSee('0 ₫')
            ->assertSee('Thanh toán khi nhận hàng (COD)')
            ->assertSee('Khách hàng thanh toán khi nhận được đơn hàng.')
            ->assertSee('maxlength="500"', false)
            ->assertSee(route('cart.index'), false)
            ->assertDontSee('654321')
            ->assertDontSee('654.321')
            ->assertDontSee('cost_price')
            ->assertDontSee('Chuyển khoản')
            ->assertDontSee('Ví điện tử');

        // Nút Đặt hàng khả dụng trong form POST checkout khi đã có địa chỉ và có checkout_token
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<button[^>]*type="submit"[^>]*>\s*Đặt hàng\s*<\/button>/u', $html);
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*disabled[^>]*>\s*Đặt hàng\s*<\/button>/u', $html);
        $this->assertStringContainsString('name="checkout_token"', $html);
        $this->assertSame(1, substr_count($html, 'name="payment_method"'));

        // Dữ liệu truyền ra view không chứa cost_price
        foreach ($response->viewData('checkoutRows') as $row) {
            $this->assertArrayNotHasKey('cost_price', $row['product']->getAttributes());
        }
    }

    public function test_totals_are_calculated_exactly_from_database_and_follow_price_changes(): void
    {
        $customer = $this->customer();
        $p1 = $this->product(['price' => '19999.50', 'stock_quantity' => 10]);
        $p2 = $this->product(['price' => '100000.25', 'stock_quantity' => 10]);
        $this->addToCart($customer, $p1, 3);
        $this->addToCart($customer, $p2, 2);

        // 59998.50 + 200000.50 = 259999.00 ; phí vận chuyển 0
        $this->actingAs($customer)->get(route('checkout.index'))
            ->assertStatus(200)
            ->assertSee('59.998,5 ₫')
            ->assertSee('200.000,5 ₫')
            ->assertSee('259.999 ₫')
            ->assertSee('5 sản phẩm');

        // Giá đổi sau khi thêm vào giỏ -> checkout phản ánh giá mới
        $p1->update(['price' => '25000.00']);

        // 75000.00 + 200000.50 = 275000.50
        $this->actingAs($customer)->get(route('checkout.index'))
            ->assertStatus(200)
            ->assertSee('75.000 ₫')
            ->assertSee('275.000,5 ₫')
            ->assertDontSee('259.999 ₫');
    }

    public function test_amounts_exceeding_decimal_15_2_are_blocked(): void
    {
        $customer = $this->customer();
        // Mỗi dòng hợp lệ (< 10^13) nhưng tổng vượt 9.999.999.999.999,99
        $p1 = $this->product(['price' => '9000000000000.00', 'stock_quantity' => 5]);
        $p2 = $this->product(['price' => '9000000000000.00', 'stock_quantity' => 5]);
        $this->addToCart($customer, $p1, 1);
        $this->addToCart($customer, $p2, 1);

        $this->actingAs($customer)->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        // Một dòng đơn lẻ vượt giới hạn
        CartItem::query()->delete();
        $p3 = $this->product(['price' => '9000000000000.00', 'stock_quantity' => 5]);
        $this->addToCart($customer, $p3, 2);

        $this->actingAs($customer)->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        // Sát giới hạn nhưng vẫn hợp lệ (dùng số nguyên để SQLite không làm lệch float khi đọc lại)
        CartItem::query()->delete();
        $p4 = $this->product(['price' => '9999999999999.00', 'stock_quantity' => 5]);
        $this->addToCart($customer, $p4, 1);

        $this->actingAs($customer)->get(route('checkout.index'))
            ->assertStatus(200)
            ->assertSee('9.999.999.999.999 ₫');
    }

    public function test_only_own_addresses_are_shown_and_default_is_preselected(): void
    {
        $customer = $this->customer();
        $other = $this->customer();
        $this->addToCart($customer, $this->product());

        $first = $this->address($customer, ['recipient_name' => 'Địa chỉ Một']);
        $default = $this->address($customer, ['recipient_name' => 'Địa chỉ Mặc Định', 'is_default' => true]);
        $this->address($other, ['recipient_name' => 'Người Lạ Khác', 'address' => '999 Đường Người Khác']);

        $response = $this->actingAs($customer)->get(route('checkout.index'))
            ->assertStatus(200)
            ->assertSee('Địa chỉ Một')
            ->assertSee('Địa chỉ Mặc Định')
            ->assertSee('Mặc định')
            ->assertDontSee('Người Lạ Khác')
            ->assertDontSee('999 Đường Người Khác')
            ->assertSee(route('account.addresses.index'), false);

        $this->assertSame($default->id, $response->viewData('selectedAddressId'));
        $this->assertCount(2, $response->viewData('addresses'));

        // Query string địa chỉ của người khác bị bỏ qua
        $otherAddress = $other->addresses()->first();
        $response2 = $this->actingAs($customer)
            ->get(route('checkout.index', ['address_id' => $otherAddress->id]))
            ->assertStatus(200)
            ->assertDontSee('Người Lạ Khác');
        $this->assertSame($default->id, $response2->viewData('selectedAddressId'));

        // Có địa chỉ nhưng không có mặc định -> chọn ID nhỏ nhất, không cập nhật DB
        $default->update(['is_default' => false]);
        $response3 = $this->actingAs($customer)->get(route('checkout.index'))->assertStatus(200);
        $this->assertSame($first->id, $response3->viewData('selectedAddressId'));
        $this->assertSame(0, Address::where('user_id', $customer->id)->where('is_default', true)->count());
    }

    public function test_no_address_shows_guidance_to_add_address(): void
    {
        $customer = $this->customer();
        $this->addToCart($customer, $this->product());

        $response = $this->actingAs($customer)->get(route('checkout.index'))
            ->assertStatus(200)
            ->assertSee('Bạn chưa có địa chỉ nhận hàng')
            ->assertSee('Vui lòng thêm địa chỉ nhận hàng trước khi đặt hàng.')
            ->assertSee(route('account.addresses.index'), false);

        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*>\s*Đặt hàng\s*<\/button>/u', $response->getContent());
    }

    public function test_visiting_checkout_does_not_create_orders_change_stock_or_cart(): void
    {
        $customer = $this->customer();
        $product = $this->product(['stock_quantity' => 7]);
        $item = $this->addToCart($customer, $product, 2);
        $this->address($customer, ['is_default' => true]);

        $this->actingAs($customer)->get(route('checkout.index'))->assertStatus(200);
        $this->actingAs($customer)->get(route('checkout.index'))->assertStatus(200);

        $this->assertSame(0, Order::count());
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_cart_page_checkout_button_depends_on_cart_validity(): void
    {
        $customer = $this->customer();
        $valid = $this->product(['stock_quantity' => 5]);
        $this->addToCart($customer, $valid, 1);

        // Giỏ hợp lệ -> nút dẫn tới checkout
        $this->actingAs($customer)->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('href="' . route('checkout.index') . '"', false);

        // Giỏ có sản phẩm không hợp lệ -> nút bị vô hiệu hóa, không có liên kết checkout
        $bad = $this->product(['stock_quantity' => 0]);
        $this->addToCart($customer, $bad, 1);

        $this->actingAs($customer)->get(route('cart.index'))
            ->assertStatus(200)
            ->assertDontSee('href="' . route('checkout.index') . '"', false)
            ->assertSee('Vui lòng xóa hoặc điều chỉnh sản phẩm không hợp lệ');

        // Backend vẫn chặn dù truy cập thẳng URL
        $this->actingAs($customer)->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'));

        // Giỏ rỗng -> giữ empty state
        CartItem::query()->delete();
        $this->actingAs($customer)->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('Giỏ hàng của bạn đang trống')
            ->assertDontSee('href="' . route('checkout.index') . '"', false);
    }
}
