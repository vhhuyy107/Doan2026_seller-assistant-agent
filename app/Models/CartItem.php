<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    /**
     * Chỉ cho phép gán product_id và quantity; không đưa cart_id vào fillable để chống giả mạo.
     */
    protected $fillable = [
        'product_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    /**
     * Mục giỏ hàng thuộc về một giỏ hàng.
     */
    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * Mục giỏ hàng liên kết đến một sản phẩm.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
