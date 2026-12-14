<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ShopProductDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ép root URL về http://localhost khi test trên môi trường Laragon subfolder (/DOAN2026/public)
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

    public function test_guest_and_all_roles_can_view_active_product_detail(): void
    {
        $category = Category::create(['name' => 'Máy tính bảng', 'slug' => 'may-tinh-bang']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPad Air M2 11 inch',
            'slug' => 'ipad-air-m2-11-inch',
            'description' => "Dòng mô tả 1\nDòng mô tả 2",
            'price' => 15990000,
            'cost_price' => 12500000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        // Guest
        $this->get(route('shop.products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('iPad Air M2 11 inch')
            ->assertSee('Máy tính bảng')
            ->assertSee('15.990.000 ₫')
            ->assertSee('Còn hàng')
            ->assertSee('Dòng mô tả 1')
            ->assertSee('Dòng mô tả 2');

        // Customer, Employee, Admin
        foreach (['customer', 'employee', 'admin'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($user)
                ->get(route('shop.products.show', $product->slug))
                ->assertStatus(200)
                ->assertSee('iPad Air M2 11 inch');
        }
    }

    public function test_nonexistent_slug_and_inactive_product_return_404_for_all_roles(): void
    {
        $category = Category::create(['name' => 'Laptop', 'slug' => 'laptop']);
        $inactiveProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop Da Ngung Ban',
            'slug' => 'laptop-da-ngung-ban',
            'price' => 20000000,
            'stock_quantity' => 10,
            'status' => 'inactive',
        ]);

        // Slug không tồn tại -> 404
        $this->get(route('shop.products.show', 'slug-khong-ton-tai'))
            ->assertStatus(404);

        // Sản phẩm inactive -> 404 với Guest
        $this->get(route('shop.products.show', $inactiveProduct->slug))
            ->assertStatus(404);

        // Sản phẩm inactive -> 404 kể cả với Customer, Employee và Admin trên storefront
        foreach (['customer', 'employee', 'admin'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($user)
                ->get(route('shop.products.show', $inactiveProduct->slug))
                ->assertStatus(404);
        }
    }

    public function test_active_out_of_stock_product_is_viewable_and_purchase_actions_are_disabled(): void
    {
        $category = Category::create(['name' => 'Tai nghe', 'slug' => 'tai-nghe']);
        $outOfStock = Product::create([
            'category_id' => $category->id,
            'name' => 'Sony WH-1000XM5',
            'slug' => 'sony-wh-1000xm5',
            'price' => 7490000,
            'stock_quantity' => 0,
            'status' => 'active',
        ]);

        $response = $this->get(route('shop.products.show', $outOfStock->slug));

        $response->assertStatus(200)
            ->assertSee('Sony WH-1000XM5')
            ->assertSee('Hết hàng')
            ->assertSee('Sản phẩm đã hết hàng');

        $html = $response->getContent();
        $this->assertStringContainsString('id="dz-qty-input"', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*dz-detail-cart-btn[^>]*disabled/s', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="dz-qty-input"[^>]*disabled/s', $html);
    }

    public function test_displays_full_specifications_of_current_product_only_and_handles_empty_states(): void
    {
        $category = Category::create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);
        $otherCategory = Category::create(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro',
            'slug' => 'iphone-16-pro',
            'description' => 'Mô tả chi tiết iPhone 16 Pro',
            'price' => 28990000,
            'stock_quantity' => 7,
            'status' => 'active',
        ]);

        $otherProduct = Product::create([
            'category_id' => $otherCategory->id,
            'name' => 'San Pham Trong Mo Ta Va Thong So',
            'slug' => 'san-pham-trong-mo-ta-va-thong-so',
            'description' => null,
            'price' => 9990000,
            'stock_quantity' => 3,
            'status' => 'active',
        ]);

        $product->specifications()->create(['key' => 'Màn hình', 'value' => '6.3 inch OLED']);
        $product->specifications()->create(['key' => 'Vi xử lý', 'value' => 'Apple A18 Pro']);
        $product->specifications()->create(['key' => 'Bộ nhớ', 'value' => '256GB']);

        // Sản phẩm có đầy đủ thông số theo thứ tự id tăng dần
        $this->get(route('shop.products.show', $product->slug))
            ->assertStatus(200)
            ->assertSeeInOrder(['Màn hình', '6.3 inch OLED', 'Vi xử lý', 'Apple A18 Pro', 'Bộ nhớ', '256GB'])
            ->assertDontSee('Đang cập nhật mô tả sản phẩm.')
            ->assertDontSee('Đang cập nhật thông số kỹ thuật.');

        // Sản phẩm trống mô tả, thông số và không có sản phẩm liên quan cùng danh mục
        $this->get(route('shop.products.show', $otherProduct->slug))
            ->assertStatus(200)
            ->assertSee('Đang cập nhật mô tả sản phẩm.')
            ->assertSee('Đang cập nhật thông số kỹ thuật.')
            ->assertDontSee('Apple A18 Pro')
            ->assertDontSee('Sản phẩm liên quan');
    }

    public function test_handles_valid_image_and_missing_image_placeholder(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/detail-ok.jpg', 'fake-image');

        $category = Category::create(['name' => 'Laptop', 'slug' => 'laptop']);

        $withImage = Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop Co Anh',
            'slug' => 'laptop-co-anh',
            'price' => 25000000,
            'image' => 'products/detail-ok.jpg',
            'stock_quantity' => 4,
            'status' => 'active',
        ]);

        $missingFile = Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop Thieu File Anh',
            'slug' => 'laptop-thieu-file-anh',
            'price' => 22000000,
            'image' => 'products/missing-file.jpg',
            'stock_quantity' => 4,
            'status' => 'active',
        ]);

        $this->get(route('shop.products.show', $withImage->slug))
            ->assertStatus(200)
            ->assertSee('products/detail-ok.jpg', false)
            ->assertDontSee('Chưa có hình ảnh sản phẩm');

        $this->get(route('shop.products.show', $missingFile->slug))
            ->assertStatus(200)
            ->assertDontSee('products/missing-file.jpg', false)
            ->assertSee('Chưa có hình ảnh sản phẩm');
    }

    public function test_cost_price_is_never_exposed_in_detail_html_or_view_data(): void
    {
        $category = Category::create(['name' => 'Laptop', 'slug' => 'laptop']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'MacBook Pro M4',
            'slug' => 'macbook-pro-m4',
            'price' => 42990000,
            'cost_price' => 31234567,
            'stock_quantity' => 3,
            'status' => 'active',
        ]);

        $related = Product::create([
            'category_id' => $category->id,
            'name' => 'MacBook Air M3',
            'slug' => 'macbook-air-m3',
            'price' => 26990000,
            'cost_price' => 19654321,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        $response = $this->get(route('shop.products.show', $product->slug));

        $response->assertStatus(200)
            ->assertSee('42.990.000 ₫')
            ->assertDontSee('31234567')
            ->assertDontSee('31.234.567')
            ->assertDontSee('19654321')
            ->assertDontSee('19.654.321')
            ->assertDontSee('cost_price');

        $viewProduct = $response->viewData('product');
        $viewRelated = $response->viewData('relatedProducts');

        $this->assertArrayNotHasKey('cost_price', $viewProduct->getAttributes());
        $this->assertCount(1, $viewRelated);
        $this->assertSame($related->id, $viewRelated->first()->id);
        $this->assertArrayNotHasKey('cost_price', $viewRelated->first()->getAttributes());
    }

    public function test_displays_only_approved_reviews_without_internal_ai_data_and_handles_empty_reviews(): void
    {
        $category = Category::create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Galaxy S24 Ultra',
            'slug' => 'galaxy-s24-ultra',
            'price' => 29990000,
            'stock_quantity' => 6,
            'status' => 'active',
        ]);

        $otherProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Galaxy A55 Khong Co Review',
            'slug' => 'galaxy-a55-khong-co-review',
            'price' => 9990000,
            'stock_quantity' => 6,
            'status' => 'active',
        ]);

        // Review approved của sản phẩm hiện tại (có cả dữ liệu AI nội bộ -> KHÔNG được lộ)
        $approvedReview = new Review([
            'reviewer_name' => 'Nguyễn Minh Tuấn',
            'rating' => 5,
            'content' => 'Máy mượt, pin khỏe, rất hài lòng.',
            'status' => 'approved',
        ]);
        $approvedReview->product_id = $product->id;
        $approvedReview->sentiment = 'positive';
        $approvedReview->ai_reply = 'NOI_DUNG_AI_REPLY_NOI_BO_KHONG_DUOC_LO';
        $approvedReview->reply_status = 'draft';
        $approvedReview->save();

        // Review pending & rejected -> KHÔNG được hiển thị
        $pendingReview = new Review([
            'reviewer_name' => 'Người Dùng Chờ Duyệt',
            'rating' => 1,
            'content' => 'Nội dung pending không được hiển thị',
            'status' => 'pending',
        ]);
        $pendingReview->product_id = $product->id;
        $pendingReview->save();

        $rejectedReview = new Review([
            'reviewer_name' => 'Người Dùng Bị Từ Chối',
            'rating' => 1,
            'content' => 'Nội dung rejected không được hiển thị',
            'status' => 'rejected',
        ]);
        $rejectedReview->product_id = $product->id;
        $rejectedReview->save();

        // Review approved của sản phẩm KHÁC -> KHÔNG được hiển thị ở sản phẩm này
        $otherReview = new Review([
            'reviewer_name' => 'Khách Sản Phẩm Khác',
            'rating' => 4,
            'content' => 'Đánh giá thuộc sản phẩm khác',
            'status' => 'approved',
        ]);
        $otherReview->product_id = $otherProduct->id;
        $otherReview->save();

        $response = $this->get(route('shop.products.show', $product->slug));

        $response->assertStatus(200)
            ->assertSee('Nguyễn Minh Tuấn')
            ->assertSee('5/5')
            ->assertSee('Máy mượt, pin khỏe, rất hài lòng.')
            ->assertSee('1 đánh giá')
            ->assertDontSee('Người Dùng Chờ Duyệt')
            ->assertDontSee('Nội dung pending không được hiển thị')
            ->assertDontSee('Người Dùng Bị Từ Chối')
            ->assertDontSee('Nội dung rejected không được hiển thị')
            ->assertDontSee('Khách Sản Phẩm Khác')
            ->assertDontSee('NOI_DUNG_AI_REPLY_NOI_BO_KHONG_DUOC_LO');

        // Xác nhận review model truyền ra view không chứa các cột nội bộ AI
        $loadedReview = $response->viewData('product')->reviews->first();
        $this->assertArrayNotHasKey('sentiment', $loadedReview->getAttributes());
        $this->assertArrayNotHasKey('ai_reply', $loadedReview->getAttributes());
        $this->assertArrayNotHasKey('reply_status', $loadedReview->getAttributes());

        // Sản phẩm chưa có review approved -> hiển thị empty state
        $noReviewProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'San Pham Chua Co Danh Gia',
            'slug' => 'san-pham-chua-co-danh-gia',
            'price' => 5000000,
            'stock_quantity' => 2,
            'status' => 'active',
        ]);

        $this->get(route('shop.products.show', $noReviewProduct->slug))
            ->assertStatus(200)
            ->assertSee('Chưa có đánh giá nào.');
    }

    public function test_related_products_same_category_active_max_4_descending_and_excludes_current(): void
    {
        $catMain = Category::create(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);
        $catOther = Category::create(['name' => 'Màn hình', 'slug' => 'man-hinh']);

        $current = Product::create([
            'category_id' => $catMain->id,
            'name' => 'San Pham Dang Xem',
            'slug' => 'san-pham-dang-xem',
            'price' => 500000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        // 5 sản phẩm active cùng danh mục (trong đó có sản phẩm hết hàng)
        for ($i = 1; $i <= 5; $i++) {
            $label = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Product::create([
                'category_id' => $catMain->id,
                'name' => "Lien Quan {$label}",
                'slug' => "lien-quan-{$label}",
                'price' => 100000 * $i,
                'stock_quantity' => $i === 5 ? 0 : $i,
                'status' => 'active',
            ]);
        }

        // Sản phẩm inactive cùng danh mục -> không xuất hiện
        Product::create([
            'category_id' => $catMain->id,
            'name' => 'Lien Quan Inactive',
            'slug' => 'lien-quan-inactive',
            'price' => 300000,
            'stock_quantity' => 5,
            'status' => 'inactive',
        ]);

        // Sản phẩm active KHÁC danh mục -> không xuất hiện
        Product::create([
            'category_id' => $catOther->id,
            'name' => 'San Pham Khac Danh Muc',
            'slug' => 'san-pham-khac-danh-muc',
            'price' => 4000000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        $response = $this->get(route('shop.products.show', $current->slug));

        $response->assertStatus(200)
            ->assertSee('Sản phẩm liên quan')
            ->assertSeeInOrder(['Lien Quan 05', 'Lien Quan 04', 'Lien Quan 03', 'Lien Quan 02'])
            ->assertDontSee('Lien Quan 01')
            ->assertDontSee('Lien Quan Inactive')
            ->assertDontSee('San Pham Khac Danh Muc');

        $relatedIds = $response->viewData('relatedProducts')->pluck('id')->all();
        $this->assertCount(4, $relatedIds);
        $this->assertNotContains($current->id, $relatedIds);
    }

    public function test_homepage_detail_link_navigates_to_product_detail_and_escapes_xss(): void
    {
        $category = Category::create(['name' => '<b>Danh muc</b>', 'slug' => 'danh-muc-xss']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => '<script>alert("name")</script>Tai nghe Pro',
            'slug' => 'tai-nghe-pro',
            'description' => '<img src=x onerror=alert("desc")>Mo ta an toan',
            'price' => 3200000,
            'stock_quantity' => 4,
            'status' => 'active',
        ]);

        $product->specifications()->create([
            'key' => 'Pin',
            'value' => '<script>alert("spec")</script>30h',
        ]);

        $review = new Review([
            'reviewer_name' => '<b>Reviewer</b>',
            'rating' => 5,
            'content' => '<script>alert("review")</script>Tot lam',
            'status' => 'approved',
        ]);
        $review->product_id = $product->id;
        $review->save();

        // Liên kết Xem chi tiết trên trang chủ trỏ đúng tới trang chi tiết sản phẩm
        $detailUrl = route('shop.products.show', $product->slug);
        $this->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee($detailUrl, false);

        // Truy cập trang chi tiết: escape toàn bộ HTML/script
        $this->get($detailUrl)
            ->assertStatus(200)
            ->assertDontSee('<script>alert("name")</script>', false)
            ->assertDontSee('<img src=x onerror=alert("desc")>', false)
            ->assertDontSee('<script>alert("spec")</script>', false)
            ->assertDontSee('<script>alert("review")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;name&quot;)&lt;/script&gt;Tai nghe Pro', false);
    }
}
