<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerAddressTest extends TestCase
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
        $this->get(route('account.addresses.index'))->assertRedirect(route('login'));
        $this->post(route('account.addresses.store'), [])->assertRedirect(route('login'));

        foreach (['admin', 'employee'] as $role) {
            $staff = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($staff)
                ->get(route('account.addresses.index'))
                ->assertStatus(403);
        }

        $locked = User::factory()->create(['role' => 'customer', 'is_active' => false]);
        $this->actingAs($locked)
            ->get(route('account.addresses.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_empty_state_and_first_address_becomes_default_automatically(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        // Empty state khi chưa có địa chỉ
        $this->actingAs($customer)
            ->get(route('account.addresses.index'))
            ->assertStatus(200)
            ->assertSee('Chưa có địa chỉ giao hàng nào');

        // Thêm địa chỉ đầu tiên (dù không tick is_default) -> tự động là mặc định
        $this->actingAs($customer)
            ->post(route('account.addresses.store'), [
                'recipient_name' => '  Nguyễn   Minh   Anh ',
                'phone' => '0912 345 678',
                'address' => '  Số 42 Nguyễn Huệ,   Quận 1, TP. HCM  ',
            ])
            ->assertRedirect(route('account.addresses.index'))
            ->assertSessionHas('success');

        $this->assertSame(1, $customer->addresses()->count());
        $first = $customer->addresses()->first();
        $this->assertSame('Nguyễn Minh Anh', $first->recipient_name);
        $this->assertSame('0912345678', $first->phone);
        $this->assertSame('Số 42 Nguyễn Huệ, Quận 1, TP. HCM', $first->address);
        $this->assertTrue($first->is_default);

        // Hiển thị badge Địa chỉ mặc định
        $this->actingAs($customer)
            ->get(route('account.addresses.index'))
            ->assertStatus(200)
            ->assertSee('Nguyễn Minh Anh')
            ->assertSee('Địa chỉ mặc định');
    }

    public function test_default_address_switching_editing_and_deleting_rules(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        // Địa chỉ 1: tự động mặc định
        $this->actingAs($customer)->post(route('account.addresses.store'), [
            'recipient_name' => 'Nguoi Nhan 1',
            'phone' => '0901111111',
            'address' => 'Dia chi 1',
        ]);
        // Địa chỉ 2: không mặc định
        $this->actingAs($customer)->post(route('account.addresses.store'), [
            'recipient_name' => 'Nguoi Nhan 2',
            'phone' => '0902222222',
            'address' => 'Dia chi 2',
        ]);
        // Địa chỉ 3: đặt làm mặc định ngay khi thêm -> bỏ mặc định của địa chỉ 1
        $this->actingAs($customer)->post(route('account.addresses.store'), [
            'recipient_name' => 'Nguoi Nhan 3',
            'phone' => '0903333333',
            'address' => 'Dia chi 3',
            'is_default' => '1',
        ]);

        [$addr1, $addr2, $addr3] = $customer->addresses()->orderBy('id')->get()->all();
        $this->assertFalse($addr1->is_default);
        $this->assertFalse($addr2->is_default);
        $this->assertTrue($addr3->is_default);
        $this->assertSame(1, $customer->addresses()->where('is_default', true)->count());

        // Chuyển mặc định sang địa chỉ 2
        $this->actingAs($customer)
            ->patch(route('account.addresses.default', $addr2->id))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertFalse($addr1->fresh()->is_default);
        $this->assertTrue($addr2->fresh()->is_default);
        $this->assertFalse($addr3->fresh()->is_default);

        // Chỉnh sửa địa chỉ 1 và đặt làm mặc định
        $this->actingAs($customer)
            ->get(route('account.addresses.edit', $addr1->id))
            ->assertStatus(200)
            ->assertSee('Nguoi Nhan 1');

        $this->actingAs($customer)
            ->put(route('account.addresses.update', $addr1->id), [
                'recipient_name' => 'Nguoi Nhan 1 Updated',
                'phone' => '0909999999',
                'address' => 'Dia chi 1 da cap nhat',
                'is_default' => '1',
            ])
            ->assertRedirect(route('account.addresses.index'));

        $this->assertSame('Nguoi Nhan 1 Updated', $addr1->fresh()->recipient_name);
        $this->assertTrue($addr1->fresh()->is_default);
        $this->assertFalse($addr2->fresh()->is_default);

        // Xóa địa chỉ mặc định (addr1) -> tự động chọn địa chỉ còn lại có ID nhỏ nhất (addr2) làm mặc định
        $this->actingAs($customer)
            ->delete(route('account.addresses.destroy', $addr1->id))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertNull(Address::find($addr1->id));
        $this->assertTrue($addr2->fresh()->is_default);
        $this->assertFalse($addr3->fresh()->is_default);

        // Xóa sạch tất cả địa chỉ còn lại -> không lỗi và không còn địa chỉ mặc định
        $this->actingAs($customer)->delete(route('account.addresses.destroy', $addr2->id));
        $this->actingAs($customer)->delete(route('account.addresses.destroy', $addr3->id));
        $this->assertSame(0, $customer->addresses()->count());
    }

    public function test_anti_idor_and_user_id_spoofing_protection(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $attacker = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $ownerAddress = $owner->addresses()->create([
            'recipient_name' => 'Chu So Huu',
            'phone' => '0901234567',
            'address' => 'Dia chi rieng tu cua Owner',
            'is_default' => true,
        ]);

        // Attacker không nhìn thấy địa chỉ của Owner
        $this->actingAs($attacker)
            ->get(route('account.addresses.index'))
            ->assertStatus(200)
            ->assertDontSee('Dia chi rieng tu cua Owner');

        // Attacker truy cập/sửa/đặt mặc định/xóa địa chỉ của Owner -> đều trả 404
        $this->actingAs($attacker)->get(route('account.addresses.edit', $ownerAddress->id))->assertStatus(404);
        $this->actingAs($attacker)->put(route('account.addresses.update', $ownerAddress->id), [
            'recipient_name' => 'Hacked',
            'phone' => '0987654321',
            'address' => 'Hacked Address',
        ])->assertStatus(404);
        $this->actingAs($attacker)->patch(route('account.addresses.default', $ownerAddress->id))->assertStatus(404);
        $this->actingAs($attacker)->delete(route('account.addresses.destroy', $ownerAddress->id))->assertStatus(404);

        // Dữ liệu của Owner hoàn toàn nguyên vẹn
        $this->assertSame('Chu So Huu', $ownerAddress->fresh()->recipient_name);
        $this->assertTrue($ownerAddress->fresh()->is_default);

        // Giả mạo user_id khi thêm địa chỉ -> địa chỉ vẫn thuộc về user đang đăng nhập (attacker), không ảnh hưởng owner
        $this->actingAs($attacker)
            ->post(route('account.addresses.store'), [
                'user_id' => $owner->id,
                'recipient_name' => 'Attacker Addr',
                'phone' => '0911111111',
                'address' => 'Dia chi cua Attacker',
                'is_default' => '1',
            ])
            ->assertRedirect(route('account.addresses.index'));

        $this->assertSame(1, $owner->addresses()->count());
        $this->assertTrue($ownerAddress->fresh()->is_default);
        $this->assertSame(1, $attacker->addresses()->count());
        $this->assertSame('Attacker Addr', $attacker->addresses()->first()->recipient_name);
    }

    public function test_address_validation_array_inputs_and_xss_escaping(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        // Dữ liệu dạng array không gây HTTP 500
        $this->actingAs($customer)
            ->from(route('account.addresses.index'))
            ->post(route('account.addresses.store'), [
                'recipient_name' => ['arr'],
                'phone' => ['0901234567'],
                'address' => ['arr'],
                'is_default' => ['1'],
            ])
            ->assertRedirect(route('account.addresses.index'))
            ->assertSessionHasErrors(['recipient_name', 'phone', 'address']);

        // Địa chỉ vượt quá 500 ký tự và SĐT sai định dạng
        $this->actingAs($customer)
            ->from(route('account.addresses.index'))
            ->post(route('account.addresses.store'), [
                'recipient_name' => 'Nguoi Nhan',
                'phone' => '09012',
                'address' => str_repeat('a', 501),
            ])
            ->assertRedirect(route('account.addresses.index'))
            ->assertSessionHasErrors(['phone', 'address']);

        // Escape XSS khi hiển thị địa chỉ
        $customer->addresses()->create([
            'recipient_name' => '<script>alert("r")</script>Minh',
            'phone' => '0901234567',
            'address' => '<img src=x onerror=alert(1)>Quận 1',
            'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('account.addresses.index'))
            ->assertStatus(200)
            ->assertDontSee('<script>alert("r")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;script&gt;alert(&quot;r&quot;)&lt;/script&gt;Minh', false);
    }
}
