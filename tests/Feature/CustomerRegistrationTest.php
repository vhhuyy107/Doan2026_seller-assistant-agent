<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerRegistrationTest extends TestCase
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

    public function test_guest_can_view_registration_form(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200)
            ->assertSee('Seller Assistant Agent')
            ->assertSee('Đăng ký')
            ->assertSee('Đã có tài khoản?');
    }

    public function test_valid_registration_creates_customer_and_redirects_to_login(): void
    {
        $response = $this->post('/register', [
            'name' => '  Nguyen   Van   A  ',
            'email' => '  CustomerNew@Example.COM ',
            'phone' => '0901 234 567',
            'password' => 'MatKhau123',
            'password_confirmation' => 'MatKhau123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success', 'Đăng ký tài khoản thành công. Vui lòng đăng nhập.');

        // Không tự động đăng nhập
        $this->assertGuest();

        $user = User::where('email', 'customernew@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('Nguyen Van A', $user->name);
        $this->assertSame('0901234567', $user->phone);
        $this->assertSame('customer', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);
    }

    public function test_registered_password_is_hashed_not_plaintext(): void
    {
        $this->post('/register', [
            'name' => 'Tran Van B',
            'email' => 'tranb@example.com',
            'phone' => '0912345678',
            'password' => 'SecretPass99',
            'password_confirmation' => 'SecretPass99',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'tranb@example.com')->firstOrFail();

        $this->assertNotSame('SecretPass99', $user->password);
        $this->assertTrue(Hash::check('SecretPass99', $user->password));
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Duplicate User',
            'email' => 'existing@example.com',
            'phone' => '0901234567',
            'password' => 'MatKhau123',
            'password_confirmation' => 'MatKhau123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('email');
        $this->assertSame(1, User::where('email', 'existing@example.com')->count());
    }

    public function test_invalid_email_format_is_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'khong-phai-email',
            'phone' => '0901234567',
            'password' => 'MatKhau123',
            'password_confirmation' => 'MatKhau123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());
    }

    public function test_missing_required_fields_are_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => '',
            'email' => '',
            'phone' => '',
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['name', 'email', 'phone', 'password']);
        $this->assertSame(0, User::count());
    }

    public function test_invalid_phone_format_is_rejected(): void
    {
        $invalidPhones = [
            '1234567890', // không bắt đầu bằng 0
            '090123456',  // thiếu số (9 chữ số)
            '09012345678', // dư số (11 chữ số)
            '09012abc67', // chứa chữ cái
        ];

        foreach ($invalidPhones as $phone) {
            $response = $this->from('/register')->post('/register', [
                'name' => 'Test Phone',
                'email' => 'phone@example.com',
                'phone' => $phone,
                'password' => 'MatKhau123',
                'password_confirmation' => 'MatKhau123',
            ]);

            $response->assertRedirect('/register');
            $response->assertSessionHasErrors('phone');
        }

        $this->assertSame(0, User::count());
    }

    public function test_password_shorter_than_8_characters_is_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Short Pass',
            'email' => 'short@example.com',
            'phone' => '0901234567',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Mismatch Pass',
            'email' => 'mismatch@example.com',
            'phone' => '0901234567',
            'password' => 'MatKhau123',
            'password_confirmation' => 'MatKhauKhac',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_forged_role_and_is_active_are_ignored_and_forced_to_active_customer(): void
    {
        $response = $this->post('/register', [
            'name' => 'Hacker Test',
            'email' => 'hacker@example.com',
            'phone' => '0987654321',
            'password' => 'MatKhau123',
            'password_confirmation' => 'MatKhau123',
            'role' => 'admin',
            'is_active' => 0,
        ]);

        $response->assertRedirect(route('login'));

        $user = User::where('email', 'hacker@example.com')->firstOrFail();

        $this->assertSame('customer', $user->role);
        $this->assertTrue($user->is_active);
    }

    public function test_authenticated_user_cannot_access_or_submit_register(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->get('/register')
            ->assertRedirect('/home');

        $this->actingAs($customer)
            ->post('/register', [
                'name' => 'New User',
                'email' => 'blocked@example.com',
                'phone' => '0901234567',
                'password' => 'MatKhau123',
                'password_confirmation' => 'MatKhau123',
            ])
            ->assertRedirect('/home');

        $this->assertNull(User::where('email', 'blocked@example.com')->first());
    }

    public function test_newly_registered_customer_can_login_and_redirect_to_shop(): void
    {
        $this->post('/register', [
            'name' => 'Khach Hang Moi',
            'email' => 'khachmoi@example.com',
            'phone' => '0909888777',
            'password' => 'MatKhau123',
            'password_confirmation' => 'MatKhau123',
        ])->assertRedirect(route('login'));

        $this->assertGuest();

        $loginResponse = $this->post('/login', [
            'email' => 'khachmoi@example.com',
            'password' => 'MatKhau123',
        ]);

        $loginResponse->assertRedirect(route('shop.index'));
        $this->assertAuthenticated();
        $this->assertSame('khachmoi@example.com', auth()->user()->email);
    }

    // ─────────────────────────────────────────────
    // T05.3: Dữ liệu dạng mảng, giới hạn 72 bytes, Rate Limiting
    // ─────────────────────────────────────────────

    /**
     * Dữ liệu đăng ký hợp lệ dùng chung, có thể ghi đè từng trường.
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Khach Hang Test',
            'email' => 'test053@example.com',
            'phone' => '0901234567',
            'password' => 'MatKhau123',
            'password_confirmation' => 'MatKhau123',
        ], $overrides);
    }

    /**
     * Gửi dữ liệu bất thường và kiểm tra: bị từ chối hợp lệ, không HTTP 500,
     * không tạo tài khoản, và trang form hiển thị lại được.
     */
    private function assertArrayFieldIsRejected(string $field, array $overrides): void
    {
        $response = $this->from('/register')->post('/register', $this->validPayload($overrides));

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors($field);
        $this->assertSame(0, User::count());

        // Mở lại form sau khi bị từ chối không được lỗi 500
        $this->get('/register')->assertStatus(200);
    }

    public function test_name_as_array_is_rejected_without_server_error(): void
    {
        $this->assertArrayFieldIsRejected('name', ['name' => ['Nguyen Van A']]);
    }

    public function test_email_as_array_is_rejected_without_server_error(): void
    {
        $this->assertArrayFieldIsRejected('email', ['email' => ['a@example.com']]);
    }

    public function test_phone_as_array_is_rejected_without_server_error(): void
    {
        $this->assertArrayFieldIsRejected('phone', ['phone' => ['0901234567']]);
    }

    public function test_password_as_array_is_rejected(): void
    {
        $this->assertArrayFieldIsRejected('password', [
            'password' => ['MatKhau123'],
            'password_confirmation' => ['MatKhau123'],
        ]);
    }

    public function test_password_confirmation_as_array_is_rejected(): void
    {
        $this->assertArrayFieldIsRejected('password', [
            'password' => 'MatKhau123',
            'password_confirmation' => ['MatKhau123'],
        ]);
    }

    public function test_ascii_password_of_72_bytes_is_accepted(): void
    {
        $password = str_repeat('a', 72);

        $this->post('/register', $this->validPayload([
            'password' => $password,
            'password_confirmation' => $password,
        ]))->assertRedirect(route('login'));

        $user = User::where('email', 'test053@example.com')->firstOrFail();
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_ascii_password_of_73_bytes_is_rejected(): void
    {
        $password = str_repeat('a', 73);

        $response = $this->from('/register')->post('/register', $this->validPayload([
            'password' => $password,
            'password_confirmation' => $password,
        ]));

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_unicode_password_within_72_chars_but_over_72_bytes_is_rejected(): void
    {
        // 'ệ' chiếm 3 bytes trong UTF-8: 30 ký tự = 90 bytes
        $password = str_repeat('ệ', 30);
        $this->assertSame(30, mb_strlen($password));
        $this->assertSame(90, strlen($password));

        $response = $this->from('/register')->post('/register', $this->validPayload([
            'password' => $password,
            'password_confirmation' => $password,
        ]));

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_unicode_password_within_72_bytes_is_accepted(): void
    {
        // 20 ký tự 'ệ' = 60 bytes, nằm trong giới hạn
        $password = str_repeat('ệ', 20);
        $this->assertSame(60, strlen($password));

        $this->post('/register', $this->validPayload([
            'password' => $password,
            'password_confirmation' => $password,
        ]))->assertRedirect(route('login'));

        $user = User::where('email', 'test053@example.com')->firstOrFail();
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_register_post_is_rate_limited_after_10_requests_per_minute(): void
    {
        // 10 request đầu: bị từ chối do validation (dữ liệu rỗng), nhưng không bị chặn tần suất
        for ($i = 1; $i <= 10; $i++) {
            $this->from('/register')
                ->post('/register', [])
                ->assertRedirect('/register');
        }

        // Request thứ 11 trong cùng phút phải bị chặn
        $this->from('/register')
            ->post('/register', $this->validPayload())
            ->assertStatus(429);

        $this->assertSame(0, User::count());

        // GET /register không bị áp dụng giới hạn này
        $this->get('/register')->assertStatus(200);
    }
}
