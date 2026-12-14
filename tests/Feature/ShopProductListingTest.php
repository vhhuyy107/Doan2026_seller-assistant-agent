<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ShopProductListingTest extends TestCase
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

    public function test_guest_and_all_roles_can_access_listing_and_only_active_products_without_cost_price_are_shown(): void
    {
        $category = Category::create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);

        Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro Active',
            'slug' => 'iphone-16-pro-active',
            'price' => 28990000,
            'cost_price' => 21456789,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Pixel 9 Out Of Stock Active',
            'slug' => 'pixel-9-out-of-stock-active',
            'price' => 19990000,
            'cost_price' => 14987654,
            'stock_quantity' => 0,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Phone Ngung Kinh Doanh',
            'slug' => 'phone-ngung-kinh-doanh',
            'price' => 15000000,
            'cost_price' => 11000000,
            'stock_quantity' => 10,
            'status' => 'inactive',
        ]);

        $response = $this->get(route('shop.products.index'));

        $response->assertStatus(200)
            ->assertSee('iPhone 16 Pro Active')
            ->assertSee('Pixel 9 Out Of Stock Active')
            ->assertDontSee('Phone Ngung Kinh Doanh')
            ->assertDontSee('21456789')
            ->assertDontSee('21.456.789')
            ->assertDontSee('14987654')
            ->assertDontSee('cost_price');

        $paginator = $response->viewData('products');
        $this->assertSame(2, $paginator->total());
        foreach ($paginator->items() as $item) {
            $this->assertArrayNotHasKey('cost_price', $item->getAttributes());
        }

        // Các vai trò đã đăng nhập đều truy cập thành công
        foreach (['customer', 'employee', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($user)
                ->get(route('shop.products.index'))
                ->assertStatus(200)
                ->assertSee('iPhone 16 Pro Active');
        }
    }

    public function test_search_by_keyword_and_empty_state_when_not_found(): void
    {
        $cat = Category::create(['name' => 'Laptop', 'slug' => 'laptop']);

        Product::create([
            'category_id' => $cat->id,
            'name' => 'MacBook Air M3 13 inch',
            'slug' => 'macbook-air-m3-13-inch',
            'price' => 26990000,
            'stock_quantity' => 4,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $cat->id,
            'name' => 'Dell XPS 13 9340',
            'slug' => 'dell-xps-13-9340',
            'price' => 34990000,
            'stock_quantity' => 3,
            'status' => 'active',
        ]);

        // Tìm theo tên có khoảng trắng thừa
        $this->get(route('shop.products.index', ['q' => '  MacBook Air  ']))
            ->assertStatus(200)
            ->assertSee('MacBook Air M3 13 inch')
            ->assertDontSee('Dell XPS 13 9340');

        // Không có sản phẩm khớp -> hiển thị Empty state & nút Xóa bộ lọc
        $this->get(route('shop.products.index', ['q' => 'KhongCoSanPhamNay']))
            ->assertStatus(200)
            ->assertSee('Không tìm thấy sản phẩm phù hợp')
            ->assertSee('Xóa bộ lọc');
    }

    public function test_individual_and_combined_filters_category_price_and_in_stock(): void
    {
        $catPhone = Category::create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);
        $catLaptop = Category::create(['name' => 'Laptop', 'slug' => 'laptop']);

        Product::create([
            'category_id' => $catPhone->id,
            'name' => 'iPhone 15 Tieu Chuan',
            'slug' => 'iphone-15-tieu-chuan',
            'price' => 19000000,
            'stock_quantity' => 6,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $catPhone->id,
            'name' => 'iPhone 16 Pro Max',
            'slug' => 'iphone-16-pro-max',
            'price' => 33000000,
            'stock_quantity' => 4,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $catPhone->id,
            'name' => 'iPhone 14 Het Hang',
            'slug' => 'iphone-14-het-hang',
            'price' => 17000000,
            'stock_quantity' => 0,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $catLaptop->id,
            'name' => 'iPhone Dock Laptop',
            'slug' => 'iphone-dock-laptop',
            'price' => 18500000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        // 1. Lọc riêng danh mục
        $this->get(route('shop.products.index', ['category' => 'laptop']))
            ->assertStatus(200)
            ->assertSee('iPhone Dock Laptop')
            ->assertDontSee('iPhone 15 Tieu Chuan');

        // 2. Lọc riêng khoảng giá
        $this->get(route('shop.products.index', ['min_price' => 18000000, 'max_price' => 25000000]))
            ->assertStatus(200)
            ->assertSee('iPhone 15 Tieu Chuan')
            ->assertSee('iPhone Dock Laptop')
            ->assertDontSee('iPhone 16 Pro Max')
            ->assertDontSee('iPhone 14 Het Hang');

        // 3. Lọc riêng còn hàng
        $this->get(route('shop.products.index', ['in_stock' => '1']))
            ->assertStatus(200)
            ->assertSee('iPhone 15 Tieu Chuan')
            ->assertDontSee('iPhone 14 Het Hang');

        // 4. Kết hợp tất cả điều kiện: q + category + min_price + max_price + in_stock
        $this->get(route('shop.products.index', [
            'q' => 'iPhone',
            'category' => 'dien-thoai',
            'min_price' => 16000000,
            'max_price' => 25000000,
            'in_stock' => '1',
        ]))
            ->assertStatus(200)
            ->assertSee('iPhone 15 Tieu Chuan')
            ->assertDontSee('iPhone 16 Pro Max')
            ->assertDontSee('iPhone 14 Het Hang')
            ->assertDontSee('iPhone Dock Laptop');
    }

    public function test_sorting_modes_newest_price_asc_price_desc_with_stable_id_tie_breaker(): void
    {
        $cat = Category::create(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);

        Product::create([
            'category_id' => $cat->id,
            'name' => 'SP Gia Trung Cu',
            'slug' => 'sp-gia-trung-cu',
            'price' => 500000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $cat->id,
            'name' => 'SP Gia Cao',
            'slug' => 'sp-gia-cao',
            'price' => 1200000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $cat->id,
            'name' => 'SP Gia Trung Moi',
            'slug' => 'sp-gia-trung-moi',
            'price' => 500000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $cat->id,
            'name' => 'SP Gia Thap',
            'slug' => 'sp-gia-thap',
            'price' => 200000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        // Mặc định (newest -> id DESC)
        $this->get(route('shop.products.index'))
            ->assertStatus(200)
            ->assertSeeInOrder(['SP Gia Thap', 'SP Gia Trung Moi', 'SP Gia Cao', 'SP Gia Trung Cu']);

        // Giá tăng dần (cùng giá 500.000 -> id DESC: Moi đứng trước Cu)
        $this->get(route('shop.products.index', ['sort' => 'price_asc']))
            ->assertStatus(200)
            ->assertSeeInOrder(['SP Gia Thap', 'SP Gia Trung Moi', 'SP Gia Trung Cu', 'SP Gia Cao']);

        // Giá giảm dần (cùng giá 500.000 -> id DESC: Moi đứng trước Cu)
        $this->get(route('shop.products.index', ['sort' => 'price_desc']))
            ->assertStatus(200)
            ->assertSeeInOrder(['SP Gia Cao', 'SP Gia Trung Moi', 'SP Gia Trung Cu', 'SP Gia Thap']);
    }

    public function test_pagination_12_per_page_and_preserves_valid_filter_parameters(): void
    {
        $cat = Category::create(['name' => 'Tai nghe', 'slug' => 'tai-nghe']);

        for ($i = 1; $i <= 15; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Product::create([
                'category_id' => $cat->id,
                'name' => "Tai Nghe Test {$num}",
                'slug' => "tai-nghe-test-{$num}",
                'price' => 100000 * $i,
                'stock_quantity' => 3,
                'status' => 'active',
            ]);
        }

        // Trang 1 hiển thị 12 sản phẩm mới nhất (15..04), link trang 2 giữ nguyên các bộ lọc
        $page1 = $this->get(route('shop.products.index', [
            'q' => 'Tai Nghe',
            'category' => 'tai-nghe',
            'in_stock' => '1',
            'sort' => 'price_desc',
        ]));

        $page1->assertStatus(200)
            ->assertSee('Tai Nghe Test 15')
            ->assertSee('Tai Nghe Test 04')
            ->assertDontSee('Tai Nghe Test 03');

        $html = $page1->getContent();
        $this->assertStringContainsString('category=tai-nghe', $html);
        $this->assertStringContainsString('in_stock=1', $html);
        $this->assertStringContainsString('sort=price_desc', $html);
        $this->assertStringContainsString('page=2', $html);

        // Trang 2 hiển thị 3 sản phẩm còn lại (03..01)
        $this->get(route('shop.products.index', [
            'q' => 'Tai Nghe',
            'category' => 'tai-nghe',
            'in_stock' => '1',
            'sort' => 'price_desc',
            'page' => 2,
        ]))
            ->assertStatus(200)
            ->assertSeeInOrder(['Tai Nghe Test 03', 'Tai Nghe Test 02', 'Tai Nghe Test 01'])
            ->assertDontSee('Tai Nghe Test 15');
    }

    public function test_invalid_query_parameters_arrays_and_price_ranges_do_not_cause_500_or_redirect_loop(): void
    {
        Category::create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);

        // 1. min_price > max_price -> trả 200 kèm thông báo tiếng Việt, không redirect loop
        $this->get(route('shop.products.index', [
            'min_price' => 30000000,
            'max_price' => 10000000,
        ]))
            ->assertStatus(200)
            ->assertSee('Giá tối thiểu không được lớn hơn giá tối đa.');

        // 2. Giá âm, chữ, danh mục không tồn tại, sort sai / cố tình chèn SQL
        $this->get(route('shop.products.index', [
            'category' => 'danh-muc-ao',
            'min_price' => '-500',
            'max_price' => 'abc',
            'sort' => 'price desc; DROP TABLE products',
        ]))
            ->assertStatus(200)
            ->assertSee('Danh mục đã chọn không tồn tại.')
            ->assertSee('Giá tối thiểu phải là số không âm hợp lệ.')
            ->assertSee('Giá tối đa phải là số không âm hợp lệ.')
            ->assertSee('Tùy chọn sắp xếp không hợp lệ');

        // 3. Từ khóa dài quá 255 ký tự
        $this->get(route('shop.products.index', [
            'q' => str_repeat('a', 260),
        ]))
            ->assertStatus(200)
            ->assertSee('Từ khóa tìm kiếm không được vượt quá 255 ký tự.');

        // 4. Toàn bộ tham số truyền dạng array (?q[]=a&category[]=b...) -> không lỗi 500
        $this->get('/shop/products?q[]=arr&category[]=arr&min_price[]=1&max_price[]=2&in_stock[]=1&sort[]=arr&page[]=1')
            ->assertStatus(200)
            ->assertSee('Từ khóa tìm kiếm không hợp lệ.')
            ->assertSee('Danh mục lọc không hợp lệ.');
    }

    public function test_escapes_xss_in_search_keyword_and_connects_header_homepage_and_detail_links(): void
    {
        $category = Category::create(['name' => 'Máy tính bảng', 'slug' => 'may-tinh-bang']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPad Mini 7',
            'slug' => 'ipad-mini-7',
            'price' => 13990000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        // Escape từ khóa chứa script ở cả ô tìm kiếm Header và trang danh sách
        $xss = '<script>alert("q")</script>';
        $this->get(route('shop.products.index', ['q' => $xss]))
            ->assertStatus(200)
            ->assertDontSee($xss, false)
            ->assertSee('&lt;script&gt;alert(&quot;q&quot;)&lt;/script&gt;', false)
            ->assertSee('id="shopFilterOffcanvas"', false)
            ->assertSee('id="shopMobileNav"', false);

        // Trang chủ có link Header Sản phẩm, form tìm kiếm, link lọc theo danh mục và nút Xem tất cả
        $expectedCategoryFilterUrl = route('shop.products.index', ['category' => 'may-tinh-bang']);
        $this->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('action="' . route('shop.products.index') . '"', false)
            ->assertSee('href="' . route('shop.products.index') . '"', false)
            ->assertSee($expectedCategoryFilterUrl, false)
            ->assertSee('Xem tất cả');

        // Trang chi tiết sản phẩm có Breadcrumb danh mục dẫn tới danh sách đã lọc
        $this->get(route('shop.products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee($expectedCategoryFilterUrl, false);
    }
}
