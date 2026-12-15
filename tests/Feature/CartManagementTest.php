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

class CartManagementTest extends TestCase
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

    public function test_access_control_for_guest_admin_employee_and_locked_customer_on_update_and_delete(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro',
            'slug' => 'iphone-16-pro',
            'price' => 28990000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        $cart = $owner->cart()->create();
        $item = $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // Guest bị chuyển hướng đăng nhập
        $this->patch(route('cart.items.update', $item->id), ['quantity' => 3])
            ->assertRedirect(route('login'));
        $this->delete(route('cart.items.destroy', $item->id))
            ->assertRedirect(route('login'));
        $this->assertSame(2, $item->fresh()->quantity);

        // Admin và Employee bị chặn HTTP 403
        foreach (['admin', 'employee'] as $role) {
            $staff = User::factory()->create(['role' => $role, 'is_active' => true]);

            $this->actingAs($staff)
                ->patch(route('cart.items.update', $item->id), ['quantity' => 3])
                ->assertStatus(403);
            $this->actingAs($staff)
                ->delete(route('cart.items.destroy', $item->id))
                ->assertStatus(403);
        }
        $this->assertSame(2, $item->fresh()->quantity);

        // Customer bị khóa -> bị đăng xuất và chuyển về login
        $lockedCustomer = User::factory()->create(['role' => 'customer', 'is_active' => false]);
        $lockedCart = $lockedCustomer->cart()->create();
        $lockedItem = $lockedCart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($lockedCustomer)
            ->patch(route('cart.items.update', $lockedItem->id), ['quantity' => 2])
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame(1, $lockedItem->fresh()->quantity);

        $this->actingAs($lockedCustomer)
            ->delete(route('cart.items.destroy', $lockedItem->id))
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('cart_items', ['id' => $lockedItem->id, 'quantity' => 1]);
    }

    public function test_customer_can_increase_and_decrease_quantity_without_modifying_stock_or_exposing_cost_price(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Laptop', 'slug' => 'laptop']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'MacBook Air M3',
            'slug' => 'macbook-air-m3',
            'price' => 27500000,
            'cost_price' => 21345678,
            'stock_quantity' => 6,
            'status' => 'active',
        ]);

        $cart = $customer->cart()->create();
        $item = $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        // Tăng số lượng từ 1 -> 4
        $this->actingAs($customer)
            ->patch(route('cart.items.update', $item->id), ['quantity' => 4])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertSame(4, $item->fresh()->quantity);
        $this->assertSame(6, $product->fresh()->stock_quantity);

        $response = $this->actingAs($customer)->get(route('cart.index'));
        $response->assertStatus(200)
            ->assertSee('110.000.000 ₫')
            ->assertSee('4 sản phẩm')
            ->assertSee('dz-cart-badge', false)
            ->assertDontSee('21345678')
            ->assertDontSee('21.345.678')
            ->assertDontSee('cost_price');

        $cartRows = $response->viewData('cartRows');
        $this->assertArrayNotHasKey('cost_price', $cartRows->first()['product']->getAttributes());

        // Giảm số lượng từ 4 -> 2
        $this->actingAs($customer)
            ->patch(route('cart.items.update', $item->id), ['quantity' => 2])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertSame(6, $product->fresh()->stock_quantity);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('55.000.000 ₫')
            ->assertSee('2 sản phẩm');
    }

    public function test_update_rejects_invalid_quantities_and_over_stock_without_changing_data(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Chuột MX Master 3S',
            'slug' => 'chuot-mx-master-3s',
            'price' => 2490000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        $cart = $customer->cart()->create();
        $item = $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // quantity = 0 không được coi là xóa
        $this->actingAs($customer)
            ->from(route('cart.index'))
            ->patch(route('cart.items.update', $item->id), ['quantity' => 0])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 2]);

        // Các giá trị không hợp lệ khác (âm, thập phân, chuỗi, vượt max int, mảng)
        foreach ([-1, 1.5, 'abc', 2147483648, ['2'], ''] as $invalidQty) {
            $this->actingAs($customer)
                ->from(route('cart.index'))
                ->patch(route('cart.items.update', $item->id), ['quantity' => $invalidQty])
                ->assertRedirect(route('cart.index'))
                ->assertSessionHasErrors('quantity');
            $this->assertSame(2, $item->fresh()->quantity);
        }

        // Vượt tồn kho -> từ chối và giữ nguyên số lượng cũ (không tự giảm về 5)
        $this->actingAs($customer)
            ->from(route('cart.index'))
            ->patch(route('cart.items.update', $item->id), ['quantity' => 6])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_inactive_out_of_stock_and_insufficient_stock_warnings_and_allowed_actions(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Tai nghe', 'slug' => 'tai-nghe']);

        $inactiveProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'AirPods 2',
            'slug' => 'airpods-2',
            'price' => 2800000,
            'stock_quantity' => 10,
            'status' => 'inactive',
        ]);

        $outOfStockProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'AirPods Pro 2',
            'slug' => 'airpods-pro-2',
            'price' => 5900000,
            'stock_quantity' => 0,
            'status' => 'active',
        ]);

        $reducedStockProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Sony WH-1000XM5',
            'slug' => 'sony-wh-1000xm5',
            'price' => 7990000,
            'stock_quantity' => 2,
            'status' => 'active',
        ]);

        $cart = $customer->cart()->create();
        $inactiveItem = $cart->items()->create(['product_id' => $inactiveProduct->id, 'quantity' => 1]);
        $outOfStockItem = $cart->items()->create(['product_id' => $outOfStockProduct->id, 'quantity' => 1]);
        $reducedItem = $cart->items()->create(['product_id' => $reducedStockProduct->id, 'quantity' => 4]);

        // Trang giỏ hàng hiển thị đầy đủ cảnh báo và không trình bày tạm tính như số tiền thanh toán cuối cùng
        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('Sản phẩm đã ngừng kinh doanh')
            ->assertSee('Sản phẩm hiện đã hết hàng')
            ->assertSee('Không đủ tồn kho (chỉ còn 2 sản phẩm)')
            ->assertSee('Tạm tính tham khảo')
            ->assertSee('chưa phải số tiền thanh toán cuối cùng');

        // Cập nhật sản phẩm inactive -> từ chối, giữ nguyên
        $this->actingAs($customer)
            ->patch(route('cart.items.update', $inactiveItem->id), ['quantity' => 2])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertSame(1, $inactiveItem->fresh()->quantity);

        // Cập nhật sản phẩm hết hàng -> từ chối, giữ nguyên
        $this->actingAs($customer)
            ->patch(route('cart.items.update', $outOfStockItem->id), ['quantity' => 2])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertSame(1, $outOfStockItem->fresh()->quantity);

        // Cập nhật sản phẩm bị giảm tồn kho lên 3 (> 2) -> từ chối, giữ nguyên 4
        $this->actingAs($customer)
            ->patch(route('cart.items.update', $reducedItem->id), ['quantity' => 3])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
        $this->assertSame(4, $reducedItem->fresh()->quantity);

        // Giảm số lượng sản phẩm bị giảm tồn kho về đúng mức tồn kho (2) -> hợp lệ
        $this->actingAs($customer)
            ->patch(route('cart.items.update', $reducedItem->id), ['quantity' => 2])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');
        $this->assertSame(2, $reducedItem->fresh()->quantity);

        // Vẫn cho phép xóa sản phẩm inactive và hết hàng khỏi giỏ
        $this->actingAs($customer)
            ->delete(route('cart.items.destroy', $inactiveItem->id))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('cart_items', ['id' => $inactiveItem->id]);

        $this->actingAs($customer)
            ->delete(route('cart.items.destroy', $outOfStockItem->id))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('cart_items', ['id' => $outOfStockItem->id]);

        // Sau khi dọn sản phẩm không hợp lệ, cảnh báo biến mất
        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertDontSee('Tạm tính tham khảo')
            ->assertSee('15.980.000 ₫');
    }

    public function test_delete_single_item_and_delete_last_item_keeps_cart_record_and_shows_empty_state(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);

        $productA = Product::create([
            'category_id' => $category->id,
            'name' => 'Cáp USB-C',
            'slug' => 'cap-usb-c',
            'price' => 250000,
            'stock_quantity' => 10,
            'status' => 'active',
        ]);
        $productB = Product::create([
            'category_id' => $category->id,
            'name' => 'Sạc nhanh 65W',
            'slug' => 'sac-nhanh-65w',
            'price' => 650000,
            'stock_quantity' => 8,
            'status' => 'active',
        ]);

        $cart = $customer->cart()->create();
        $itemA = $cart->items()->create(['product_id' => $productA->id, 'quantity' => 2]);
        $itemB = $cart->items()->create(['product_id' => $productB->id, 'quantity' => 3]);

        // Xóa 1 sản phẩm -> sản phẩm còn lại giữ nguyên
        $this->actingAs($customer)
            ->delete(route('cart.items.destroy', $itemA->id))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('cart_items', ['id' => $itemA->id]);
        $this->assertDatabaseHas('cart_items', ['id' => $itemB->id, 'quantity' => 3]);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertDontSee('Cáp USB-C')
            ->assertSee('Sạc nhanh 65W')
            ->assertSee('1.950.000 ₫');

        // Xóa sản phẩm cuối cùng -> giữ bản ghi carts và hiển thị empty state
        $this->actingAs($customer)
            ->delete(route('cart.items.destroy', $itemB->id))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, CartItem::count());
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'user_id' => $customer->id]);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('Giỏ hàng của bạn đang trống')
            ->assertSee('Tiếp tục mua sắm')
            ->assertSee(route('shop.products.index'), false)
            ->assertDontSee('dz-cart-badge');
    }

    public function test_customer_cannot_modify_other_customers_item_and_request_cannot_spoof_fields(): void
    {
        $customerA = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $customerB = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Bàn phím', 'slug' => 'ban-phim']);

        $productA = Product::create([
            'category_id' => $category->id,
            'name' => 'Keychron K2 Pro',
            'slug' => 'keychron-k2-pro',
            'price' => 2390000,
            'stock_quantity' => 10,
            'status' => 'active',
        ]);
        $productB = Product::create([
            'category_id' => $category->id,
            'name' => 'Keychron Q1',
            'slug' => 'keychron-q1',
            'price' => 4590000,
            'stock_quantity' => 10,
            'status' => 'active',
        ]);

        $cartA = $customerA->cart()->create();
        $itemA = $cartA->items()->create(['product_id' => $productA->id, 'quantity' => 2]);

        // Chống IDOR: Customer B không sửa/xóa được dòng giỏ hàng của Customer A
        $this->actingAs($customerB)
            ->patch(route('cart.items.update', $itemA->id), ['quantity' => 5])
            ->assertStatus(404);
        $this->actingAs($customerB)
            ->delete(route('cart.items.destroy', $itemA->id))
            ->assertStatus(404);
        $this->assertDatabaseHas('cart_items', ['id' => $itemA->id, 'quantity' => 2]);

        // ID không tồn tại hoặc không phải số -> 404
        $this->actingAs($customerA)
            ->patch(route('cart.items.update', '999999'), ['quantity' => 1])
            ->assertStatus(404);
        $this->actingAs($customerA)
            ->delete(route('cart.items.destroy', 'khong-hop-le'))
            ->assertStatus(404);

        // Chống giả mạo trường nhạy cảm trong request cập nhật
        $this->actingAs($customerA)
            ->patch(route('cart.items.update', $itemA->id), [
                'quantity' => 3,
                'user_id' => $customerB->id,
                'cart_id' => 9999,
                'product_id' => $productB->id,
                'price' => 1,
                'subtotal' => 1,
                'total' => 1,
            ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $itemA->refresh();
        $this->assertSame($cartA->id, $itemA->cart_id);
        $this->assertSame($productA->id, $itemA->product_id);
        $this->assertSame(3, $itemA->quantity);

        $this->actingAs($customerA)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('7.170.000 ₫');
    }

    public function test_exact_decimal_server_side_calculation_and_dynamic_price_sync(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);

        $product1 = Product::create([
            'category_id' => $category->id,
            'name' => 'Đế tản nhiệt',
            'slug' => 'de-tan-nhiet',
            'price' => '19999.50',
            'stock_quantity' => 10,
            'status' => 'active',
        ]);
        $product2 = Product::create([
            'category_id' => $category->id,
            'name' => 'Hub Type-C',
            'slug' => 'hub-type-c',
            'price' => '100000.25',
            'stock_quantity' => 10,
            'status' => 'active',
        ]);

        $cart = $customer->cart()->create();
        $cart->items()->create(['product_id' => $product1->id, 'quantity' => 3]);
        $cart->items()->create(['product_id' => $product2->id, 'quantity' => 2]);

        // 19999.50 * 3 = 59998.50 -> 59.998,5 ₫
        // 100000.25 * 2 = 200000.50 -> 200.000,5 ₫
        // Tổng = 259999.00 -> 259.999 ₫
        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('59.998,5 ₫')
            ->assertSee('200.000,5 ₫')
            ->assertSee('259.999 ₫')
            ->assertSee('Tiến hành đặt hàng')
            ->assertSee('disabled', false)
            ->assertSee('T17')
            ->assertSee(route('shop.products.index'), false);

        // Khi giá sản phẩm trong DB thay đổi, giỏ hàng tính lại ngay theo giá mới
        $product1->update(['price' => '25000.00']);

        // 25000.00 * 3 = 75000.00 -> 75.000 ₫; Tổng = 275000.50 -> 275.000,5 ₫
        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('75.000 ₫')
            ->assertSee('275.000,5 ₫');
    }
}
