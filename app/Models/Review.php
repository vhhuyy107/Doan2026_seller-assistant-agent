<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    /**
     * Các trường cơ bản được phép gán hàng loạt (không bao gồm trường AI nội bộ).
     */
    protected $fillable = [
        'reviewer_name',
        'rating',
        'content',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'analyzed_at' => 'datetime',
        ];
    }

    /**
     * Đánh giá thuộc về một sản phẩm.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Chỉ lọc các đánh giá đã được duyệt để hiển thị công khai.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }
}
