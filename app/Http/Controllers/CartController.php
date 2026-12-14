<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Hiển thị trang giỏ hàng cơ bản của khách hàng đang đăng nhập.
     * Không tự động xóa hoặc thay đổi số lượng sản phẩm khi mở trang.
     */
    public function index(Request $request): View
    {
        $cart = $request->user()
            ->cart()
            ->with([
                'items' => function ($query) {
                    $query->orderBy('id');
                },
                'items.product' => function ($query) {
                    // Chỉ chọn các cột công khai, không truy vấn cost_price
                    $query->select([
                        'id',
                        'category_id',
                        'name',
                        'slug',
                        'price',
                        'image',
                        'status',
                        'stock_quantity',
                    ]);
                },
            ])
            ->first();

        $items = $cart ? $cart->items : collect();

        return view('cart.index', compact('items'));
    }

    /**
     * Thêm sản phẩm vào giỏ hàng của khách hàng đang đăng nhập.
     * - Không tạo giỏ hàng rỗng nếu thất bại.
     * - Không trừ tồn kho khi thêm vào giỏ.
     * - Không tự động giảm số lượng để vừa tồn kho.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ], [
            'product_id.required' => 'Thiếu thông tin sản phẩm cần thêm vào giỏ hàng.',
            'product_id.integer' => 'Mã sản phẩm không hợp lệ.',
            'product_id.min' => 'Mã sản phẩm không hợp lệ.',
            'quantity.required' => 'Vui lòng nhập số lượng sản phẩm.',
            'quantity.integer' => 'Số lượng sản phẩm phải là số nguyên dương.',
            'quantity.min' => 'Số lượng sản phẩm phải từ 1 trở lên.',
            'quantity.max' => 'Số lượng sản phẩm vượt quá giới hạn cho phép.',
        ]);

        $errorMessage = null;
        $addedProductName = null;

        DB::transaction(function () use ($request, $validated, &$errorMessage, &$addedProductName): void {
            // Thứ tự khóa nhất quán: 1) khóa bản ghi user -> 2) khóa bản ghi product
            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $product = Product::query()
                ->select(['id', 'name', 'status', 'stock_quantity'])
                ->whereKey((int) $validated['product_id'])
                ->lockForUpdate()
                ->first();

            if ($product === null || $product->status !== 'active') {
                $errorMessage = 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.';

                return;
            }

            if ($product->stock_quantity <= 0) {
                $errorMessage = 'Sản phẩm hiện đã hết hàng, không thể thêm vào giỏ.';

                return;
            }

            $quantityToAdd = (int) $validated['quantity'];
            $cart = $user->cart()->first();
            $existingItem = $cart
                ? $cart->items()->where('product_id', $product->id)->lockForUpdate()->first()
                : null;

            $currentQuantity = $existingItem ? (int) $existingItem->quantity : 0;
            $newQuantity = $currentQuantity + $quantityToAdd;

            if ($newQuantity > $product->stock_quantity) {
                $errorMessage = 'Tổng số lượng vượt quá tồn kho hiện có (tồn kho: '
                    . $product->stock_quantity
                    . ', đã có trong giỏ: '
                    . $currentQuantity . ').';

                return;
            }

            // Chỉ tạo giỏ hàng khi thêm sản phẩm hợp lệ lần đầu
            if ($cart === null) {
                $cart = $user->cart()->create();
            }

            if ($existingItem !== null) {
                $existingItem->quantity = $newQuantity;
                $existingItem->save();
            } else {
                $cart->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $newQuantity,
                ]);
            }

            $addedProductName = $product->name;
        });

        if ($errorMessage !== null) {
            return redirect()
                ->back()
                ->with('error', $errorMessage);
        }

        return redirect()
            ->back()
            ->with('success', 'Đã thêm "' . $addedProductName . '" vào giỏ hàng.');
    }
}
