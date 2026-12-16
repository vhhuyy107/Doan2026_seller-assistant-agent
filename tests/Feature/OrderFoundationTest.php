<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class OrderFoundationTest extends TestCase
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

    private function createOrderRecord(User $customer, array $overrides = []): Order
    {
        $order = new Order();
        $order->user_id = $customer->id;
        $order->order_code = $overrides['order_code'] ?? ('DZ-' . uniqid());
        $order->recipient_name = $overrides['recipient_name'] ?? 'Nguyễn Văn Khách';
        $order->recipient_phone = $overrides['recipient_phone'] ?? '0901234567';
        $order->shipping_address = $overrides['shipping_address'] ?? '123 Nguyễn Huệ, Quận 1, TP.HCM';
        $order->subtotal = $overrides['subtotal'] ?? '25000000.00';
        $order->total_amount = $overrides['total_amount'] ?? '25000000.00';

        foreach (['shipping_fee', 'payment_method', 'payment_status', 'status', 'note', 'cancel_reason', 'completed_at', 'cancelled_at', 'cancelled_by'] as $optionalField) {
            if (array_key_exists($optionalField, $overrides)) {
                $order->{$optionalField} = $overrides[$optionalField];
            }
        }

        $order->save();

        return $order->fresh();
    }

    private function createOrderItemRecord(Order $order, Product $product, array $overrides = []): OrderItem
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

    public function test_can_create_order_and_order_items_with_defaults_relationships_casts_and_hidden_cost_price(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro',
            'slug' => 'iphone-16-pro',
            'price' => '28990000.50',
            'cost_price' => '24123456.75',
            'stock_quantity' => 10,
            'status' => 'active',
        ]);

        $order = $this->createOrderRecord($customer, [
            'order_code' => 'DZ-20261215-0001',
            'subtotal' => '57980001.00',
            'total_amount' => '57980001.00',
            'completed_at' => '2026-12-15 10:30:00',
        ]);

        // Giá trị mặc định và casts của Order
        $this->assertSame('0.00', $order->shipping_fee);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('pending', $order->status);
        $this->assertSame('57980001.00', $order->subtotal);
        $this->assertSame('57980001.00', $order->total_amount);
        $this->assertNull($order->cancelled_by);
        $this->assertNull($order->cancelled_at);
        $this->assertInstanceOf(CarbonInterface::class, $order->completed_at);

        $item = $this->createOrderItemRecord($order, $product, [
            'quantity' => 2,
            'subtotal' => '57980001.00',
        ]);

        // Casts của OrderItem
        $this->assertSame('28990000.50', $item->price);
        $this->assertSame('24123456.75', $item->cost_price);
        $this->assertSame(2, $item->quantity);
        $this->assertSame('57980001.00', $item->subtotal);

        // Ẩn cost_price khi serialize mặc định, nhưng vẫn đọc được trực tiếp trên model
        $serializedArray = $item->toArray();
        $serializedJson = $item->toJson();
        $this->assertArrayNotHasKey('cost_price', $serializedArray);
        $this->assertStringNotContainsString('cost_price', $serializedJson);
        $this->assertStringNotContainsString('24123456.75', $serializedJson);

        // Quan hệ giữa User, Order, OrderItem và Product
        $this->assertTrue($order->user->is($customer));
        $this->assertCount(1, $order->items);
        $this->assertTrue($order->items->first()->is($item));
        $this->assertTrue($item->order->is($order));
        $this->assertTrue($item->product->is($product));
        $this->assertCount(1, $customer->orders);
        $this->assertTrue($customer->orders->first()->is($order));
        $this->assertCount(1, $product->orderItems);
        $this->assertTrue($product->orderItems->first()->is($item));
    }

    public function test_mass_assignment_protection_blocks_sensitive_order_and_order_item_fields(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $attacker = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $order = new Order([
            'user_id' => $attacker->id,
            'order_code' => 'HACKED-001',
            'checkout_token_hash' => hash('sha256', 'spoofed-token'),
            'recipient_name' => 'Người nhận hợp lệ',
            'recipient_phone' => '0909998887',
            'shipping_address' => '456 Lê Lợi, Quận 1, TP.HCM',
            'subtotal' => 1,
            'shipping_fee' => 0,
            'total_amount' => 1,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'paid',
            'status' => 'completed',
            'note' => 'Giao giờ hành chính',
            'cancel_reason' => 'Giả mạo hủy',
            'completed_at' => '2026-12-15 12:00:00',
            'cancelled_at' => '2026-12-15 12:00:00',
            'cancelled_by' => $attacker->id,
        ]);

        // Các trường giao nhận hợp lệ được fill, toàn bộ trường nhạy cảm bị bỏ qua
        $this->assertSame('Người nhận hợp lệ', $order->recipient_name);
        $this->assertSame('0909998887', $order->recipient_phone);
        $this->assertSame('456 Lê Lợi, Quận 1, TP.HCM', $order->shipping_address);
        $this->assertSame('Giao giờ hành chính', $order->note);

        $this->assertNull($order->user_id);
        $this->assertNull($order->order_code);
        $this->assertNull($order->checkout_token_hash);
        $this->assertNull($order->subtotal);
        $this->assertNull($order->total_amount);
        $this->assertNull($order->payment_status);
        $this->assertNull($order->status);
        $this->assertNull($order->cancelled_by);

        // OrderItem không cho phép mass assignment trường nào từ input (ném MassAssignmentException)
        $massAssignmentBlocked = false;
        try {
            new OrderItem([
                'order_id' => 999,
                'product_id' => 999,
                'product_name' => 'Fake Product',
                'price' => 1,
                'cost_price' => 1,
                'quantity' => 99,
                'subtotal' => 99,
            ]);
        } catch (MassAssignmentException $e) {
            $massAssignmentBlocked = true;
        }
        $this->assertTrue($massAssignmentBlocked, 'Phải chặn mass assignment trên OrderItem.');

        // Gán tường minh vẫn lưu thành công
        $order->user_id = $customer->id;
        $order->order_code = 'DZ-SAFE-001';
        $order->subtotal = '1000000.00';
        $order->total_amount = '1000000.00';
        $order->save();
        $this->assertDatabaseHas('orders', [
            'order_code' => 'DZ-SAFE-001',
            'user_id' => $customer->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_order_code_must_be_unique_and_invalid_foreign_keys_are_rejected(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $order1 = $this->createOrderRecord($customer, [
            'order_code' => 'DZ-UNIQUE-001',
            'status' => 'cancelled',
            'cancel_reason' => 'Khách đổi ý',
            'cancelled_at' => now(),
            'cancelled_by' => $admin->id,
        ]);
        $this->assertTrue($order1->cancelledBy->is($admin));

        // Trùng order_code -> vi phạm unique constraint
        $duplicateCodeRejected = false;
        try {
            $this->createOrderRecord($customer, ['order_code' => 'DZ-UNIQUE-001']);
        } catch (QueryException $e) {
            $duplicateCodeRejected = true;
        }
        $this->assertTrue($duplicateCodeRejected, 'Phải chặn trùng order_code.');

        // user_id không tồn tại -> vi phạm khóa ngoại
        $invalidUserRejected = false;
        try {
            $invalidOrder = new Order([
                'recipient_name' => 'Test',
                'recipient_phone' => '0901234567',
                'shipping_address' => '123 Test',
            ]);
            $invalidOrder->user_id = 999999;
            $invalidOrder->order_code = 'DZ-INVALID-USER';
            $invalidOrder->subtotal = '100000.00';
            $invalidOrder->total_amount = '100000.00';
            $invalidOrder->save();
        } catch (QueryException $e) {
            $invalidUserRejected = true;
        }
        $this->assertTrue($invalidUserRejected, 'Phải chặn user_id không tồn tại.');

        // order_id hoặc product_id không tồn tại -> vi phạm khóa ngoại
        $invalidItemRejected = false;
        try {
            $invalidItem = new OrderItem();
            $invalidItem->order_id = $order1->id;
            $invalidItem->product_id = 999999;
            $invalidItem->product_name = 'Không tồn tại';
            $invalidItem->price = '100000.00';
            $invalidItem->quantity = 1;
            $invalidItem->subtotal = '100000.00';
            $invalidItem->save();
        } catch (QueryException $e) {
            $invalidItemRejected = true;
        }
        $this->assertTrue($invalidItemRejected, 'Phải chặn product_id không tồn tại.');
    }

    public function test_unique_composite_order_product_and_foreign_keys(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $category = Category::create(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Sạc nhanh 65W',
            'slug' => 'sac-nhanh-65w',
            'price' => 650000,
            'stock_quantity' => 20,
            'status' => 'active',
        ]);

        $order1 = $this->createOrderRecord($customer, [
            'order_code' => 'DZ-FK-001',
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $admin->id,
        ]);
        $order2 = $this->createOrderRecord($customer, ['order_code' => 'DZ-FK-002']);

        $this->createOrderItemRecord($order1, $product, ['quantity' => 1, 'subtotal' => '650000.00']);
        // Cùng product_id ở đơn hàng khác phải hợp lệ
        $this->createOrderItemRecord($order2, $product, ['quantity' => 2, 'subtotal' => '1300000.00']);
        $this->assertSame(2, OrderItem::count());

        // Trùng (order_id, product_id) trong cùng đơn hàng bị chặn
        $duplicateThrown = false;
        try {
            $this->createOrderItemRecord($order1, $product, ['quantity' => 3, 'subtotal' => '1950000.00']);
        } catch (QueryException $e) {
            $duplicateThrown = true;
        }
        $this->assertTrue($duplicateThrown, 'Phải chặn trùng product_id trong cùng order_id.');

        // Không thể xóa User đang sở hữu đơn hàng (RESTRICT)
        $userDeleteBlocked = false;
        try {
            $customer->delete();
        } catch (QueryException $e) {
            $userDeleteBlocked = true;
        }
        $this->assertTrue($userDeleteBlocked, 'Phải chặn xóa User đang sở hữu đơn hàng.');
        $this->assertDatabaseHas('users', ['id' => $customer->id]);

        // Không thể xóa Product đang nằm trong order_items ở tầng DB (RESTRICT)
        $productDeleteBlocked = false;
        try {
            $product->delete();
        } catch (QueryException $e) {
            $productDeleteBlocked = true;
        }
        $this->assertTrue($productDeleteBlocked, 'Phải chặn xóa Product đã xuất hiện trong order_items.');
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        // cancelled_by có thể set null khi User thực hiện hủy (không sở hữu đơn nào) bị xóa (nullOnDelete)
        $admin->delete();
        $this->assertDatabaseMissing('users', ['id' => $admin->id]);
        $order1->refresh();
        $this->assertNull($order1->cancelled_by);
        $this->assertDatabaseHas('orders', ['id' => $order1->id, 'order_code' => 'DZ-FK-001']);

        // Xóa order ở tầng DB sẽ cascade xóa order_items thuộc đơn đó
        $order1->delete();
        $this->assertDatabaseMissing('orders', ['id' => $order1->id]);
        $this->assertSame(1, OrderItem::where('order_id', $order2->id)->count());
    }

    public function test_order_and_item_snapshots_remain_unchanged_when_user_address_or_product_changes(): void
    {
        $customer = User::factory()->create([
            'name' => 'Trần Thị Cũ',
            'phone' => '0901111111',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $address = $customer->addresses()->create([
            'recipient_name' => 'Trần Thị Cũ',
            'phone' => '0901111111',
            'address' => '10 Đường Cũ, Quận 3, TP.HCM',
            'is_default' => true,
        ]);

        $category = Category::create(['name' => 'Âm thanh', 'slug' => 'am-thanh']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Loa Bluetooth Đời 1',
            'slug' => 'loa-bluetooth-doi-1',
            'price' => '1500000.00',
            'cost_price' => '1050000.00',
            'stock_quantity' => 8,
            'status' => 'active',
        ]);

        $order = $this->createOrderRecord($customer, [
            'order_code' => 'DZ-SNAP-001',
            'recipient_name' => $address->recipient_name,
            'recipient_phone' => $address->phone,
            'shipping_address' => $address->address,
            'subtotal' => '3000000.00',
            'total_amount' => '3000000.00',
        ]);
        $item = $this->createOrderItemRecord($order, $product, [
            'quantity' => 2,
            'subtotal' => '3000000.00',
        ]);

        // Cập nhật hồ sơ User, Address và Product sau khi đặt hàng
        $customer->update([
            'name' => 'Trần Thị Mới',
            'phone' => '0988888888',
        ]);
        $address->update([
            'recipient_name' => 'Người Nhận Mới',
            'phone' => '0977777777',
            'address' => '99 Đường Mới, Thủ Đức, TP.HCM',
        ]);
        $product->update([
            'name' => 'Loa Bluetooth Đời 2',
            'price' => '2200000.00',
            'cost_price' => '1600000.00',
            'status' => 'inactive',
        ]);

        $order->refresh();
        $item->refresh();

        // Snapshot lịch sử đơn hàng phải giữ nguyên tuyệt đối
        $this->assertSame('Trần Thị Cũ', $order->recipient_name);
        $this->assertSame('0901111111', $order->recipient_phone);
        $this->assertSame('10 Đường Cũ, Quận 3, TP.HCM', $order->shipping_address);
        $this->assertSame('3000000.00', $order->subtotal);
        $this->assertSame('3000000.00', $order->total_amount);

        $this->assertSame('Loa Bluetooth Đời 1', $item->product_name);
        $this->assertSame('1500000.00', $item->price);
        $this->assertSame('1050000.00', $item->cost_price);
        $this->assertSame('3000000.00', $item->subtotal);
    }

    public function test_product_controller_blocks_deleting_product_with_order_history_and_preserves_image_and_related_data(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $category = Category::create(['name' => 'Máy tính bảng', 'slug' => 'may-tinh-bang']);

        $imagePath = UploadedFile::fake()->image('ipad.jpg')->store('products', 'public');
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPad Air M2',
            'slug' => 'ipad-air-m2',
            'price' => 16990000,
            'stock_quantity' => 5,
            'image' => $imagePath,
            'status' => 'active',
        ]);

        $spec = $product->specifications()->create([
            'key' => 'Chip',
            'value' => 'Apple M2',
        ]);
        $review = new Review([
            'reviewer_name' => 'Khách A',
            'rating' => 5,
            'content' => 'Sản phẩm rất tốt',
            'status' => 'approved',
        ]);
        $review->product_id = $product->id;
        $review->save();

        $order = $this->createOrderRecord($customer, [
            'order_code' => 'DZ-PROTECT-001',
            'subtotal' => '16990000.00',
            'total_amount' => '16990000.00',
        ]);
        $this->createOrderItemRecord($order, $product, ['quantity' => 1, 'subtotal' => '16990000.00']);

        // Thử xóa sản phẩm đã có đơn hàng qua ProductController
        $response = $this->actingAs($admin)
            ->delete(route('products.destroy', $product));

        $response->assertRedirect(route('products.index'))
            ->assertSessionHas('error');

        $errorMessage = session('error');
        $this->assertStringContainsString('Không thể xóa sản phẩm', $errorMessage);
        $this->assertStringContainsString('Ngừng kinh doanh', $errorMessage);
        $this->assertStringNotContainsString('SQLSTATE', $errorMessage);

        // Sản phẩm, ảnh và dữ liệu liên quan phải còn nguyên vẹn
        $this->assertDatabaseHas('products', ['id' => $product->id, 'image' => $imagePath]);
        $this->assertDatabaseHas('specifications', ['id' => $spec->id]);
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
        Storage::disk('public')->assertExists($imagePath);
    }

    public function test_product_without_order_history_can_still_be_deleted_with_its_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $category = Category::create(['name' => 'Đồng hồ', 'slug' => 'dong-ho']);

        $imagePath = UploadedFile::fake()->image('watch.jpg')->store('products', 'public');
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Apple Watch Series 10',
            'slug' => 'apple-watch-series-10',
            'price' => 10990000,
            'stock_quantity' => 4,
            'image' => $imagePath,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }
}
