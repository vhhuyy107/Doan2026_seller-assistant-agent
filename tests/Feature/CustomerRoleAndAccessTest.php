<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerRoleAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Khi chạy trên Laragon subfolder (/DOAN2026/public), ép root URL trong test về http://localhost
        // để giả lập request khớp đúng route Laravel mà không sửa .env.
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

    public function test_customer_logs_in_and_redirects_to_shop(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => Hash::make('Demo@1234'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'Demo@1234',
        ]);

        $response->assertRedirect(route('shop.index'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_customer_with_admin_intended_url_still_redirects_to_shop(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer2@example.com',
            'password' => Hash::make('Demo@1234'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Khách chưa đăng nhập bấm vào trang quản trị -> bị lưu intended là /dashboard
        $this->get('/dashboard')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => 'customer2@example.com',
            'password' => 'Demo@1234',
        ]);

        $response->assertRedirect(route('shop.index'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_admin_logs_in_and_redirects_to_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('Demo@1234'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'Demo@1234',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_employee_logs_in_and_redirects_to_products(): void
    {
        $employee = User::factory()->create([
            'email' => 'employee@example.com',
            'password' => Hash::make('Demo@1234'),
            'role' => 'employee',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'employee@example.com',
            'password' => 'Demo@1234',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_customer_cannot_access_admin_or_employee_routes(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $protectedRoutes = [
            '/dashboard',
            '/categories',
            '/products',
            '/reviews',
            '/pricing-suggestions',
            '/admin/test',
            '/staff/test',
        ];

        foreach ($protectedRoutes as $uri) {
            $this->actingAs($customer)
                ->get($uri)
                ->assertStatus(403);
        }
    }

    public function test_inactive_user_cannot_login_and_no_session_remains(): void
    {
        User::factory()->create([
            'email' => 'locked@example.com',
            'password' => Hash::make('Demo@1234'),
            'role' => 'customer',
            'is_active' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'locked@example.com',
            'password' => 'Demo@1234',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_locked_after_login_is_logged_out_on_protected_routes(): void
    {
        $employee = User::factory()->create([
            'email' => 'staff@example.com',
            'password' => Hash::make('Demo@1234'),
            'role' => 'employee',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => 'staff@example.com',
            'password' => 'Demo@1234',
        ])->assertRedirect(route('products.index'));

        $this->assertAuthenticatedAs($employee);

        // Giả lập Admin khóa tài khoản khi người dùng đang giữ phiên đăng nhập
        $employee->is_active = false;
        $employee->save();

        // Xóa cache user trong bộ nhớ guard giữa 2 request trong cùng 1 test (mô phỏng request mới từ trình duyệt)
        auth()->forgetGuards();

        $response = $this->get('/products');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertGuest();

        // Đảm bảo không tạo vòng lặp redirect khi truy cập lại /login
        $this->get('/login')->assertStatus(200);
    }

    public function test_public_shop_view_renders_for_guest_and_customer(): void
    {
        $this->get('/shop')
            ->assertStatus(200)
            ->assertSee('Seller Assistant Agent')
            ->assertSee('Chào mừng đến cửa hàng')
            ->assertSee('Đăng nhập');

        $customer = User::factory()->create([
            'name' => 'Nguyen Van A',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->get('/shop')
            ->assertStatus(200)
            ->assertSee('Nguyen Van A')
            ->assertSee('Đăng xuất')
            ->assertDontSee('Quản trị hệ thống');
    }

    public function test_customer_seeder_creates_demo_user_without_overwriting_existing(): void
    {
        $this->seed(CustomerSeeder::class);

        $customer = User::where('email', 'customer@example.com')->first();

        $this->assertNotNull($customer);
        $this->assertSame('customer', $customer->role);
        $this->assertTrue($customer->is_active);
        $this->assertTrue(Hash::check('Demo@1234', $customer->password));

        // Đổi mật khẩu mô phỏng người dùng đổi mật khẩu -> chạy lại Seeder không được ghi đè
        $customer->password = Hash::make('NewPass@999');
        $customer->save();

        $this->seed(CustomerSeeder::class);
        $customer->refresh();

        $this->assertTrue(Hash::check('NewPass@999', $customer->password));
    }

    public function test_customer_seeder_stops_if_email_already_exists_with_other_role(): void
    {
        $admin = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => Hash::make('AdminPass@123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->seed(CustomerSeeder::class);
        $admin->refresh();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('AdminPass@123', $admin->password));
    }
}
