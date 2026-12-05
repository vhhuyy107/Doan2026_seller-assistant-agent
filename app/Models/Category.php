<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    /**
     * Các trường được phép ghi hàng loạt (mass assignment).
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    /**
     * Một danh mục có nhiều sản phẩm.
     * onDelete RESTRICT trên migration đảm bảo DB không cho xóa
     * nếu còn sản phẩm liên kết – controller sẽ bắt lỗi này.
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
