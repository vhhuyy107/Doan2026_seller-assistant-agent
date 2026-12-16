<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    /**
     * Chỉ cho phép gán hàng loạt thông tin giao nhận từ người mua.
     * Các trường tài chính, trạng thái, mã đơn và khóa ngoại phải gán tường minh tại server.
     */
    protected $fillable = [
        'recipient_name',
        'recipient_phone',
        'shipping_address',
        'note',
    ];

    /**
     * Ẩn mã băm xác nhận đơn hàng khỏi dữ liệu serialize mặc định.
     */
    protected $hidden = [
        'checkout_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Khách hàng sở hữu đơn hàng.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Danh sách sản phẩm trong đơn hàng.
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Tài khoản đã thực hiện hủy đơn hàng (có thể null).
     */
    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
