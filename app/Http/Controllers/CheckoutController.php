<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    private const SESSION_CONFIRMATION_KEY = 'checkout_confirmation';

    /**
     * Hiển thị trang thanh toán và tạo checkout_token gắn với giỏ hàng hiện tại của Customer.
     * Không tạo đơn hàng, không trừ tồn kho, không thay đổi giỏ hàng.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Chỉ đọc giỏ hàng hiện có, không tạo mới giỏ hàng
        $cart = $user->cart()
            ->with([
                'items' => fn ($query) => $query->orderBy('product_id')->orderBy('id'),
                'items.product' => function ($query) {
                    // Không truy vấn cost_price cho trang khách hàng
                    $query->select(['id', 'name', 'slug', 'price', 'image', 'status', 'stock_quantity']);
                },
            ])
            ->first();

        if ($cart === null || $cart->items->isEmpty()) {
            $request->session()->forget(self::SESSION_CONFIRMATION_KEY);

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
                $request->session()->forget(self::SESSION_CONFIRMATION_KEY);

                return redirect()
                    ->route('cart.index')
                    ->with('error', 'Giỏ hàng có sản phẩm ngừng kinh doanh, hết hàng hoặc vượt tồn kho. Vui lòng cập nhật giỏ hàng trước khi đặt hàng.');
            }
        }

        // Tính tiền bằng BCMath (scale 2), không dùng float
        $subtotal = '0.00';
        $totalQuantity = 0;
        $snapshotItems = [];

        $checkoutRows = $cart->items->map(function ($item) use (&$subtotal, &$totalQuantity, &$snapshotItems) {
            $unitPrice = Money::normalize((string) $item->product->price);
            $lineTotal = bcmul($unitPrice, (string) $item->quantity, 2);

            $subtotal = bcadd($subtotal, $lineTotal, 2);
            $totalQuantity += (int) $item->quantity;

            $snapshotItems[] = [
                'product_id' => (int) $item->product_id,
                'quantity' => (int) $item->quantity,
                'unit_price' => $unitPrice,
            ];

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
            $request->session()->forget(self::SESSION_CONFIRMATION_KEY);

            return redirect()
                ->route('cart.index')
                ->with('error', 'Giá trị đơn hàng vượt quá giới hạn hệ thống cho phép. Vui lòng giảm số lượng hoặc tách thành nhiều đơn hàng.');
        }

        // Tạo checkout_token gắn với Customer và snapshot giỏ hàng hiện tại
        $checkoutToken = Str::random(40);
        $request->session()->put(self::SESSION_CONFIRMATION_KEY, [
            'token' => $checkoutToken,
            'user_id' => (int) $user->id,
            'items' => $snapshotItems,
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'total_amount' => $totalAmount,
        ]);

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
            'checkoutToken' => $checkoutToken,
        ]);
    }

    /**
     * Xử lý đặt hàng COD trong một transaction an toàn, trừ tồn kho và xóa giỏ hàng đã mua.
     * Thứ tự khóa bản ghi: User -> Products (tăng dần theo ID) -> CartItems.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:500'],
            'checkout_token' => ['required', 'string', 'size:40'],
        ], [
            'address_id.required' => 'Vui lòng chọn địa chỉ nhận hàng.',
            'address_id.integer' => 'Địa chỉ nhận hàng không hợp lệ.',
            'address_id.min' => 'Địa chỉ nhận hàng không hợp lệ.',
            'note.string' => 'Ghi chú đơn hàng không hợp lệ.',
            'note.max' => 'Ghi chú đơn hàng tối đa 500 ký tự.',
            'checkout_token.required' => 'Phiên xác nhận đặt hàng không hợp lệ. Vui lòng tải lại trang thanh toán.',
            'checkout_token.string' => 'Phiên xác nhận đặt hàng không hợp lệ. Vui lòng tải lại trang thanh toán.',
            'checkout_token.size' => 'Phiên xác nhận đặt hàng không hợp lệ. Vui lòng tải lại trang thanh toán.',
        ]);

        $userId = (int) $request->user()->id;
        $addressId = (int) $validated['address_id'];
        $note = isset($validated['note']) && trim($validated['note']) !== ''
            ? trim($validated['note'])
            : null;
        $tokenHash = hash('sha256', $validated['checkout_token']);

        // Xác thực checkout_token thuộc Customer hiện tại
        $sessionConfirmation = $request->session()->get(self::SESSION_CONFIRMATION_KEY);

        if (
            !is_array($sessionConfirmation)
            || (int) ($sessionConfirmation['user_id'] ?? 0) !== $userId
            || !is_string($sessionConfirmation['token'] ?? null)
            || !hash_equals($sessionConfirmation['token'], $validated['checkout_token'])
        ) {
            return redirect()
                ->route('checkout.index')
                ->withInput($request->only(['address_id', 'note']))
                ->with('error', 'Phiên xác nhận đặt hàng không hợp lệ hoặc đã được sử dụng. Vui lòng kiểm tra lại đơn hàng.');
        }

        $createdOrder = null;
        $existingOrderForOwner = null;
        $failure = null;

        try {
            // Thử lại tối đa 3 lần CHỈ khi trùng hiếm gặp order_code hoặc deadlock
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                try {
                    $createdOrder = null;
                    $existingOrderForOwner = null;
                    $failure = null;

                    DB::transaction(function () use (
                        $userId,
                        $addressId,
                        $note,
                        $tokenHash,
                        $sessionConfirmation,
                        &$createdOrder,
                        &$existingOrderForOwner,
                        &$failure
                    ): void {
                        // 1. Khóa User hiện tại trước mọi thao tác giỏ/đơn/tồn kho
                        $user = User::query()
                            ->whereKey($userId)
                            ->lockForUpdate()
                            ->first();

                        // 2. Xác minh lại trạng thái và vai trò Customer
                        if ($user === null || !$user->is_active || !$user->isCustomer()) {
                            $failure = [
                                'route' => 'login',
                                'message' => 'Tài khoản không còn quyền đặt hàng.',
                            ];

                            return;
                        }

                        // 2b. Kiểm tra token hash đã được sử dụng tạo đơn trước đó chưa (idempotency)
                        $existingOrder = Order::query()
                            ->select(['id', 'user_id'])
                            ->where('checkout_token_hash', $tokenHash)
                            ->first();

                        if ($existingOrder !== null) {
                            if ((int) $existingOrder->user_id === $userId) {
                                $existingOrderForOwner = $existingOrder;
                            } else {
                                $failure = [
                                    'route' => 'checkout.index',
                                    'message' => 'Phiên xác nhận đặt hàng không hợp lệ hoặc đã được sử dụng. Vui lòng kiểm tra lại đơn hàng.',
                                    'forget_token' => true,
                                ];
                            }

                            return;
                        }

                        // 3. Đọc lại địa chỉ thuộc User hiện tại
                        $address = $user->addresses()
                            ->whereKey($addressId)
                            ->first();

                        if ($address === null) {
                            $failure = [
                                'route' => 'checkout.index',
                                'message' => 'Địa chỉ nhận hàng không tồn tại hoặc không thuộc tài khoản của bạn.',
                                'with_input' => false,
                            ];

                            return;
                        }

                        // 4. Đọc giỏ hàng và danh sách dòng hiện tại sau khi đã khóa User
                        $cart = $user->cart()->first();
                        if ($cart === null) {
                            $failure = [
                                'route' => 'cart.index',
                                'message' => 'Giỏ hàng của bạn đang trống. Vui lòng thêm sản phẩm trước khi đặt hàng.',
                            ];

                            return;
                        }

                        $cartItemRefs = $cart->items()
                            ->select(['id', 'cart_id', 'product_id', 'quantity'])
                            ->orderBy('product_id')
                            ->orderBy('id')
                            ->get();

                        if ($cartItemRefs->isEmpty()) {
                            $failure = [
                                'route' => 'cart.index',
                                'message' => 'Giỏ hàng của bạn đang trống. Vui lòng thêm sản phẩm trước khi đặt hàng.',
                            ];

                            return;
                        }

                        // 5. Khóa các Product liên quan theo thứ tự ID tăng dần
                        $productIds = $cartItemRefs->pluck('product_id')->unique()->sort()->values();
                        $productsById = Product::query()
                            ->select(['id', 'name', 'price', 'cost_price', 'stock_quantity', 'status'])
                            ->whereIn('id', $productIds)
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get()
                            ->keyBy('id');

                        // 6. Khóa lại các CartItem theo thứ tự nhất quán
                        $lockedCartItems = $cart->items()
                            ->whereIn('id', $cartItemRefs->pluck('id'))
                            ->orderBy('product_id')
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get();

                        if ($lockedCartItems->isEmpty()) {
                            $failure = [
                                'route' => 'cart.index',
                                'message' => 'Giỏ hàng của bạn đang trống. Vui lòng thêm sản phẩm trước khi đặt hàng.',
                            ];

                            return;
                        }

                        // 7. Kiểm tra toàn bộ điều kiện nghiệp vụ, tính tiền và đối chiếu snapshot checkout
                        $subtotal = '0.00';
                        $preparedItems = [];
                        $currentSnapshotItems = [];

                        foreach ($lockedCartItems as $cartItem) {
                            $product = $productsById->get($cartItem->product_id);

                            if ($product === null || $product->status !== 'active') {
                                $failure = [
                                    'route' => 'cart.index',
                                    'message' => 'Giỏ hàng có sản phẩm không tồn tại hoặc đã ngừng kinh doanh. Vui lòng cập nhật lại giỏ hàng.',
                                ];

                                return;
                            }

                            if ($product->stock_quantity <= 0) {
                                $failure = [
                                    'route' => 'cart.index',
                                    'message' => 'Sản phẩm "' . $product->name . '" hiện đã hết hàng. Vui lòng cập nhật lại giỏ hàng.',
                                ];

                                return;
                            }

                            $quantity = (int) $cartItem->quantity;
                            if ($quantity < 1) {
                                $failure = [
                                    'route' => 'cart.index',
                                    'message' => 'Số lượng sản phẩm trong giỏ hàng không hợp lệ.',
                                ];

                                return;
                            }

                            if ($quantity > $product->stock_quantity) {
                                $failure = [
                                    'route' => 'cart.index',
                                    'message' => 'Sản phẩm "' . $product->name . '" chỉ còn ' . $product->stock_quantity . ' sản phẩm trong kho. Vui lòng điều chỉnh số lượng.',
                                ];

                                return;
                            }

                            if (!$this->isValidDecimalMoney((string) $product->price)) {
                                $failure = [
                                    'route' => 'cart.index',
                                    'message' => 'Giá bán của sản phẩm "' . $product->name . '" không hợp lệ.',
                                ];

                                return;
                            }

                            $costPrice = null;
                            if ($product->cost_price !== null) {
                                if (!$this->isValidDecimalMoney((string) $product->cost_price)) {
                                    $failure = [
                                        'route' => 'checkout.index',
                                        'message' => 'Dữ liệu giá sản phẩm không hợp lệ. Vui lòng kiểm tra lại.',
                                    ];

                                    return;
                                }

                                $costPrice = Money::normalize((string) $product->cost_price);
                            }

                            $unitPrice = Money::normalize((string) $product->price);
                            $lineSubtotal = bcmul($unitPrice, (string) $quantity, 2);

                            if (!Money::fitsDecimal15($lineSubtotal)) {
                                $failure = [
                                    'route' => 'cart.index',
                                    'message' => 'Giá trị đơn hàng vượt quá giới hạn hệ thống cho phép. Vui lòng giảm số lượng hoặc tách thành nhiều đơn hàng.',
                                ];

                                return;
                            }

                            $subtotal = bcadd($subtotal, $lineSubtotal, 2);

                            $currentSnapshotItems[] = [
                                'product_id' => (int) $product->id,
                                'quantity' => $quantity,
                                'unit_price' => $unitPrice,
                            ];

                            $preparedItems[] = [
                                'cart_item_id' => (int) $cartItem->id,
                                'product' => $product,
                                'quantity' => $quantity,
                                'unit_price' => $unitPrice,
                                'cost_price' => $costPrice,
                                'line_subtotal' => $lineSubtotal,
                            ];
                        }

                        $shippingFee = '0.00';
                        $totalAmount = bcadd($subtotal, $shippingFee, 2);

                        if (!Money::fitsDecimal15($subtotal) || !Money::fitsDecimal15($totalAmount)) {
                            $failure = [
                                'route' => 'cart.index',
                                'message' => 'Giá trị đơn hàng vượt quá giới hạn hệ thống cho phép. Vui lòng giảm số lượng hoặc tách thành nhiều đơn hàng.',
                            ];

                            return;
                        }

                        // Đối chiếu nội dung giỏ và giá hiện tại với snapshot đã hiển thị ở GET /checkout
                        if (!$this->matchesCheckoutSnapshot(
                            $sessionConfirmation,
                            $currentSnapshotItems,
                            $subtotal,
                            $totalAmount
                        )) {
                            $sameQuantities = $this->hasSameItemsAndQuantities(
                                $sessionConfirmation['items'] ?? [],
                                $currentSnapshotItems
                            );

                            $failure = [
                                'route' => 'checkout.index',
                                'message' => $sameQuantities
                                    ? 'Giá sản phẩm hoặc tổng tiền đơn hàng vừa thay đổi. Vui lòng kiểm tra lại trang thanh toán trước khi đặt hàng.'
                                    : 'Nội dung giỏ hàng đã thay đổi sau khi mở trang thanh toán. Vui lòng kiểm tra lại đơn hàng.',
                                'forget_token' => true,
                                'with_input' => true,
                            ];

                            return;
                        }

                        // 8. Sinh mã đơn hàng duy nhất và tạo Order với gán tường minh các trường nhạy cảm
                        $orderCode = $this->generateUniqueOrderCode();

                        $order = new Order([
                            'recipient_name' => $address->recipient_name,
                            'recipient_phone' => $address->phone,
                            'shipping_address' => $address->address,
                            'note' => $note,
                        ]);
                        $order->user_id = $user->id;
                        $order->order_code = $orderCode;
                        $order->checkout_token_hash = $tokenHash;
                        $order->subtotal = $subtotal;
                        $order->shipping_fee = $shippingFee;
                        $order->total_amount = $totalAmount;
                        $order->payment_method = 'cod';
                        $order->payment_status = 'unpaid';
                        $order->status = 'pending';
                        $order->completed_at = null;
                        $order->cancelled_at = null;
                        $order->cancelled_by = null;
                        $order->cancel_reason = null;
                        $order->save();

                        // 9. Tạo từng OrderItem (snapshot tên, giá bán, giá vốn) và 10. Trừ tồn kho
                        $purchasedCartItemIds = [];

                        foreach ($preparedItems as $row) {
                            $product = $row['product'];
                            $quantity = $row['quantity'];

                            $orderItem = new OrderItem();
                            $orderItem->order_id = $order->id;
                            $orderItem->product_id = $product->id;
                            $orderItem->product_name = $product->name;
                            $orderItem->price = $row['unit_price'];
                            $orderItem->cost_price = $row['cost_price'];
                            $orderItem->quantity = $quantity;
                            $orderItem->subtotal = $row['line_subtotal'];
                            $orderItem->save();

                            $affected = Product::query()
                                ->whereKey($product->id)
                                ->where('stock_quantity', '>=', $quantity)
                                ->decrement('stock_quantity', $quantity);

                            if ($affected !== 1) {
                                throw new RuntimeException('Không thể cập nhật tồn kho cho sản phẩm ID ' . $product->id);
                            }

                            $purchasedCartItemIds[] = $row['cart_item_id'];
                        }

                        // 11. Xóa đúng các CartItem đã mua, giữ lại bản ghi carts
                        $cart->items()
                            ->whereIn('id', $purchasedCartItemIds)
                            ->delete();

                        $createdOrder = $order;
                    }, 3);

                    break;
                } catch (QueryException $e) {
                    if ($this->isDuplicateCheckoutTokenException($e)) {
                        // Vi phạm unique checkout_token_hash -> transaction đã rollback, tuyệt đối không retry
                        $existingOrder = Order::query()
                            ->select(['id', 'user_id'])
                            ->where('checkout_token_hash', $tokenHash)
                            ->first();

                        if ($existingOrder !== null && (int) $existingOrder->user_id === $userId) {
                            $existingOrderForOwner = $existingOrder;
                            break;
                        }

                        $failure = [
                            'route' => 'checkout.index',
                            'message' => 'Phiên xác nhận đặt hàng không hợp lệ hoặc đã được sử dụng. Vui lòng kiểm tra lại đơn hàng.',
                            'forget_token' => true,
                        ];
                        break;
                    }

                    if ($this->isDuplicateOrderCodeException($e) && $attempt < 3) {
                        continue;
                    }

                    throw $e;
                }
            }
        } catch (\Throwable $e) {
            Log::error('Lỗi hệ thống khi xử lý đặt hàng COD.', [
                'user_id' => $userId,
                'exception' => get_class($e),
            ]);

            return redirect()
                ->route('checkout.index')
                ->withInput($request->only(['address_id', 'note']))
                ->with('error', 'Đã xảy ra lỗi khi xử lý đơn hàng. Vui lòng thử lại sau.');
        }

        if ($existingOrderForOwner !== null) {
            $request->session()->forget(self::SESSION_CONFIRMATION_KEY);

            return redirect()
                ->route('orders.success', $existingOrderForOwner->id)
                ->with('info', 'Đơn hàng cho phiên xác nhận này đã được ghi nhận trước đó.');
        }

        if ($failure !== null) {
            if (!empty($failure['forget_token'])) {
                $request->session()->forget(self::SESSION_CONFIRMATION_KEY);
            }

            $redirect = redirect()
                ->route($failure['route'])
                ->with('error', $failure['message']);

            if (!empty($failure['with_input'])) {
                $redirect->withInput($request->only(['address_id', 'note']));
            }

            return $redirect;
        }

        if ($createdOrder === null) {
            return redirect()
                ->route('checkout.index')
                ->with('error', 'Không thể hoàn tất đặt hàng. Vui lòng thử lại.');
        }

        // Chỉ xóa token sau khi transaction đặt hàng đã commit thành công
        $request->session()->forget(self::SESSION_CONFIRMATION_KEY);

        return redirect()
            ->route('orders.success', $createdOrder->id)
            ->with('success', 'Đặt hàng thành công!');
    }

    /**
     * Hiển thị trang đặt hàng thành công cho đúng Customer sở hữu đơn hàng.
     * Chỉ dùng dữ liệu snapshot đã lưu trong orders và order_items, không đọc cost_price.
     */
    public function success(Request $request, string $order): View
    {
        if (!ctype_digit($order)) {
            abort(404);
        }

        $orderRecord = $request->user()
            ->orders()
            ->with([
                'items' => function ($query) {
                    $query->select(['id', 'order_id', 'product_id', 'product_name', 'price', 'quantity', 'subtotal'])
                        ->orderBy('id');
                },
            ])
            ->whereKey((int) $order)
            ->first();

        if ($orderRecord === null) {
            abort(404);
        }

        $orderStatusLabels = [
            'pending' => 'Chờ xác nhận',
            'confirmed' => 'Đã xác nhận',
            'shipping' => 'Đang giao hàng',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];

        $paymentStatusLabels = [
            'unpaid' => 'Chưa thanh toán',
            'paid' => 'Đã thanh toán',
            'partially_refunded' => 'Hoàn tiền một phần',
            'refunded' => 'Đã hoàn tiền',
        ];

        $paymentMethodLabels = [
            'cod' => 'Thanh toán khi nhận hàng (COD)',
        ];

        $items = $orderRecord->items->map(function ($item) {
            $unitPrice = Money::normalize((string) $item->price);
            $lineSubtotal = Money::normalize((string) $item->subtotal);

            return [
                'product_name' => $item->product_name,
                'quantity' => (int) $item->quantity,
                'unit_price_formatted' => Money::formatVnd($unitPrice),
                'subtotal_formatted' => Money::formatVnd($lineSubtotal),
            ];
        });

        return view('orders.success', [
            'order' => $orderRecord,
            'items' => $items,
            'orderStatusLabel' => $orderStatusLabels[$orderRecord->status] ?? $orderRecord->status,
            'paymentStatusLabel' => $paymentStatusLabels[$orderRecord->payment_status] ?? $orderRecord->payment_status,
            'paymentMethodLabel' => $paymentMethodLabels[$orderRecord->payment_method] ?? $orderRecord->payment_method,
            'subtotalFormatted' => Money::formatVnd(Money::normalize((string) $orderRecord->subtotal)),
            'shippingFeeFormatted' => Money::formatVnd(Money::normalize((string) $orderRecord->shipping_fee)),
            'totalAmountFormatted' => Money::formatVnd(Money::normalize((string) $orderRecord->total_amount)),
        ]);
    }

    /**
     * Kiểm tra chuỗi tiền không âm hợp lệ theo DECIMAL(15,2).
     */
    private function isValidDecimalMoney(string $value): bool
    {
        $trimmed = trim($value);

        return preg_match('/^\d+(\.\d+)?$/', $trimmed) === 1
            && bccomp($trimmed, '0', 2) >= 0;
    }

    /**
     * Đối chiếu toàn bộ snapshot (sản phẩm, số lượng, đơn giá, tạm tính, tổng tiền).
     */
    private function matchesCheckoutSnapshot(
        array $sessionConfirmation,
        array $currentSnapshotItems,
        string $subtotal,
        string $totalAmount
    ): bool {
        return ($sessionConfirmation['items'] ?? null) === $currentSnapshotItems
            && ($sessionConfirmation['subtotal'] ?? null) === $subtotal
            && ($sessionConfirmation['total_amount'] ?? null) === $totalAmount;
    }

    /**
     * Kiểm tra danh sách product_id và quantity có giữ nguyên hay không (để phân biệt lỗi đổi giá với lỗi đổi giỏ).
     */
    private function hasSameItemsAndQuantities(array $expectedItems, array $actualItems): bool
    {
        if (count($expectedItems) !== count($actualItems)) {
            return false;
        }

        foreach ($expectedItems as $index => $expected) {
            $actual = $actualItems[$index] ?? null;
            if (
                !is_array($expected)
                || !is_array($actual)
                || (int) ($expected['product_id'] ?? 0) !== (int) ($actual['product_id'] ?? 0)
                || (int) ($expected['quantity'] ?? 0) !== (int) ($actual['quantity'] ?? 0)
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Sinh mã đơn hàng duy nhất theo định dạng DZ-YYYYMMDD-XXXXXXXX.
     */
    private function generateUniqueOrderCode(): string
    {
        $prefix = 'DZ-' . now()->format('Ymd') . '-';

        for ($i = 0; $i < 5; $i++) {
            $candidate = $prefix . strtoupper(Str::random(8));
            if (!Order::where('order_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix . strtoupper(Str::random(8));
    }

    /**
     * Phát hiện lỗi trùng khóa duy nhất trên cột checkout_token_hash.
     */
    private function isDuplicateCheckoutTokenException(QueryException $e): bool
    {
        return str_contains(strtolower($e->getMessage()), 'checkout_token_hash');
    }

    /**
     * Phát hiện lỗi trùng khóa duy nhất trên cột order_code.
     */
    private function isDuplicateOrderCodeException(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'order_code')
            && !str_contains($message, 'checkout_token_hash');
    }
}
