<?php

namespace App\Http\Controllers;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    /**
     * Danh sách trạng thái đơn hàng hợp lệ (whitelist).
     *
     * @var array<string, array{label: string, badge_class: string, icon: string}>
     */
    private const ORDER_STATUS_META = [
        'pending' => [
            'label' => 'Chờ xác nhận',
            'badge_class' => 'dz-order-badge is-pending',
            'icon' => 'bi-clock',
        ],
        'confirmed' => [
            'label' => 'Đã xác nhận',
            'badge_class' => 'dz-order-badge is-confirmed',
            'icon' => 'bi-check2-circle',
        ],
        'shipping' => [
            'label' => 'Đang giao hàng',
            'badge_class' => 'dz-order-badge is-shipping',
            'icon' => 'bi-truck',
        ],
        'completed' => [
            'label' => 'Hoàn thành',
            'badge_class' => 'dz-order-badge is-completed',
            'icon' => 'bi-check-circle-fill',
        ],
        'cancelled' => [
            'label' => 'Đã hủy',
            'badge_class' => 'dz-order-badge is-cancelled',
            'icon' => 'bi-x-circle',
        ],
    ];

    /**
     * Nhãn trạng thái thanh toán tiếng Việt.
     *
     * @var array<string, array{label: string, badge_class: string}>
     */
    private const PAYMENT_STATUS_META = [
        'unpaid' => [
            'label' => 'Chưa thanh toán',
            'badge_class' => 'dz-pay-badge is-unpaid',
        ],
        'paid' => [
            'label' => 'Đã thanh toán',
            'badge_class' => 'dz-pay-badge is-paid',
        ],
        'partially_refunded' => [
            'label' => 'Hoàn tiền một phần',
            'badge_class' => 'dz-pay-badge is-refund',
        ],
        'refunded' => [
            'label' => 'Đã hoàn tiền',
            'badge_class' => 'dz-pay-badge is-refund',
        ],
    ];

    /**
     * Hiển thị lịch sử đơn hàng của Customer đang đăng nhập (10 đơn/trang).
     * Hỗ trợ lọc theo status (whitelist) và tìm theo mã đơn hàng q.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $filterWarnings = [];
        $appliedFilters = [];

        // 1. Kiểm tra tham số trạng thái (status)
        $status = '';
        $rawStatus = $request->query('status');
        if ($rawStatus !== null && $rawStatus !== '') {
            if (!is_string($rawStatus) || !array_key_exists(trim($rawStatus), self::ORDER_STATUS_META)) {
                $filterWarnings[] = 'Trạng thái lọc không hợp lệ, đang hiển thị tất cả trạng thái.';
            } else {
                $status = trim($rawStatus);
                $appliedFilters['status'] = $status;
            }
        }

        // 2. Kiểm tra từ khóa tìm kiếm mã đơn hàng (q)
        $q = '';
        $rawQ = $request->query('q');
        if ($rawQ !== null && $rawQ !== '') {
            if (!is_string($rawQ)) {
                $filterWarnings[] = 'Từ khóa tìm kiếm mã đơn hàng không hợp lệ.';
            } else {
                $trimmedQ = trim($rawQ);
                if ($trimmedQ !== '') {
                    if (mb_strlen($trimmedQ) > 50) {
                        $filterWarnings[] = 'Từ khóa tìm kiếm mã đơn hàng tối đa 50 ký tự.';
                        $trimmedQ = mb_substr($trimmedQ, 0, 50);
                    }
                    $q = $trimmedQ;
                    $appliedFilters['q'] = $q;
                }
            }
        }

        // 3. Kiểm tra tham số trang (page) để tránh lỗi khi truyền mảng hoặc giá trị âm/chữ
        $page = 1;
        $rawPage = $request->query('page');
        if ($rawPage !== null && $rawPage !== '') {
            if (!is_scalar($rawPage) || !ctype_digit((string) $rawPage) || (int) $rawPage < 1) {
                $filterWarnings[] = 'Số trang không hợp lệ, đã hiển thị trang đầu tiên.';
            } else {
                $page = (int) $rawPage;
            }
        }

        $hasAnyOrder = $user->orders()->exists();

        // Chỉ truy vấn đơn của Customer hiện tại; không chọn cost_price, checkout_token_hash hay cancelled_by
        $query = $user->orders()
            ->select([
                'id',
                'user_id',
                'order_code',
                'subtotal',
                'shipping_fee',
                'total_amount',
                'payment_method',
                'payment_status',
                'status',
                'created_at',
            ])
            ->with([
                'items' => function ($itemQuery) {
                    $itemQuery->select([
                        'id',
                        'order_id',
                        'product_id',
                        'product_name',
                        'price',
                        'quantity',
                        'subtotal',
                    ])->orderBy('id');
                },
                'items.product:id,image,status,slug',
            ]);

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $escapedQ = addcslashes($q, '\\%_');
            $query->where('order_code', 'like', '%' . $escapedQ . '%');
        }

        $orders = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'page', $page)
            ->appends($appliedFilters);

        // Chuyển dữ liệu hiển thị gọn cho view bằng snapshot + Money helper
        $orders->getCollection()->transform(function ($order) {
            $firstItem = $order->items->first();
            $itemCount = $order->items->count();
            $totalProductQty = (int) $order->items->sum('quantity');

            $order->setAttribute('status_meta', $this->orderStatusMeta($order->status));
            $order->setAttribute('payment_status_meta', $this->paymentStatusMeta($order->payment_status));
            $order->setAttribute('payment_method_label', $this->paymentMethodLabel($order->payment_method));
            $order->setAttribute('total_amount_formatted', Money::formatVnd(Money::normalize((string) $order->total_amount)));
            $order->setAttribute('total_product_quantity', $totalProductQty);
            $order->setAttribute('first_item_name', $firstItem?->product_name ?? 'Đơn hàng DIGIZONE');
            $order->setAttribute('other_items_count', max(0, $itemCount - 1));
            $order->setAttribute('first_product_image_url', $firstItem?->product?->image_url);

            return $order;
        });

        return view('account.orders.index', [
            'orders' => $orders,
            'hasAnyOrder' => $hasAnyOrder,
            'status' => $status,
            'q' => $q,
            'appliedFilters' => $appliedFilters,
            'filterWarnings' => $filterWarnings,
            'statusOptions' => self::ORDER_STATUS_META,
        ]);
    }

    /**
     * Hiển thị chi tiết một đơn hàng thuộc về Customer hiện tại.
     * Trả HTTP 404 nếu đơn không tồn tại, ID không hợp lệ hoặc thuộc khách hàng khác.
     */
    public function show(Request $request, string $order): View
    {
        if (!ctype_digit($order)) {
            abort(404);
        }

        $orderRecord = $request->user()
            ->orders()
            ->select([
                'id',
                'user_id',
                'order_code',
                'recipient_name',
                'recipient_phone',
                'shipping_address',
                'subtotal',
                'shipping_fee',
                'total_amount',
                'payment_method',
                'payment_status',
                'status',
                'note',
                'cancel_reason',
                'completed_at',
                'cancelled_at',
                'created_at',
            ])
            ->with([
                'items' => function ($itemQuery) {
                    $itemQuery->select([
                        'id',
                        'order_id',
                        'product_id',
                        'product_name',
                        'price',
                        'quantity',
                        'subtotal',
                    ])->orderBy('id');
                },
                'items.product:id,slug,image,status',
            ])
            ->whereKey((int) $order)
            ->first();

        if ($orderRecord === null) {
            abort(404);
        }

        $orderItems = $orderRecord->items->map(function ($item) {
            $product = $item->product;
            $isActiveProduct = $product !== null && $product->status === 'active';

            return [
                'product_name' => $item->product_name,
                'quantity' => (int) $item->quantity,
                'unit_price_formatted' => Money::formatVnd(Money::normalize((string) $item->price)),
                'subtotal_formatted' => Money::formatVnd(Money::normalize((string) $item->subtotal)),
                'image_url' => $product?->image_url,
                'product_url' => $isActiveProduct ? route('shop.products.show', $product->slug) : null,
                'is_product_inactive' => $product === null || !$isActiveProduct,
            ];
        });

        // Tiến trình hiển thị đúng trạng thái thực tế và chỉ hiện các mốc thời gian có thật trong DB
        $progressSteps = $this->buildProgressSteps($orderRecord->status);

        return view('account.orders.show', [
            'order' => $orderRecord,
            'orderItems' => $orderItems,
            'totalQuantity' => (int) $orderRecord->items->sum('quantity'),
            'statusMeta' => $this->orderStatusMeta($orderRecord->status),
            'paymentStatusMeta' => $this->paymentStatusMeta($orderRecord->payment_status),
            'paymentMethodLabel' => $this->paymentMethodLabel($orderRecord->payment_method),
            'subtotalFormatted' => Money::formatVnd(Money::normalize((string) $orderRecord->subtotal)),
            'shippingFeeFormatted' => Money::formatVnd(Money::normalize((string) $orderRecord->shipping_fee)),
            'totalAmountFormatted' => Money::formatVnd(Money::normalize((string) $orderRecord->total_amount)),
            'progressSteps' => $progressSteps,
        ]);
    }

    /**
     * Lấy nhãn và lớp CSS hiển thị trạng thái đơn hàng.
     *
     * @return array{label: string, badge_class: string, icon: string}
     */
    private function orderStatusMeta(string $status): array
    {
        return self::ORDER_STATUS_META[$status] ?? [
            'label' => $status,
            'badge_class' => 'dz-order-badge',
            'icon' => 'bi-info-circle',
        ];
    }

    /**
     * Lấy nhãn và lớp CSS hiển thị trạng thái thanh toán.
     *
     * @return array{label: string, badge_class: string}
     */
    private function paymentStatusMeta(string $paymentStatus): array
    {
        return self::PAYMENT_STATUS_META[$paymentStatus] ?? [
            'label' => $paymentStatus,
            'badge_class' => 'dz-pay-badge',
        ];
    }

    /**
     * Nhãn phương thức thanh toán tiếng Việt.
     */
    private function paymentMethodLabel(string $paymentMethod): string
    {
        return match ($paymentMethod) {
            'cod' => 'Thanh toán khi nhận hàng (COD)',
            default => $paymentMethod,
        };
    }

    /**
     * Tạo các bước tiến trình đơn hàng khi đơn không ở trạng thái hủy.
     *
     * @return array<int, array{key: string, label: string, reached: bool, current: bool}>
     */
    private function buildProgressSteps(string $status): array
    {
        if ($status === 'cancelled') {
            return [];
        }

        $sequence = ['pending', 'confirmed', 'shipping', 'completed'];
        $currentIndex = array_search($status, $sequence, true);
        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        $steps = [];
        foreach ($sequence as $idx => $key) {
            $steps[] = [
                'key' => $key,
                'label' => self::ORDER_STATUS_META[$key]['label'],
                'reached' => $idx <= $currentIndex,
                'current' => $idx === $currentIndex,
            ];
        }

        return $steps;
    }
}
