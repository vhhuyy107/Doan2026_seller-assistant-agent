<?php

namespace App\Http\Controllers;

use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /**
     * Hiển thị trang thanh toán (chỉ đọc dữ liệu).
     * Không tạo đơn hàng, không trừ tồn kho, không thay đổi giỏ hàng.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Chỉ đọc giỏ hàng hiện có, không tạo mới giỏ hàng
        $cart = $user->cart()
            ->with([
                'items' => fn ($query) => $query->orderBy('id'),
                'items.product' => function ($query) {
                    // Không truy vấn cost_price
                    $query->select(['id', 'name', 'slug', 'price', 'image', 'status', 'stock_quantity']);
                },
            ])
            ->first();

        if ($cart === null || $cart->items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Giỏ hàng của bạn đang trống. Vui lòng thêm sản phẩm trước khi thanh toán.');
        }

        // Kiểm tra toàn bộ sản phẩm trong giỏ, không tự sửa giỏ hàng
        foreach ($cart->items as $item) {
            $product = $item->product;

            $isValid = $product !== null
                && $product->status === 'active'
                && $product->stock_quantity > 0
                && $item->quantity >= 1
                && $item->quantity <= $product->stock_quantity;

            if (!$isValid) {
                return redirect()
                    ->route('cart.index')
                    ->with('error', 'Giỏ hàng có sản phẩm ngừng kinh doanh, hết hàng hoặc vượt tồn kho. Vui lòng cập nhật giỏ hàng trước khi đặt hàng.');
            }
        }

        // Tính tiền bằng BCMath (scale 2), không dùng float
        $subtotal = '0.00';
        $totalQuantity = 0;

        $checkoutRows = $cart->items->map(function ($item) use (&$subtotal, &$totalQuantity) {
            $unitPrice = Money::normalize((string) $item->product->price);
            $lineTotal = bcmul($unitPrice, (string) $item->quantity, 2);

            $subtotal = bcadd($subtotal, $lineTotal, 2);
            $totalQuantity += (int) $item->quantity;

            return [
                'item' => $item,
                'product' => $item->product,
                'unit_price' => $unitPrice,
                'unit_price_formatted' => Money::formatVnd($unitPrice),
                'line_total' => $lineTotal,
                'line_total_formatted' => Money::formatVnd($lineTotal),
            ];
        });

        // Phí vận chuyển hiện tại là 0 theo quy tắc nghiệp vụ
        $shippingFee = '0.00';
        $totalAmount = bcadd($subtotal, $shippingFee, 2);

        // Chặn nếu bất kỳ giá trị tiền nào vượt khả năng lưu trữ DECIMAL(15,2)
        $overflow = !Money::fitsDecimal15($subtotal) || !Money::fitsDecimal15($totalAmount);
        foreach ($checkoutRows as $row) {
            if (!Money::fitsDecimal15($row['line_total'])) {
                $overflow = true;
            }
        }

        if ($overflow) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Giá trị đơn hàng vượt quá giới hạn hệ thống cho phép. Vui lòng giảm số lượng hoặc tách thành nhiều đơn hàng.');
        }

        // Chỉ lấy địa chỉ của Customer hiện tại; ưu tiên mặc định, sau đó ID nhỏ nhất
        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
        $selectedAddressId = $addresses->first()?->id;

        return view('checkout.index', [
            'checkoutRows' => $checkoutRows,
            'totalQuantity' => $totalQuantity,
            'subtotalFormatted' => Money::formatVnd($subtotal),
            'shippingFeeFormatted' => Money::formatVnd($shippingFee),
            'totalAmountFormatted' => Money::formatVnd($totalAmount),
            'addresses' => $addresses,
            'selectedAddressId' => $selectedAddressId,
        ]);
    }
}
