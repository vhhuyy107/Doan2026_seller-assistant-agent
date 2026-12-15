<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// Khai báo các cột được phép gán dữ liệu hàng loạt (mass assignment).
// Nếu không có 'role' ở đây, lệnh User::create(['role' => 'admin']) sẽ bị bỏ qua.
#[Fillable(['name', 'email', 'password', 'role', 'phone'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            // Cast 'hashed' tự động hash password khi gán vào model.
            // Nhờ đó password không bao giờ được lưu dưới dạng plaintext.
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Kiểm tra người dùng có phải là Admin hay không.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Kiểm tra người dùng có phải là Employee hay không.
     */
    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    /**
     * Kiểm tra người dùng có phải là Customer hay không.
     */
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * Danh sách địa chỉ giao hàng của khách hàng.
     */
    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    /**
     * Giỏ hàng duy nhất của khách hàng.
     */
    public function cart()
    {
        return $this->hasOne(Cart::class);
    }

    /**
     * Danh sách đơn hàng của người dùng.
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
