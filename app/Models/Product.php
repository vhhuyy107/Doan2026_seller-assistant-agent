<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'cost_price',
        'stock_quantity',
        'image',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'stock_quantity' => 'integer',
        ];
    }

    /**
     * Kiểm tra sản phẩm còn hàng trong kho hay không.
     */
    public function isInStock(): bool
    {
        return $this->stock_quantity > 0;
    }

    /**
     * Lấy URL đầy đủ của hình ảnh sản phẩm.
     * Trả về null nếu không có ảnh hoặc file không tồn tại trên disk.
     */
    public function getImageUrlAttribute(): ?string
    {
        if ($this->image && Storage::disk('public')->exists($this->image)) {
            return Storage::disk('public')->url($this->image);
        }

        return null;
    }

    /**
     * Sản phẩm thuộc về một danh mục.
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Sản phẩm có nhiều thông số kỹ thuật (CASCADE xóa cùng).
     */
    public function specifications()
    {
        return $this->hasMany(Specification::class);
    }

    /**
     * Sản phẩm có nhiều đánh giá (CASCADE xóa cùng).
     */
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Sản phẩm có nhiều lịch sử mô tả AI (CASCADE xóa cùng).
     */
    public function descriptionHistories()
    {
        return $this->hasMany(DescriptionHistory::class);
    }

    /**
     * Sản phẩm có nhiều đề xuất giá AI (CASCADE xóa cùng).
     */
    public function pricingSuggestions()
    {
        return $this->hasMany(PricingSuggestion::class);
    }

    /**
     * Sản phẩm có thể xuất hiện trong nhiều mục giỏ hàng.
     */
    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Sản phẩm có thể xuất hiện trong nhiều dòng chi tiết đơn hàng (RESTRICT xóa).
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
