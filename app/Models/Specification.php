<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Specification extends Model
{
    /**
     * Chỉ cho phép gán hàng loạt key và value.
     * product_id được gán qua quan hệ của Product, không nhận từ request.
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Thông số kỹ thuật thuộc về một sản phẩm.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
