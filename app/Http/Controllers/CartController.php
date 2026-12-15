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
     * Hiển thị trang giỏ hàng của khách hàng đang đăng nhập kèm tính tiền chính xác phía server.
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

        $rawItems = $cart ? $cart->items : collect();

        $cartSubtotal = '0.00';
        $totalQuantity = 0;
        $hasInvalidItems = false;

        $cartRows = $rawItems->map(function ($item) use (&$cartSubtotal, &$totalQuantity, &$hasInvalidItems) {
            $product = $item->product;
            $isActive = $product !== null && $product->status === 'active';
            $isOutOfStock = $product === null || $product->stock_quantity <= 0;
            $isInsufficientStock = $product !== null
                && $product->stock_quantity > 0
                && $item->quantity > $product->stock_quantity;

            if (!$isActive || $isOutOfStock || $isInsufficientStock) {
                $hasInvalidItems = true;
            }

            // Tính tiền chính xác DECIMAL(15,2) bằng bcmath, không dùng phép tính float/JS
            $unitPrice = $product !== null ? $this->normalizeDecimal((string) $product->price) : '0.00';
            $lineTotal = bcmul($unitPrice, (string) $item->quantity, 2);

            $cartSubtotal = bcadd($cartSubtotal, $lineTotal, 2);
            $totalQuantity += (int) $item->quantity;

            return [
                'item' => $item,
                'product' => $product,
                'is_active' => $isActive,
                'is_out_of_stock' => $isOutOfStock,
                'is_insufficient_stock' => $isInsufficientStock,
                'unit_price' => $unitPrice,
                'unit_price_formatted' => $this->formatVnd($unitPrice),
                'line_total' => $lineTotal,
                'line_total_formatted' => $this->formatVnd($lineTotal),
            ];
        });

        $cartSubtotalFormatted = $this->formatVnd($cartSubtotal);

        return view('cart.index', compact(
            'cartRows',
            'totalQuantity',
            'cartSubtotal',
            'cartSubtotalFormatted',
            'hasInvalidItems'
        ));
    }

    /**
     * Thêm sản phẩm vào giỏ hàng của khách hàng đang đăng nhập.
     * Thứ tự khóa nhất quán: User -> Product -> CartItem.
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
            // Thứ tự khóa nhất quán: 1) User -> 2) Product -> 3) CartItem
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

    /**
     * Cập nhật số lượng của một mục trong giỏ hàng thuộc khách hàng đang đăng nhập.
     * - Quantity = 0 bị từ chối (không coi là thao tác xóa).
     * - Thứ tự khóa nhất quán: User -> Product -> CartItem.
     */
    public function update(Request $request, string $item): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ], [
            'quantity.required' => 'Vui lòng nhập số lượng sản phẩm.',
            'quantity.integer' => 'Số lượng sản phẩm phải là số nguyên dương.',
            'quantity.min' => 'Số lượng sản phẩm phải từ 1 trở lên. Nếu muốn bỏ sản phẩm, vui lòng nhấn nút Xóa.',
            'quantity.max' => 'Số lượng sản phẩm vượt quá giới hạn cho phép.',
        ]);

        $errorMessage = null;
        $newQuantity = (int) $validated['quantity'];

        DB::transaction(function () use ($request, $item, $newQuantity, &$errorMessage): void {
            // 1) Khóa bản ghi user trước
            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $cart = $user->cart()->first();
            if ($cart === null) {
                abort(404);
            }

            // Kiểm tra quyền sở hữu cart_item (ID của khách hàng khác -> 404)
            $itemMeta = $cart->items()
                ->select(['id', 'cart_id', 'product_id'])
                ->whereKey($item)
                ->first();

            if ($itemMeta === null) {
                abort(404);
            }

            // 2) Khóa bản ghi product
            $product = Product::query()
                ->select(['id', 'name', 'status', 'stock_quantity'])
                ->whereKey($itemMeta->product_id)
                ->lockForUpdate()
                ->first();

            // 3) Khóa bản ghi cart_item
            $cartItem = $cart->items()
                ->whereKey($itemMeta->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($product === null || $product->status !== 'active') {
                $errorMessage = 'Sản phẩm đã ngừng kinh doanh, không thể cập nhật số lượng.';

                return;
            }

            if ($product->stock_quantity <= 0) {
                $errorMessage = 'Sản phẩm hiện đã hết hàng, không thể cập nhật số lượng.';

                return;
            }

            if ($newQuantity > $product->stock_quantity) {
                $errorMessage = 'Số lượng vượt quá tồn kho hiện có (chỉ còn ' . $product->stock_quantity . ' sản phẩm).';

                return;
            }

            // Chỉ cập nhật duy nhất trường quantity đã validate
            $cartItem->quantity = $newQuantity;
            $cartItem->save();
        });

        if ($errorMessage !== null) {
            return redirect()
                ->route('cart.index')
                ->with('error', $errorMessage);
        }

        return redirect()
            ->route('cart.index')
            ->with('success', 'Cập nhật số lượng sản phẩm thành công.');
    }

    /**
     * Xóa một mục khỏi giỏ hàng thuộc khách hàng đang đăng nhập.
     * Cho phép xóa cả sản phẩm inactive/hết hàng; giữ nguyên bản ghi carts khi giỏ rỗng.
     */
    public function destroy(Request $request, string $item): RedirectResponse
    {
        DB::transaction(function () use ($request, $item): void {
            // Khóa bản ghi user trước mọi thao tác thay đổi giỏ
            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $cart = $user->cart()->first();
            if ($cart === null) {
                abort(404);
            }

            $cartItem = $cart->items()
                ->whereKey($item)
                ->lockForUpdate()
                ->first();

            if ($cartItem === null) {
                abort(404);
            }

            $cartItem->delete();
        });

        return redirect()
            ->route('cart.index')
            ->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    /**
     * Chuẩn hóa chuỗi số thập phân về 2 chữ số sau dấu chấm cho bcmath.
     */
    private function normalizeDecimal(string $value): string
    {
        $trimmed = trim($value);
        if (!preg_match('/^-?\d+(\.\d+)?$/', $trimmed)) {
            return '0.00';
        }

        return bcadd($trimmed, '0', 2);
    }

    /**
     * Định dạng chuỗi DECIMAL(15,2) sang hiển thị tiền VNĐ không dùng phép ép kiểu float.
     */
    private function formatVnd(string $decimalAmount): string
    {
        $parts = explode('.', $decimalAmount);
        $intPart = $parts[0] === '' ? '0' : $parts[0];
        $decPart = isset($parts[1]) ? rtrim($parts[1], '0') : '';

        $formattedInt = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $intPart);

        return $decPart !== ''
            ? $formattedInt . ',' . $decPart . ' ₫'
            : $formattedInt . ' ₫';
    }
}
