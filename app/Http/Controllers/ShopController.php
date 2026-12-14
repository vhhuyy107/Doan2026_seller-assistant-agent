<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class ShopController extends Controller
{
    /**
     * Hiển thị trang chủ cửa hàng DIGIZONE công khai.
     */
    public function index(): View
    {
        // Lấy danh sách danh mục thật, sắp xếp ổn định theo ID tăng dần
        $categories = Category::query()
            ->select(['id', 'name', 'slug'])
            ->orderBy('id')
            ->get();

        // Lấy tối đa 8 sản phẩm đang kinh doanh mới nhất (bao gồm cả sản phẩm hết hàng),
        // không chọn cột cost_price để đảm bảo không lộ giá vốn ra giao diện công khai
        $products = Product::query()
            ->select([
                'id',
                'category_id',
                'name',
                'slug',
                'price',
                'image',
                'status',
                'stock_quantity',
            ])
            ->where('status', 'active')
            ->with([
                'category:id,name,slug',
                'specifications' => function ($query) {
                    $query->select(['id', 'product_id', 'key', 'value'])
                        ->orderBy('id');
                },
            ])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('shop.index', compact('categories', 'products'));
    }

    /**
     * Hiển thị trang chi tiết sản phẩm công khai theo slug.
     * Trả HTTP 404 nếu slug không tồn tại hoặc sản phẩm đang inactive.
     */
    public function show(string $slug): View
    {
        // Chỉ chọn các cột công khai (không chọn cost_price) và eager load quan hệ cần thiết
        $product = Product::query()
            ->select([
                'id',
                'category_id',
                'name',
                'slug',
                'description',
                'price',
                'image',
                'status',
                'stock_quantity',
            ])
            ->where('slug', $slug)
            ->where('status', 'active')
            ->with([
                'category:id,name,slug',
                'specifications' => function ($query) {
                    $query->select(['id', 'product_id', 'key', 'value'])
                        ->orderBy('id');
                },
                'reviews' => function ($query) {
                    // Chỉ chọn cột công khai của review đã duyệt, không lấy sentiment/ai_reply/reply_status
                    $query->select(['id', 'product_id', 'reviewer_name', 'rating', 'content', 'created_at'])
                        ->approved()
                        ->orderByDesc('id');
                },
            ])
            ->firstOrFail();

        // Tính thống kê đánh giá từ danh sách review approved thực tế
        $reviewCount = $product->reviews->count();
        $averageRating = $reviewCount > 0
            ? round((float) $product->reviews->avg('rating'), 1)
            : null;

        // Lấy tối đa 4 sản phẩm active liên quan cùng danh mục (loại trừ sản phẩm đang xem)
        $relatedProducts = Product::query()
            ->select([
                'id',
                'category_id',
                'name',
                'slug',
                'price',
                'image',
                'status',
                'stock_quantity',
            ])
            ->where('status', 'active')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->with([
                'category:id,name,slug',
                'specifications' => function ($query) {
                    $query->select(['id', 'product_id', 'key', 'value'])
                        ->orderBy('id');
                },
            ])
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        return view('shop.show', compact('product', 'relatedProducts', 'reviewCount', 'averageRating'));
    }
}
