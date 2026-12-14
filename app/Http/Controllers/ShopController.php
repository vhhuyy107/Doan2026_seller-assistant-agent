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
}
