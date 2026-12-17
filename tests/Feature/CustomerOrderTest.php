<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerOrderTest extends TestCase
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
        $category = Category::firstOrCreate(['slug' => 'dien-thoai'], ['name' => 'Điện thoại']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Sản phẩm ' . uniqid(),
            'slug' => 'san-pham-' . uniqid(),
            'price' => '10000000.00',
            'cost_price' => '8111111.00',
            'stock_quantity' => 10,
            'status' => 'active',
        ], $overrides));
    }

    private function createOrder(User $user, array $overrides = []): Order
    {
        $order = new Order([
            'recipient_name' => $overrides['recipient_name'] ?? 'Nguyễn Văn Mua',
            'recipient_phone' => $overrides['recipient_phone'] ?? '0901234567',
            'shipping_address' => $overrides['shipping_address'] ?? '42 Nguyễn Huệ, Quận 1, TP.HCM',
            'note' => $overrides['note'] ?? null,
        ]);

        $order->user_id = $user->id;
        $order->order_code = $overrides['order_code'] ?? ('DZ-20261216-' . strtoupper(substr(uniqid(), -8)));
        $order->checkout_token_hash = $overrides['checkout_token_hash'] ?? hash('sha256', uniqid('tok_', true));
        $order->subtotal = $overrides['subtotal'] ?? '10000000.00';
        $order->shipping_fee = $overrides['shipping_fee'] ?? '0.00';
        $order->total_amount = $overrides['total_amount'] ?? '10000000.00';
        $order->payment_method = $overrides['payment_method'] ?? 'cod';
        $order->payment_status = $overrides['payment_status'] ?? 'unpaid';
        $order->status = $overrides['status'] ?? 'pending';
        $order->cancel_reason = $overrides['cancel_reason'] ?? null;
        $order->completed_at = $overrides['completed_at'] ?? null;
        $order->cancelled_at = $overrides['cancelled_at'] ?? null;
        $order->cancelled_by = $overrides['cancelled_by'] ?? null;

        if (isset($overrides['created_at'])) {
            $order->created_at = $overrides['created_at'];
            $order->updated_at = $overrides['created_at'];
        }

        $order->save();

        return $order->fresh();
    }

    private function addOrderItem(Order $order, Product $product, array $overrides = []): OrderItem
    {
        $item = new OrderItem();
        $item->order_id = $order->id;
        $item->product_id = $product->id;
        $item->product_name = $overrides['product_name'] ?? $product->name;
        $item->price = $overrides['price'] ?? $product->price;
        $item->cost_price = array_key_exists('cost_price', $overrides) ? $overrides['cost_price'] : $product->cost_price;
        $item->quantity = $overrides['quantity'] ?? 1;
        $item->subtotal = $overrides['subtotal'] ?? $item->price;
        $item->save();

        return $item->fresh();
    }

    public function test_access_control_ownership_and_no_write_routes_for_customer_orders(): void
    {
        $owner = $this->customer();
        $other = $this->customer();
        $order = $this->createOrder($owner, ['order_code' => 'DZ-OWNER-001']);
        $otherOrder = $this->createOrder($other, ['order_code' => 'DZ-OTHER-999']);

        // Guest -> login
        $this->get(route('account.orders.index'))->assertRedirect(route('login'));
        $this->get(route('account.orders.show', $order->id))->assertRedirect(route('login'));

        // Admin & Employee -> 403 và không thấy link Đơn hàng của tôi trên shop
        foreach (['admin', 'employee'] as $role) {
            $staff = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($staff)->get(route('account.orders.index'))->assertStatus(403);
            $this->actingAs($staff)->get(route('account.orders.show', $order->id))->assertStatus(403);
            $this->actingAs($staff)
                ->get(route('shop.index'))
                ->assertStatus(200)
                ->assertDontSee(route('account.orders.index'), false);
        }

        // Customer bị khóa -> bị đăng xuất và chuyển về login
        $locked = $this->customer(['is_active' => false]);
        $this->actingAs($locked)->get(route('account.orders.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        // Owner chỉ thấy đơn của chính mình, không thấy đơn của người khác
        $this->actingAs($owner)
            ->get(route('account.orders.index'))
            ->assertStatus(200)
            ->assertSee('DZ-OWNER-001')
            ->assertDontSee('DZ-OTHER-999');

        // Customer khác xem chi tiết đơn, ID không tồn tại hoặc ID không hợp lệ -> 404
        $this->actingAs($other)->get(route('account.orders.show', $order->id))->assertStatus(404);
        $this->actingAs($owner)->get(route('account.orders.show', $otherOrder->id))->assertStatus(404);
        $this->actingAs($owner)->get(route('account.orders.show', 999999))->assertStatus(404);
        $this->actingAs($owner)->get('/account/orders/abc')->assertStatus(404);

        // Không có route POST/PATCH/DELETE cho /account/orders
        $this->actingAs($owner)->post('/account/orders')->assertStatus(405);
        $this->actingAs($owner)->patch('/account/orders/' . $order->id)->assertStatus(405);
        $this->actingAs($owner)->delete('/account/orders/' . $order->id)->assertStatus(405);
    }

    public function test_order_list_empty_state_sorting_filtering_search_pagination_and_invalid_queries(): void
    {
        $customer = $this->customer();
        $other = $this->customer();
        $product = $this->product(['name' => 'iPhone 16 Pro', 'price' => '25000000.00']);

        // 1. Empty state khi chưa có đơn hàng
        $this->actingAs($customer)
            ->get(route('account.orders.index'))
            ->assertStatus(200)
            ->assertSee('Bạn chưa có đơn hàng nào')
            ->assertSee('Khám phá sản phẩm')
            ->assertSee(route('shop.products.index'), false);

        // Tạo 13 đơn cho $customer (trùng timestamp để kiểm tra id giảm dần) + 1 đơn của $other
        $sameTime = now()->subMinutes(10);
        for ($i = 1; $i <= 13; $i++) {
            $status = match (true) {
                $i === 13 => 'completed',
                $i === 12 => 'cancelled',
                $i === 11 => 'shipping',
                $i === 10 => 'confirmed',
                default => 'pending',
            };
            $order = $this->createOrder($customer, [
                'order_code' => sprintf('DZ-LIST-%02d', $i),
                'status' => $status,
                'created_at' => $sameTime,
            ]);
            $this->addOrderItem($order, $product);
        }
        $otherSecret = $this->createOrder($other, ['order_code' => 'DZ-LIST-SECRET', 'status' => 'completed']);
        $this->addOrderItem($otherSecret, $product);

        // 2. Trang 1 hiển thị 10 đơn mới nhất (13..04), trang 2 hiển thị 3 đơn còn lại (03..01)
        $this->actingAs($customer)
            ->get(route('account.orders.index'))
            ->assertStatus(200)
            ->assertSeeInOrder(['DZ-LIST-13', 'DZ-LIST-12', 'DZ-LIST-04'])
            ->assertDontSee('DZ-LIST-03')
            ->assertDontSee('DZ-LIST-SECRET');

        $this->actingAs($customer)
            ->get(route('account.orders.index', ['page' => 2]))
            ->assertStatus(200)
            ->assertSeeInOrder(['DZ-LIST-03', 'DZ-LIST-02', 'DZ-LIST-01'])
            ->assertDontSee('DZ-LIST-04');

        // 3. Lọc theo từng trạng thái
        $this->actingAs($customer)
            ->get(route('account.orders.index', ['status' => 'completed']))
            ->assertStatus(200)
            ->assertSee('DZ-LIST-13')
            ->assertDontSee('DZ-LIST-12')
            ->assertDontSee('DZ-LIST-SECRET');

        // 4. Tìm kiếm theo mã đơn hàng và kết hợp lọc trạng thái
        $this->actingAs($customer)
            ->get(route('account.orders.index', ['q' => '  LIST-12  ']))
            ->assertStatus(200)
            ->assertSee('DZ-LIST-12')
            ->assertDontSee('DZ-LIST-13');

        $this->actingAs($customer)
            ->get(route('account.orders.index', ['status' => 'cancelled', 'q' => 'LIST-1']))
            ->assertStatus(200)
            ->assertSee('DZ-LIST-12')
            ->assertDontSee('DZ-LIST-13')
            ->assertDontSee('DZ-LIST-11');

        // Tìm kiếm có ký tự % không match bừa tất cả đơn
        $this->actingAs($customer)
            ->get(route('account.orders.index', ['q' => '%']))
            ->assertStatus(200)
            ->assertSee('Không tìm thấy đơn hàng phù hợp')
            ->assertSee('Xóa bộ lọc');

        // 5. Phân trang giữ nguyên query parameters (status=pending -> 9 đơn? Thêm 2 đơn pending để test > 10)
        for ($j = 14; $j <= 15; $j++) {
            $extra = $this->createOrder($customer, ['order_code' => 'DZ-LIST-' . $j, 'status' => 'pending']);
            $this->addOrderItem($extra, $product);
        }
        $filteredPage1 = $this->actingAs($customer)
            ->get(route('account.orders.index', ['status' => 'pending', 'q' => 'DZ-LIST']))
            ->assertStatus(200);
        $html = $filteredPage1->getContent();
        $this->assertStringContainsString('status=pending', $html);
        $this->assertStringContainsString('q=DZ-LIST', $html);
        $this->assertStringContainsString('page=2', $html);

        // 6. Query không hợp lệ / dạng array không gây HTTP 500 hay redirect loop
        $this->actingAs($customer)
            ->get('/account/orders?status=khong-ton-tai&page=abc')
            ->assertStatus(200)
            ->assertSee('Trạng thái lọc không hợp lệ')
            ->assertSee('Số trang không hợp lệ');

        $this->actingAs($customer)
            ->get('/account/orders?status[]=pending&q[]=test&page[]=2')
            ->assertStatus(200)
            ->assertSee('Trạng thái lọc không hợp lệ')
            ->assertSee('Từ khóa tìm kiếm mã đơn hàng không hợp lệ.')
            ->assertSee('Số trang không hợp lệ');

        $this->actingAs($customer)
            ->get('/account/orders?q=' . str_repeat('A', 60))
            ->assertStatus(200)
            ->assertSee('tối đa 50 ký tự');
    }

    public function test_order_detail_shows_snapshots_inactive_product_statuses_escapes_xss_and_hides_internal_fields(): void
    {
        $customer = $this->customer();
        $staff = User::factory()->create(['name' => 'Nhân Viên Nội Bộ XYZ', 'role' => 'employee', 'is_active' => true]);
        $address = $customer->addresses()->create([
            'recipient_name' => 'Địa chỉ gốc',
            'phone' => '0901111111',
            'address' => '10 Đường Cũ, TP.HCM',
            'is_default' => true,
        ]);

        $activeProduct = $this->product([
            'name' => 'Tai nghe Sony Cũ',
            'slug' => 'tai-nghe-sony-cu',
            'price' => '5500000.00',
            'cost_price' => '3999999.00',
            'status' => 'active',
        ]);
        $inactiveProduct = $this->product([
            'name' => 'Chuột Ngừng Bán',
            'slug' => 'chuot-ngung-ban',
            'price' => '950000.00',
            'cost_price' => '455555.00',
            'status' => 'inactive',
        ]);

        $rawToken = 'secret-raw-token-12345678901234567890';
        $tokenHash = hash('sha256', $rawToken);

        $order = $this->createOrder($customer, [
            'order_code' => 'DZ-DETAIL-001',
            'checkout_token_hash' => $tokenHash,
            'recipient_name' => 'Khách <script>alert(1)</script>',
            'recipient_phone' => '0901111111',
            'shipping_address' => '10 Đường Cũ <img src=x onerror=alert(2)>',
            'note' => '<b>Ghi chú XSS</b>',
            'subtotal' => '6450000.00',
            'shipping_fee' => '0.00',
            'total_amount' => '6450000.00',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->addOrderItem($order, $activeProduct, [
            'product_name' => 'Tai nghe Sony Snapshot',
            'price' => '5500000.00',
            'cost_price' => '3999999.00',
            'quantity' => 1,
            'subtotal' => '5500000.00',
        ]);
        $this->addOrderItem($order, $inactiveProduct, [
            'product_name' => 'Chuột Snapshot',
            'price' => '950000.00',
            'cost_price' => '455555.00',
            'quantity' => 1,
            'subtotal' => '950000.00',
        ]);

        // Đổi tên, giá, giá vốn của Product gốc và sửa/xóa Address gốc sau khi đã đặt hàng
        $activeProduct->update([
            'name' => 'Tai nghe Tên Mới Không Dùng',
            'price' => '9999000.00',
            'cost_price' => '7777777.00',
        ]);
        $address->update([
            'recipient_name' => 'Người Mới Sau Sửa',
            'address' => '999 Địa Chỉ Mới',
        ]);
        $address->delete();

        $detailResponse = $this->actingAs($customer)->get(route('account.orders.show', $order->id));
        $detailResponse->assertStatus(200)
            ->assertSee('DZ-DETAIL-001')
            ->assertSee('Hoàn thành')
            ->assertSee('Đã thanh toán')
            ->assertSee('Thanh toán khi nhận hàng (COD)')
            ->assertSee('Tai nghe Sony Snapshot')
            ->assertSee('5.500.000 ₫')
            ->assertSee('Chuột Snapshot')
            ->assertSee('950.000 ₫')
            ->assertSee('6.450.000 ₫')
            ->assertSee('Sản phẩm hiện ngừng kinh doanh')
            // Chỉ link tới sản phẩm active, không tạo link tới sản phẩm inactive
            ->assertSee('href="' . route('shop.products.show', $activeProduct->slug) . '"', false)
            ->assertDontSee(route('shop.products.show', $inactiveProduct->slug), false)
            // Giữ snapshot, không dùng tên/giá/địa chỉ mới
            ->assertDontSee('Tai nghe Tên Mới Không Dùng')
            ->assertDontSee('9.999.000')
            ->assertDontSee('Người Mới Sau Sửa')
            ->assertDontSee('999 Địa Chỉ Mới')
            // Escape XSS dữ liệu người dùng
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(2)>', false)
            ->assertDontSee('<b>Ghi chú XSS</b>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            // Không lộ dữ liệu nhạy cảm
            ->assertDontSee('3999999')
            ->assertDontSee('3.999.999')
            ->assertDontSee('455555')
            ->assertDontSee('cost_price')
            ->assertDontSee($tokenHash)
            ->assertDontSee('checkout_token_hash');

        // Đảm bảo controller không select cost_price, checkout_token_hash hay cancelled_by vào model
        $loadedOrder = $detailResponse->viewData('order');
        $this->assertArrayNotHasKey('checkout_token_hash', $loadedOrder->getAttributes());
        $this->assertArrayNotHasKey('cancelled_by', $loadedOrder->getAttributes());
        foreach ($loadedOrder->items as $loadedItem) {
            $this->assertArrayNotHasKey('cost_price', $loadedItem->getAttributes());
        }

        // Kiểm tra đơn hàng đã hủy (không giả lập bước hoàn thành, ẩn nhân viên nội bộ, escape cancel_reason)
        $cancelledOrder = $this->createOrder($customer, [
            'order_code' => 'DZ-CANCEL-002',
            'status' => 'cancelled',
            'payment_status' => 'refunded',
            'cancelled_at' => now(),
            'cancelled_by' => $staff->id,
            'cancel_reason' => 'Khách đổi ý <i>nhanh</i>',
        ]);
        $this->addOrderItem($cancelledOrder, $activeProduct);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $cancelledOrder->id))
            ->assertStatus(200)
            ->assertSee('Đã hủy')
            ->assertSee('Đã hoàn tiền')
            ->assertSee('Đơn hàng đã bị hủy')
            ->assertSee('Khách đổi ý &lt;i&gt;nhanh&lt;/i&gt;', false)
            ->assertDontSee('<i>nhanh</i>', false)
            ->assertDontSee('Nhân Viên Nội Bộ XYZ');

        // Kiểm tra nhãn các trạng thái còn lại trên trang chi tiết
        $shippingOrder = $this->createOrder($customer, [
            'order_code' => 'DZ-SHIP-003',
            'status' => 'shipping',
            'payment_status' => 'partially_refunded',
        ]);
        $this->addOrderItem($shippingOrder, $activeProduct);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $shippingOrder->id))
            ->assertStatus(200)
            ->assertSee('Đang giao hàng')
            ->assertSee('Hoàn tiền một phần');
    }

    public function test_viewing_orders_never_mutates_data_and_navigation_links_work(): void
    {
        $customer = $this->customer();
        $product = $this->product(['stock_quantity' => 7]);
        $cart = $customer->cart()->create();
        $cartItem = $cart->items()->create(['product_id' => $product->id, 'quantity' => 2]);

        $order = $this->createOrder($customer, [
            'order_code' => 'DZ-READONLY-001',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'subtotal' => '20000000.00',
            'total_amount' => '20000000.00',
        ]);
        $orderItem = $this->addOrderItem($order, $product, [
            'quantity' => 2,
            'price' => '10000000.00',
            'subtotal' => '20000000.00',
        ]);

        // Mở danh sách và chi tiết nhiều lần -> không đổi dữ liệu đơn, tồn kho, giỏ hàng
        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($customer)->get(route('account.orders.index'))->assertStatus(200);
            $this->actingAs($customer)->get(route('account.orders.show', $order->id))->assertStatus(200);
        }

        $order->refresh();
        $orderItem->refresh();
        $this->assertSame('pending', $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(2, $orderItem->quantity);
        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertSame(2, $cartItem->fresh()->quantity);

        // Trang orders.success có đủ nút Xem chi tiết, Đơn hàng của tôi và Tiếp tục mua sắm
        $this->actingAs($customer)
            ->get(route('orders.success', $order->id))
            ->assertStatus(200)
            ->assertSee('Xem chi tiết đơn hàng')
            ->assertSee(route('account.orders.show', $order->id), false)
            ->assertSee('Đơn hàng của tôi')
            ->assertSee(route('account.orders.index'), false)
            ->assertSee('Tiếp tục mua sắm')
            ->assertSee(route('shop.products.index'), false);

        // Menu header/mobile offcanvas & account sidebar của Customer chứa liên kết Đơn hàng của tôi và không có link quản trị
        $this->actingAs($customer)
            ->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee(route('account.orders.index'), false)
            ->assertDontSee(route('dashboard'), false);

        $profileResponse = $this->actingAs($customer)
            ->get(route('account.profile.edit'))
            ->assertStatus(200)
            ->assertSee(route('account.orders.index'), false);
        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="' . preg_quote(route('account.orders.index'), '/') . '"[^>]*>.*?Đơn hàng của tôi.*?<\/a>/su',
            $profileResponse->getContent()
        );
    }

    public function test_order_search_keyword_does_not_leak_into_header_product_search_inputs(): void
    {
        $customer = $this->customer();
        $order = $this->createOrder($customer, ['order_code' => 'DZ-20261217-SEARCH1']);
        $this->addOrderItem($order, $this->product(['name' => 'iPhone 15 Pro']));

        // 1. Khi tìm kiếm mã đơn hàng tại /account/orders?q=...
        $orderHtml = $this->actingAs($customer)
            ->get(route('account.orders.index', ['q' => 'DZ-20261217-SEARCH1']))
            ->assertStatus(200)
            ->assertSee('DZ-20261217-SEARCH1')
            ->getContent();

        // Ô tìm đơn hàng giữ đúng từ khóa tìm đơn
        $this->assertMatchesRegularExpression(
            '/<input[^>]*id="dz-order-search-q"[^>]*value="DZ-20261217-SEARCH1"[^>]*>/u',
            $orderHtml
        );

        // Cả 2 ô tìm kiếm sản phẩm trên header (Desktop & Mobile) đều rỗng, không nhận từ khóa tìm đơn
        preg_match_all('/<input[^>]*aria-label="Tìm kiếm sản phẩm"[^>]*>/u', $orderHtml, $headerInputs);
        $this->assertCount(2, $headerInputs[0]);
        foreach ($headerInputs[0] as $inputTag) {
            $this->assertStringContainsString('value=""', $inputTag);
            $this->assertStringNotContainsString('DZ-20261217-SEARCH1', $inputTag);
        }

        // 2. Khi tìm kiếm sản phẩm tại /shop/products?q=iPhone, cả 2 ô tìm sản phẩm trên header giữ đúng từ khóa
        $productHtml = $this->actingAs($customer)
            ->get(route('shop.products.index', ['q' => 'iPhone']))
            ->assertStatus(200)
            ->getContent();

        preg_match_all('/<input[^>]*aria-label="Tìm kiếm sản phẩm"[^>]*>/u', $productHtml, $productHeaderInputs);
        $this->assertCount(2, $productHeaderInputs[0]);
        foreach ($productHeaderInputs[0] as $inputTag) {
            $this->assertStringContainsString('value="iPhone"', $inputTag);
        }
    }
}
