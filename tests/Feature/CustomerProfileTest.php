<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerProfileTest extends TestCase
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

    public function test_access_control_for_guest_admin_employee_and_inactive_customer(): void
    {
        // Guest bị chuyển về login
        $this->get(route('account.profile.edit'))->assertRedirect(route('login'));
        $this->put(route('account.profile.update'), ['name' => 'A', 'phone' => '0901234567'])
            ->assertRedirect(route('login'));

        // Admin và Employee nhận 403
        foreach (['admin', 'employee'] as $role) {
            $staff = User::factory()->create(['role' => $role, 'is_active' => true]);

            $this->actingAs($staff)
                ->get(route('account.profile.edit'))
                ->assertStatus(403);

            $this->actingAs($staff)
                ->put(route('account.profile.update'), ['name' => 'Staff', 'phone' => '0901234567'])
                ->assertStatus(403);

            // Không hiển thị menu tài khoản Customer trên trang cửa hàng cho Admin/Employee
            $this->actingAs($staff)
                ->get(route('shop.index'))
                ->assertStatus(200)
                ->assertDontSee(route('account.profile.edit'), false)
                ->assertDontSee(route('account.addresses.index'), false);
        }

        // Customer bị khóa (is_active = false) bị đăng xuất và chuyển về login
        $lockedCustomer = User::factory()->create(['role' => 'customer', 'is_active' => false]);
        $this->actingAs($lockedCustomer)
            ->get(route('account.profile.edit'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_active_customer_can_view_and_update_profile_with_normalization(): void
    {
        $customer = User::factory()->create([
            'name' => 'Khach Hang Cu',
            'email' => 'customer@example.com',
            'phone' => '0901111111',
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Xem được menu tài khoản trên storefront và vào được trang hồ sơ
        $this->actingAs($customer)
            ->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee(route('account.profile.edit'), false)
            ->assertSee(route('account.addresses.index'), false);

        $this->actingAs($customer)
            ->get(route('account.profile.edit'))
            ->assertStatus(200)
            ->assertSee('Thông tin cá nhân')
            ->assertSee('Khach Hang Cu')
            ->assertSee('customer@example.com')
            ->assertSee('0901111111');

        // Cập nhật hợp lệ (có khoảng trắng cần chuẩn hóa)
        $this->actingAs($customer)
            ->put(route('account.profile.update'), [
                'name' => '  Nguyễn   Minh   Anh  ',
                'phone' => '0912 345 678',
            ])
            ->assertRedirect(route('account.profile.edit'))
            ->assertSessionHas('success', 'Cập nhật thông tin cá nhân thành công.');

        $customer->refresh();
        $this->assertSame('Nguyễn Minh Anh', $customer->name);
        $this->assertSame('0912345678', $customer->phone);
    }

    public function test_profile_update_cannot_modify_email_role_is_active_or_password(): void
    {
        $originalPasswordHash = Hash::make('Original@123');
        $customer = User::factory()->create([
            'name' => 'Khach Hang',
            'email' => 'keep@example.com',
            'phone' => '0901234567',
            'password' => $originalPasswordHash,
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->put(route('account.profile.update'), [
                'name' => 'Khach Hang Moi',
                'phone' => '0987654321',
                'email' => 'hacked@example.com',
                'role' => 'admin',
                'is_active' => false,
                'password' => 'Hacked@999',
            ])
            ->assertRedirect(route('account.profile.edit'));

        $customer->refresh();
        $this->assertSame('Khach Hang Moi', $customer->name);
        $this->assertSame('0987654321', $customer->phone);
        $this->assertSame('keep@example.com', $customer->email);
        $this->assertSame('customer', $customer->role);
        $this->assertTrue($customer->is_active);
        $this->assertTrue(Hash::check('Original@123', $customer->password));
    }

    public function test_profile_validation_rejects_invalid_and_array_inputs_and_escapes_html(): void
    {
        $customer = User::factory()->create([
            'name' => '<script>alert("x")</script>Khach',
            'phone' => '0901234567',
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Escape XSS khi hiển thị
        $this->actingAs($customer)
            ->get(route('account.profile.edit'))
            ->assertStatus(200)
            ->assertDontSee('<script>alert("x")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;Khach', false);

        // Thiếu dữ liệu & số điện thoại sai định dạng
        $this->actingAs($customer)
            ->from(route('account.profile.edit'))
            ->put(route('account.profile.update'), [
                'name' => '   ',
                'phone' => '12345',
            ])
            ->assertRedirect(route('account.profile.edit'))
            ->assertSessionHasErrors(['name', 'phone']);

        // Tên vượt quá 255 ký tự
        $this->actingAs($customer)
            ->from(route('account.profile.edit'))
            ->put(route('account.profile.update'), [
                'name' => str_repeat('a', 256),
                'phone' => '0901234567',
            ])
            ->assertRedirect(route('account.profile.edit'))
            ->assertSessionHasErrors(['name']);

        // Dữ liệu dạng array không gây HTTP 500
        $this->actingAs($customer)
            ->from(route('account.profile.edit'))
            ->put(route('account.profile.update'), [
                'name' => ['array-name'],
                'phone' => ['0901234567'],
            ])
            ->assertRedirect(route('account.profile.edit'))
            ->assertSessionHasErrors(['name', 'phone']);
    }
}
