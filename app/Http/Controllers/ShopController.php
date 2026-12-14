<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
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
     * Hiển thị danh sách sản phẩm công khai kèm tìm kiếm, lọc, sắp xếp và phân trang.
     */
    public function products(Request $request): View
    {
        $categories = Category::query()
            ->select(['id', 'name', 'slug'])
            ->orderBy('id')
            ->get();
        $categoriesBySlug = $categories->keyBy('slug');

        $filterErrors = [];
        $appliedFilters = [];

        // 1. Kiểm tra từ khóa tìm kiếm (q)
        $q = '';
        $rawQ = $request->query('q');
        if ($rawQ !== null && $rawQ !== '') {
            if (!is_string($rawQ)) {
                $filterErrors[] = 'Từ khóa tìm kiếm không hợp lệ.';
            } else {
                $trimmedQ = trim($rawQ);
                if (mb_strlen($trimmedQ) > 255) {
                    $filterErrors[] = 'Từ khóa tìm kiếm không được vượt quá 255 ký tự.';
                } elseif ($trimmedQ !== '') {
                    $q = $trimmedQ;
                    $appliedFilters['q'] = $q;
                }
            }
        }

        // 2. Kiểm tra danh mục theo slug (category)
        $selectedCategory = null;
        $rawCategory = $request->query('category');
        if ($rawCategory !== null && $rawCategory !== '') {
            if (!is_string($rawCategory)) {
                $filterErrors[] = 'Danh mục lọc không hợp lệ.';
            } else {
                $categorySlug = trim($rawCategory);
                if ($categorySlug !== '') {
                    if ($categoriesBySlug->has($categorySlug)) {
                        $selectedCategory = $categoriesBySlug->get($categorySlug);
                        $appliedFilters['category'] = $categorySlug;
                    } else {
                        $filterErrors[] = 'Danh mục đã chọn không tồn tại.';
                    }
                }
            }
        }

        // 3. Kiểm tra khoảng giá (min_price, max_price)
        $minPrice = null;
        $minPriceInput = '';
        $rawMin = $request->query('min_price');
        if ($rawMin !== null && $rawMin !== '') {
            if (!is_string($rawMin) && !is_numeric($rawMin)) {
                $filterErrors[] = 'Giá tối thiểu phải là số không âm hợp lệ.';
            } else {
                $strMin = trim((string) $rawMin);
                if ($strMin !== '') {
                    if (preg_match('/^\d+(\.\d+)?$/', $strMin)) {
                        $minPrice = (float) $strMin;
                        $minPriceInput = $strMin;
                    } else {
                        $filterErrors[] = 'Giá tối thiểu phải là số không âm hợp lệ.';
                    }
                }
            }
        }

        $maxPrice = null;
        $maxPriceInput = '';
        $rawMax = $request->query('max_price');
        if ($rawMax !== null && $rawMax !== '') {
            if (!is_string($rawMax) && !is_numeric($rawMax)) {
                $filterErrors[] = 'Giá tối đa phải là số không âm hợp lệ.';
            } else {
                $strMax = trim((string) $rawMax);
                if ($strMax !== '') {
                    if (preg_match('/^\d+(\.\d+)?$/', $strMax)) {
                        $maxPrice = (float) $strMax;
                        $maxPriceInput = $strMax;
                    } else {
                        $filterErrors[] = 'Giá tối đa phải là số không âm hợp lệ.';
                    }
                }
            }
        }

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            $filterErrors[] = 'Giá tối thiểu không được lớn hơn giá tối đa.';
            $minPrice = null;
            $maxPrice = null;
        } else {
            if ($minPrice !== null) {
                $appliedFilters['min_price'] = $minPriceInput;
            }
            if ($maxPrice !== null) {
                $appliedFilters['max_price'] = $maxPriceInput;
            }
        }

        // 4. Kiểm tra lọc chỉ sản phẩm còn hàng (in_stock)
        $inStockOnly = false;
        $rawInStock = $request->query('in_stock');
        if ($rawInStock !== null && $rawInStock !== '') {
            if (!is_scalar($rawInStock)) {
                $filterErrors[] = 'Tham số lọc tồn kho không hợp lệ.';
            } else {
                $stockVal = trim((string) $rawInStock);
                if (in_array($stockVal, ['1', 'true', 'on'], true)) {
                    $inStockOnly = true;
                    $appliedFilters['in_stock'] = '1';
                } elseif (!in_array($stockVal, ['0', 'false', ''], true)) {
                    $filterErrors[] = 'Tham số lọc tồn kho không hợp lệ.';
                }
            }
        }

        // 5. Kiểm tra chế độ sắp xếp theo whitelist (sort)
        $allowedSorts = ['newest', 'price_asc', 'price_desc'];
        $sort = 'newest';
        $rawSort = $request->query('sort');
        if ($rawSort !== null && $rawSort !== '') {
            if (!is_string($rawSort) || !in_array($rawSort, $allowedSorts, true)) {
                $filterErrors[] = 'Tùy chọn sắp xếp không hợp lệ, đã áp dụng sắp xếp Mới nhất.';
            } else {
                $sort = $rawSort;
                if ($sort !== 'newest') {
                    $appliedFilters['sort'] = $sort;
                }
            }
        }

        // 6. Xây dựng truy vấn an toàn (chỉ lấy sản phẩm active, không chọn cost_price)
        $query = Product::query()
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
                'specifications' => function ($specQuery) {
                    $specQuery->select(['id', 'product_id', 'key', 'value'])
                        ->orderBy('id');
                },
            ]);

        if ($q !== '') {
            $query->where('name', 'like', '%' . $q . '%');
        }

        if ($selectedCategory !== null) {
            $query->where('category_id', $selectedCategory->id);
        }

        if ($minPrice !== null) {
            $query->where('price', '>=', $minPrice);
        }

        if ($maxPrice !== null) {
            $query->where('price', '<=', $maxPrice);
        }

        if ($inStockOnly) {
            $query->where('stock_quantity', '>', 0);
        }

        if ($sort === 'price_asc') {
            $query->orderBy('price', 'asc')->orderByDesc('id');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('price', 'desc')->orderByDesc('id');
        } else {
            $query->orderByDesc('id');
        }

        $products = $query->paginate(12)->appends($appliedFilters);

        return view('shop.products', compact(
            'categories',
            'products',
            'q',
            'selectedCategory',
            'minPriceInput',
            'maxPriceInput',
            'inStockOnly',
            'sort',
            'filterErrors',
            'appliedFilters'
        ));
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
