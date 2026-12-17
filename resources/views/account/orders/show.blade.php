@extends('layouts.shop')

@section('title', 'Chi tiết đơn hàng ' . $order->order_code . ' — DIGIZONE')

@section('content')
    <!-- Breadcrumb -->
    <nav aria-label="Đường dẫn điều hướng" class="mb-4">
        <ol class="dz-breadcrumb mb-0">
            <li class="dz-breadcrumb-item">
                <a href="{{ route('shop.index') }}" class="dz-breadcrumb-link">Trang chủ</a>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item">
                <a href="{{ route('account.orders.index') }}" class="dz-breadcrumb-link">Đơn hàng của tôi</a>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item dz-breadcrumb-current dz-order-code" aria-current="page">
                {{ $order->order_code }}
            </li>
        </ol>
    </nav>

    <div class="row g-4 align-items-start">
        <!-- Menu tài khoản -->
        <div class="col-12 col-lg-3">
            @include('account.partials.sidebar')
        </div>

        <!-- Nội dung chi tiết đơn hàng -->
        <div class="col-12 col-lg-9">
            <!-- Đầu trang chi tiết -->
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h1 class="dz-account-title mb-0">Chi tiết đơn hàng</h1>
                        <span class="{{ $statusMeta['badge_class'] }}">
                            <i class="bi {{ $statusMeta['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $statusMeta['label'] }}</span>
                        </span>
                        <span class="{{ $paymentStatusMeta['badge_class'] }}">
                            {{ $paymentStatusMeta['label'] }}
                        </span>
                    </div>
                    <p class="small dz-text-muted mb-0 tabular-nums">
                        Mã đơn hàng: <strong class="text-dark font-monospace dz-order-code">{{ $order->order_code }}</strong>
                        <span class="mx-1">•</span>
                        Ngày đặt: {{ $order->created_at ? $order->created_at->format('d/m/Y H:i') : '—' }}
                    </p>
                </div>

                <a href="{{ route('account.orders.index') }}" class="dz-btn-secondary dz-checkout-small-btn">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>Quay lại danh sách đơn hàng</span>
                </a>
            </div>

            <!-- Trạng thái / Tiến trình đơn hàng -->
            <section class="dz-card p-4 mb-4" aria-label="Trạng thái đơn hàng">
                <h2 class="h6 fw-bold text-dark mb-3">Trạng thái đơn hàng</h2>

                @if($order->status === 'cancelled')
                    <div class="dz-order-cancelled-box">
                        <div class="d-flex align-items-center gap-2 fw-bold mb-1">
                            <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                            <span>Đơn hàng đã bị hủy</span>
                        </div>
                        @if($order->cancelled_at)
                            <div class="small mb-1 tabular-nums">
                                Thời điểm hủy: {{ $order->cancelled_at->format('d/m/Y H:i') }}
                            </div>
                        @endif
                        @if($order->cancel_reason)
                            <div class="small dz-order-wrap-text">
                                Lý do hủy: {{ $order->cancel_reason }}
                            </div>
                        @endif
                    </div>
                @else
                    <div class="dz-order-timeline">
                        @foreach($progressSteps as $step)
                            <div class="dz-order-step {{ $step['reached'] ? 'is-reached' : '' }} {{ $step['current'] ? 'is-current' : '' }}">
                                <div class="dz-order-step-dot" aria-hidden="true">
                                    <i class="bi {{ $step['reached'] ? 'bi-check' : 'bi-circle' }}"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="small fw-semibold">{{ $step['label'] }}</div>
                                    @if($step['key'] === 'pending' && $order->created_at)
                                        <div class="dz-order-step-time tabular-nums">
                                            {{ $order->created_at->format('d/m/Y H:i') }}
                                        </div>
                                    @elseif($step['key'] === 'completed' && $order->completed_at)
                                        <div class="dz-order-step-time tabular-nums">
                                            {{ $order->completed_at->format('d/m/Y H:i') }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($order->completed_at)
                        <div class="small dz-text-muted mt-3 pt-2 border-top tabular-nums">
                            Thời điểm hoàn thành: <strong class="text-dark">{{ $order->completed_at->format('d/m/Y H:i') }}</strong>
                        </div>
                    @endif
                @endif
            </section>

            <!-- Thông tin nhận hàng & Phương thức thanh toán (2 cột trên Desktop) -->
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6">
                    <section class="dz-card p-4 h-100" aria-label="Thông tin nhận hàng">
                        <h2 class="h6 fw-bold text-dark mb-3">
                            <i class="bi bi-geo-alt dz-checkout-icon me-1" aria-hidden="true"></i>Thông tin nhận hàng
                        </h2>
                        <div class="d-flex flex-column gap-2 small">
                            <div>
                                <span class="dz-text-muted d-block">Người nhận</span>
                                <span class="fw-bold text-dark dz-order-wrap-text">{{ $order->recipient_name }}</span>
                            </div>
                            <div>
                                <span class="dz-text-muted d-block">Số điện thoại</span>
                                <span class="fw-semibold dz-checkout-phone tabular-nums">{{ $order->recipient_phone }}</span>
                            </div>
                            <div>
                                <span class="dz-text-muted d-block">Địa chỉ giao hàng</span>
                                <span class="text-dark dz-order-wrap-text">{{ $order->shipping_address }}</span>
                            </div>
                            @if($order->note)
                                <div class="pt-2 border-top">
                                    <span class="dz-text-muted d-block">Ghi chú đơn hàng</span>
                                    <span class="text-dark dz-order-wrap-text">{{ $order->note }}</span>
                                </div>
                            @endif
                        </div>
                    </section>
                </div>

                <div class="col-12 col-md-6">
                    <section class="dz-card p-4 h-100" aria-label="Thông tin thanh toán">
                        <h2 class="h6 fw-bold text-dark mb-3">
                            <i class="bi bi-cash-stack dz-checkout-icon me-1" aria-hidden="true"></i>Phương thức thanh toán
                        </h2>
                        <div class="d-flex flex-column gap-2 small">
                            <div class="fw-semibold text-dark">{{ $paymentMethodLabel }}</div>
                            <div>
                                <span class="dz-text-muted me-1">Trạng thái thanh toán:</span>
                                <span class="{{ $paymentStatusMeta['badge_class'] }}">
                                    {{ $paymentStatusMeta['label'] }}
                                </span>
                            </div>
                            <p class="dz-text-muted mb-0 mt-1">
                                Khách hàng thanh toán cho nhân viên giao hàng khi nhận đơn hàng.
                            </p>
                        </div>
                    </section>
                </div>
            </div>

            <!-- Danh sách sản phẩm đã đặt (từ snapshot order_items) -->
            <section class="dz-card overflow-hidden mb-4" aria-label="Sản phẩm đã đặt">
                <div class="px-4 py-3 border-bottom bg-light">
                    <h2 class="h6 fw-bold text-dark mb-0">
                        Sản phẩm đã đặt ({{ $totalQuantity }} sản phẩm)
                    </h2>
                </div>

                <div class="dz-order-items-list">
                    @foreach($orderItems as $item)
                        <article class="dz-order-detail-item">
                            <div class="dz-order-thumb flex-shrink-0">
                                @if($item['image_url'])
                                    <img src="{{ $item['image_url'] }}"
                                         alt="{{ $item['product_name'] }}"
                                         class="dz-product-img"
                                         loading="lazy">
                                @else
                                    <div class="dz-product-placeholder p-2" aria-label="Chưa có hình ảnh">
                                        <i class="bi bi-image fs-5" aria-hidden="true"></i>
                                    </div>
                                @endif
                            </div>

                            <div class="flex-grow-1 min-w-0">
                                @if($item['product_url'])
                                    <a href="{{ $item['product_url'] }}" class="dz-product-name-link fw-semibold dz-order-wrap-text">
                                        {{ $item['product_name'] }}
                                    </a>
                                @else
                                    <div class="fw-semibold text-dark dz-order-wrap-text">
                                        {{ $item['product_name'] }}
                                    </div>
                                    <div class="small dz-text-muted">Sản phẩm hiện ngừng kinh doanh</div>
                                @endif

                                <div class="small dz-text-muted tabular-nums mt-1">
                                    Đơn giá: {{ $item['unit_price_formatted'] }} • Số lượng: {{ $item['quantity'] }}
                                </div>
                            </div>

                            <div class="fw-bold text-dark tabular-nums text-sm-end flex-shrink-0">
                                {{ $item['subtotal_formatted'] }}
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <!-- Tổng tiền đơn hàng -->
            <section class="dz-cart-summary" aria-label="Tổng tiền đơn hàng">
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="dz-text-muted">Tạm tính</span>
                        <span class="fw-semibold text-dark tabular-nums">{{ $subtotalFormatted }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2">
                        <span class="dz-text-muted">Phí vận chuyển</span>
                        <span class="fw-semibold text-dark tabular-nums">{{ $shippingFeeFormatted }}</span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 mt-3 border-top">
                    <span class="fw-semibold text-dark">Tổng đơn hàng</span>
                    <span class="dz-cart-total-value tabular-nums">{{ $totalAmountFormatted }}</span>
                </div>
            </section>
        </div>
    </div>
@endsection
