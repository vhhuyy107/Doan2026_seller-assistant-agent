@extends('layouts.shop')

@section('title', 'Đặt hàng thành công — DIGIZONE')

@section('content')
    <div class="dz-success-wrap mx-auto">
        <section class="dz-success-card" aria-label="Xác nhận đặt hàng thành công">
            <div class="text-center mb-4">
                <div class="dz-success-icon-circle mx-auto mb-3" aria-hidden="true">
                    <i class="bi bi-check-lg"></i>
                </div>
                <h1 class="dz-listing-title mb-2">Đặt hàng thành công!</h1>
                <p class="small dz-text-muted mb-0">
                    Cảm ơn bạn đã mua sắm tại DIGIZONE. Đơn hàng của bạn đang chờ xác nhận.
                </p>
            </div>

            <!-- Thông tin đơn hàng (snapshot) -->
            <div class="dz-success-box mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                    <span class="small dz-text-muted">Mã đơn hàng</span>
                    <span class="fw-bold text-dark font-monospace tabular-nums">{{ $order->order_code }}</span>
                </div>

                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <span class="dz-text-muted">Thời điểm đặt hàng</span>
                        <span class="fw-medium text-dark tabular-nums">
                            {{ $order->created_at ? $order->created_at->format('d/m/Y H:i') : '—' }}
                        </span>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <span class="dz-text-muted">Trạng thái đơn hàng</span>
                        <span class="dz-badge-soft">{{ $orderStatusLabel }}</span>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <span class="dz-text-muted">Phương thức thanh toán</span>
                        <span class="fw-semibold text-dark text-end">{{ $paymentMethodLabel }}</span>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <span class="dz-text-muted">Trạng thái thanh toán</span>
                        <span class="fw-semibold text-dark">{{ $paymentStatusLabel }}</span>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 pt-2 mt-1 border-top">
                        <span class="dz-text-muted">Người nhận</span>
                        <span class="fw-semibold text-dark text-end tabular-nums">
                            {{ $order->recipient_name }} — {{ $order->recipient_phone }}
                        </span>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <span class="dz-text-muted">Địa chỉ giao hàng</span>
                        <span class="text-dark text-end dz-success-address">{{ $order->shipping_address }}</span>
                    </div>

                    @if($order->note)
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <span class="dz-text-muted">Ghi chú</span>
                            <span class="text-dark text-end dz-success-address">{{ $order->note }}</span>
                        </div>
                    @endif
                </div>

                <!-- Danh sách sản phẩm đã lưu -->
                <div class="pt-3 mt-3 border-top">
                    <div class="small fw-semibold text-dark mb-2">Sản phẩm đã đặt</div>
                    <div class="d-flex flex-column gap-2">
                        @foreach($items as $item)
                            <div class="d-flex align-items-start justify-content-between gap-3 small">
                                <div class="min-w-0">
                                    <div class="fw-medium text-dark dz-checkout-item-name">{{ $item['product_name'] }}</div>
                                    <div class="dz-text-muted tabular-nums">
                                        SL: {{ $item['quantity'] }} × {{ $item['unit_price_formatted'] }}
                                    </div>
                                </div>
                                <div class="fw-semibold text-dark text-end tabular-nums flex-shrink-0">
                                    {{ $item['subtotal_formatted'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Tổng tiền -->
                <div class="d-flex flex-column gap-1 pt-3 mt-3 border-top small">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="dz-text-muted">Tạm tính</span>
                        <span class="fw-medium text-dark tabular-nums">{{ $subtotalFormatted }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2">
                        <span class="dz-text-muted">Phí vận chuyển</span>
                        <span class="fw-medium text-dark tabular-nums">{{ $shippingFeeFormatted }}</span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 mt-3 border-top">
                    <span class="fw-semibold text-dark">Tổng đơn hàng</span>
                    <span class="dz-cart-total-value tabular-nums">{{ $totalAmountFormatted }}</span>
                </div>
            </div>

            <div class="d-flex flex-column flex-sm-row gap-2">
                <a href="{{ route('account.orders.show', $order->id) }}" class="dz-btn-primary dz-detail-cart-btn flex-grow-1">
                    Xem chi tiết đơn hàng
                </a>
                <a href="{{ route('shop.products.index') }}" class="dz-btn-secondary dz-detail-cart-btn flex-grow-1">
                    Tiếp tục mua sắm
                </a>
            </div>
            <div class="text-center mt-3">
                <a href="{{ route('account.orders.index') }}" class="small fw-semibold text-decoration-none dz-checkout-phone">
                    <i class="bi bi-receipt me-1" aria-hidden="true"></i>Đơn hàng của tôi
                </a>
            </div>
        </section>
    </div>
@endsection
