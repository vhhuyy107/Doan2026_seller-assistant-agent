<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    /**
     * Không cho phép mass assignment user_id từ request; luôn tạo qua quan hệ $user->cart().
     */
    protected $fillable = [];

    /**
     * Giỏ hàng thuộc về một khách hàng.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Danh sách sản phẩm trong giỏ hàng.
     */
    public function items()
    {
        return $this->hasMany(CartItem::class);
    }
}
