<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    /**
     * Tất cả trường đều là dữ liệu snapshot hoặc khóa ngoại do hệ thống tính và gán tường minh.
     */
    protected $fillable = [];

    /**
     * Ẩn giá vốn khi serialize mặc định ra mảng hoặc JSON.
     */
    protected $hidden = [
        'cost_price',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'quantity' => 'integer',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * Dòng chi tiết thuộc về một đơn hàng.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Dòng chi tiết tham chiếu đến sản phẩm gốc.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
