<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ShopLayoutTest extends TestCase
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

    public function test_guest_can_access_shop_and_sees_login_register_and_brand(): void
    {
        $response = $this->get(route('shop.index'));

        $response->assertStatus(200)
            ->assertSee('DIGIZONE')
            ->assertSee('TECH MADE SIMPLE')
            ->assertSee('Trang chủ')
            ->assertSee('Sản phẩm')
            ->assertSee(route('shop.products.index'), false)
            ->assertSee('Tư vấn AI')
            ->assertSee('Đăng nhập')
            ->assertSee('Đăng ký')
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertSee('css/shop.css', false)
            ->assertSee('images/branding/digizone-logo-horizontal.png', false)
            ->assertSee('images/branding/digizone-logo-full.png', false)
            ->assertSee('images/branding/digizone-favicon.png', false)
            ->assertSee('Tài khoản &amp; Đơn hàng', false)
            ->assertSee('2026 DIGIZONE. Bảo lưu mọi quyền.')
            ->assertDontSee('TechShop AI')
            ->assertDontSee('Seller Assistant Agent')
            ->assertDontSee('Đăng xuất')
            ->assertDontSee(route('dashboard'), false);
    }

    public function test_customer_sees_account_name_and_logout_form_without_admin_links(): void
    {
        $customer = User::factory()->create([
            'name' => 'Tran Khach Hang',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $response = $this->actingAs($customer)->get(route('shop.index'));

        $response->assertStatus(200)
            ->assertSee('DIGIZONE')
            ->assertSee('Tran Khach Hang')
            ->assertSee('Đăng xuất')
            ->assertSee(route('logout'), false)
            ->assertDontSee(route('dashboard'), false)
            ->assertDontSee(route('products.index'), false)
            ->assertDontSee('Quản trị hệ thống');
    }

    public function test_admin_sees_dashboard_link_and_logout_on_shop(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin TechShop',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('shop.index'));

        $response->assertStatus(200)
            ->assertSee('Admin TechShop')
            ->assertSee(route('dashboard'), false)
            ->assertSee('Đăng xuất')
            ->assertSee(route('logout'), false);
    }

    public function test_employee_sees_products_management_link_and_not_dashboard_on_shop(): void
    {
        $employee = User::factory()->create([
            'name' => 'Nhan Vien Ban Hang',
            'role' => 'employee',
            'is_active' => true,
        ]);

        $response = $this->actingAs($employee)->get(route('shop.index'));

        $response->assertStatus(200)
            ->assertSee('Nhan Vien Ban Hang')
            ->assertSee(route('products.index'), false)
            ->assertDontSee(route('dashboard'), false)
            ->assertSee('Đăng xuất');
    }

    public function test_digizone_brand_displays_across_auth_and_admin_layouts(): void
    {
        // Trang đăng nhập & đăng ký
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('DIGIZONE')
            ->assertSee('images/branding/digizone-logo-full.png', false)
            ->assertDontSee('TechShop AI')
            ->assertDontSee('Seller Assistant Agent');

        $this->get(route('register'))
            ->assertStatus(200)
            ->assertSee('DIGIZONE')
            ->assertSee('images/branding/digizone-logo-full.png', false)
            ->assertDontSee('TechShop AI')
            ->assertDontSee('Seller Assistant Agent');

        // Layout quản trị (Dashboard & Categories cho Admin)
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('DIGIZONE')
            ->assertSee('images/branding/digizone-favicon.png', false)
            ->assertSee(route('categories.index'), false)
            ->assertDontSee('TechShop AI')
            ->assertDontSee('Seller Assistant Agent');

        $this->actingAs($admin)
            ->get(route('categories.index'))
            ->assertStatus(200)
            ->assertSee('DIGIZONE')
            ->assertDontSee('TechShop AI');
    }

    public function test_mobile_header_uses_icon_buttons_and_offcanvas_holds_auth_actions(): void
    {
        // Guest: icon tài khoản có accessible label, Offcanvas chứa đủ Đăng nhập / Đăng ký
        $guestHtml = $this->get(route('shop.index'))->assertStatus(200)->getContent();
        $this->assertStringContainsString('aria-label="Đăng nhập hoặc đăng ký"', $guestHtml);
        $this->assertStringContainsString('aria-label="Mở menu điều hướng"', $guestHtml);
        $this->assertStringContainsString('aria-label="Đăng nhập để sử dụng giỏ hàng"', $guestHtml);
        $this->assertStringContainsString('id="shopMobileNav"', $guestHtml);
        $this->assertStringContainsString('Đăng ký tài khoản', $guestHtml);

        // Customer có tên rất dài: tên hiển thị đầy đủ trong Offcanvas, header desktop cắt bằng class ts-truncate
        $longName = str_repeat('Nguyen Van Rat Dai ', 6);
        $customer = User::factory()->create([
            'name' => trim($longName),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $html = $this->actingAs($customer)->get(route('shop.index'))->assertStatus(200)->getContent();
        $this->assertStringContainsString('aria-label="Tài khoản của tôi"', $html);
        $this->assertStringContainsString('ts-truncate', $html);
        $this->assertStringContainsString('Đăng xuất', $html);
        $this->assertStringContainsString(route('logout'), $html);
    }

    public function test_offcanvas_header_has_no_navigation_link_and_close_button_is_safe(): void
    {
        $html = $this->get(route('shop.index'))->assertStatus(200)->getContent();

        // Tách phần header của Offcanvas
        $this->assertSame(1, preg_match('/<div class="offcanvas-header.*?<\/div>/s', $html, $m));
        $header = $m[0];

        // Header Offcanvas không chứa thẻ <a> (tránh click xuyên khi panel đang trượt)
        $this->assertStringNotContainsString('<a ', $header);
        $this->assertStringContainsString('id="shopMobileNavLabel"', $header);

        // Nút đóng đúng cơ chế Bootstrap
        $this->assertMatchesRegularExpression('/<button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng menu">/u', $header);

        // Liên kết Trang chủ trong menu Offcanvas vẫn còn
        $this->assertStringContainsString('dz-offcanvas-link', $html);
    }

    public function test_shop_layout_renders_flash_messages(): void
    {
        $this->withSession(['success' => 'Thông báo thành công test'])
            ->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('Thông báo thành công test');

        $this->withSession(['error' => 'Thông báo lỗi test'])
            ->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('Thông báo lỗi test');
    }
}
