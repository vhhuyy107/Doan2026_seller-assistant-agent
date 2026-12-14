<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ShopHomepageTest extends TestCase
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

    public function test_guest_and_customer_can_access_homepage_and_see_hero_and_ai_sections(): void
    {
        $this->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('Công nghệ dành cho bạn.')
            ->assertSee('Khám phá sản phẩm')
            ->assertSee('Tư vấn cùng AI')
            ->assertSee('Khám phá danh mục')
            ->assertSee('Sản phẩm nổi bật')
            ->assertSee('Chọn công nghệ dễ dàng hơn.');

        $customer = User::factory()->create([
            'name' => 'Khach Hang Test',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('Công nghệ dành cho bạn.')
            ->assertSee('Khach Hang Test');
    }

    public function test_homepage_shows_empty_states_when_no_categories_or_products(): void
    {
        $this->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('Chưa có danh mục sản phẩm nào')
            ->assertSee('Hiện chưa có sản phẩm nào đang kinh doanh');
    }

    public function test_homepage_displays_real_categories_with_icons_and_fallback(): void
    {
        Category::create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai',
        ]);

        Category::create([
            'name' => 'Thiết bị đặc thù',
            'slug' => 'thiet-bi-dac-thu',
        ]);

        $this->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('Điện thoại')
            ->assertSee('Thiết bị đặc thù')
            ->assertSee('bi-phone', false)
            ->assertSee('bi-grid', false)
            ->assertDontSee('Chưa có danh mục sản phẩm nào');
    }

    public function test_homepage_displays_active_in_stock_and_out_of_stock_but_hides_inactive(): void
    {
        $category = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'MacBook Air M3',
            'slug' => 'macbook-air-m3',
            'price' => 26990000,
            'cost_price' => 21000000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Dell XPS 13 Het Hang',
            'slug' => 'dell-xps-13-het-hang',
            'price' => 34990000,
            'cost_price' => 29000000,
            'stock_quantity' => 0,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'San Pham Ngung Kinh Doanh',
            'slug' => 'san-pham-ngung-kinh-doanh',
            'price' => 12000000,
            'cost_price' => 9000000,
            'stock_quantity' => 20,
            'status' => 'inactive',
        ]);

        $response = $this->get(route('shop.index'));

        $response->assertStatus(200)
            ->assertSee('MacBook Air M3')
            ->assertSee('26.990.000 ₫')
            ->assertSee('Còn hàng')
            ->assertSee(route('shop.products.show', 'macbook-air-m3'), false)
            ->assertSee('Dell XPS 13 Het Hang')
            ->assertSee('34.990.000 ₫')
            ->assertSee('Hết hàng')
            ->assertSee(route('shop.products.show', 'dell-xps-13-het-hang'), false)
            ->assertDontSee('San Pham Ngung Kinh Doanh');
    }

    public function test_homepage_limits_to_8_latest_active_products_in_descending_id_order(): void
    {
        $category = Category::create([
            'name' => 'Phụ kiện',
            'slug' => 'phu-kien',
        ]);

        for ($i = 1; $i <= 10; $i++) {
            $label = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Product::create([
                'category_id' => $category->id,
                'name' => "San Pham {$label}",
                'slug' => "san-pham-{$label}",
                'price' => 1000000 * $i,
                'stock_quantity' => $i,
                'status' => 'active',
            ]);
        }

        $response = $this->get(route('shop.index'));

        $response->assertStatus(200)
            ->assertSeeInOrder([
                'San Pham 10',
                'San Pham 09',
                'San Pham 08',
                'San Pham 07',
                'San Pham 06',
                'San Pham 05',
                'San Pham 04',
                'San Pham 03',
            ])
            ->assertDontSee('San Pham 02')
            ->assertDontSee('San Pham 01');
    }

    public function test_cost_price_is_never_exposed_in_homepage_html_or_view_data(): void
    {
        $category = Category::create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro',
            'slug' => 'iphone-16-pro',
            'price' => 28990000,
            'cost_price' => 19876543,
            'stock_quantity' => 8,
            'status' => 'active',
        ]);

        $response = $this->get(route('shop.index'));

        $response->assertStatus(200)
            ->assertSee('28.990.000 ₫')
            ->assertDontSee('19876543')
            ->assertDontSee('19.876.543')
            ->assertDontSee('cost_price');

        // Xác nhận collection truyền sang view không tải thuộc tính cost_price
        $products = $response->viewData('products');
        $this->assertCount(1, $products);
        $this->assertArrayNotHasKey('cost_price', $products->first()->getAttributes());
    }

    public function test_homepage_shows_real_specifications_and_fallback_when_empty(): void
    {
        $category = Category::create([
            'name' => 'Máy tính bảng',
            'slug' => 'may-tinh-bang',
        ]);

        $withSpecs = Product::create([
            'category_id' => $category->id,
            'name' => 'iPad Air M2',
            'slug' => 'ipad-air-m2',
            'price' => 15990000,
            'stock_quantity' => 4,
            'status' => 'active',
        ]);

        $withSpecs->specifications()->create([
            'key' => 'Chip',
            'value' => 'Apple M2',
        ]);
        $withSpecs->specifications()->create([
            'key' => 'Bộ nhớ',
            'value' => '128GB',
        ]);
        $withSpecs->specifications()->create([
            'key' => 'Thông số thứ 3',
            'value' => 'Không cần hiển thị hết trên card',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Tablet Chua Co Thong So',
            'slug' => 'tablet-chua-co-thong-so',
            'price' => 8500000,
            'stock_quantity' => 3,
            'status' => 'active',
        ]);

        $this->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('Chip: Apple M2')
            ->assertSee('Bộ nhớ: 128GB')
            ->assertDontSee('Thông số thứ 3')
            ->assertSee('Đang cập nhật thông số');
    }

    public function test_homepage_handles_valid_image_and_missing_image_fallback(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/demo-phone.jpg', 'fake-image-content');

        $category = Category::create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Phone Co Anh',
            'slug' => 'phone-co-anh',
            'price' => 19990000,
            'image' => 'products/demo-phone.jpg',
            'stock_quantity' => 6,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Phone Khong Co Anh',
            'slug' => 'phone-khong-co-anh',
            'price' => 9990000,
            'image' => null,
            'stock_quantity' => 6,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Phone Anh Bi Mat File',
            'slug' => 'phone-anh-bi-mat-file',
            'price' => 7990000,
            'image' => 'products/not-found.jpg',
            'stock_quantity' => 6,
            'status' => 'active',
        ]);

        $this->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('products/demo-phone.jpg', false)
            ->assertDontSee('products/not-found.jpg', false)
            ->assertSee('Chưa có ảnh');
    }

    public function test_homepage_escapes_html_from_database_safely(): void
    {
        $category = Category::create([
            'name' => '<b>Danh muc XSS</b>',
            'slug' => 'danh-muc-xss',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => '<script>alert("xss")</script>Laptop',
            'slug' => 'laptop-xss',
            'price' => 15000000,
            'stock_quantity' => 2,
            'status' => 'active',
        ]);

        $product->specifications()->create([
            'key' => 'CPU',
            'value' => '<img src=x onerror=alert(1)>',
        ]);

        $this->get(route('shop.index'))
            ->assertStatus(200)
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;Laptop', false);
    }
}
