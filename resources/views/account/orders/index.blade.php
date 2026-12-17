@extends('layouts.shop')

@section('title', 'Đơn hàng của tôi — DIGIZONE')

@section('content')
    <!-- Breadcrumb -->
    <nav aria-label="Đường dẫn điều hướng" class="mb-4">
        <ol class="dz-breadcrumb mb-0">
            <li class="dz-breadcrumb-item">
                <a href="{{ route('shop.index') }}" class="dz-breadcrumb-link">Trang chủ</a>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item">
                <span class="dz-breadcrumb-text">Tài khoản</span>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item dz-breadcrumb-current" aria-current="page">
                Đơn hàng của tôi
            </li>
        </ol>
    </nav>

    <div class="row g-4 align-items-start">
        <!-- Menu tài khoản -->
        <div class="col-12 col-lg-3">
            @include('account.partials.sidebar')
        </div>

        <!-- Nội dung lịch sử đơn hàng -->
        <div class="col-12 col-lg-9">
            <div class="mb-4">
                <h1 class="dz-account-title mb-1">Đơn hàng của tôi</h1>
                <p class="small dz-text-muted mb-0">
                    Theo dõi trạng thái và xem chi tiết các đơn hàng bạn đã đặt tại DIGIZONE.
                </p>
            </div>

            @if(!empty($filterWarnings))
                <div class="alert alert-warning py-2 px-3 small rounded-3 mb-3" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($filterWarnings as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Bộ lọc trạng thái & tìm kiếm theo mã đơn hàng -->
            <div class="dz-card p-3 mb-4">
                <!-- Tabs trạng thái trên Desktop (>= 768px) -->
                <div class="d-none d-md-flex flex-wrap gap-2 mb-3" role="navigation" aria-label="Lọc đơn hàng theo trạng thái">
                    <a href="{{ route('account.orders.index', array_filter(['q' => $q !== '' ? $q : null])) }}"
                       class="dz-order-tab {{ $status === '' ? 'is-active' : '' }}">
                        Tất cả
                    </a>
                    @foreach($statusOptions as $key => $meta)
                        <a href="{{ route('account.orders.index', array_filter(['status' => $key, 'q' => $q !== '' ? $q : null])) }}"
                           class="dz-order-tab {{ $status === $key ? 'is-active' : '' }}">
                            {{ $meta['label'] }}
                        </a>
                    @endforeach
                </div>

                <!-- Form tìm kiếm mã đơn hàng (+ dropdown trạng thái trên Mobile) -->
                <form method="GET" action="{{ route('account.orders.index') }}" class="row g-2 align-items-center">
                    <div class="col-12 d-md-none">
                        <label for="dz-mobile-order-status" class="form-label small fw-semibold text-dark mb-1">
                            Lọc theo trạng thái
                        </label>
                        <select id="dz-mobile-order-status"
                                name="status"
                                class="form-select dz-account-input"
                                onchange="this.form.submit()">
                            <option value="">Tất cả trạng thái</option>
                            @foreach($statusOptions as $key => $meta)
                                <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>
                                    {{ $meta['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md">
                        <label for="dz-order-search-q" class="visually-hidden">Tìm theo mã đơn hàng</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i class="bi bi-search" aria-hidden="true"></i>
                            </span>
                            <input type="search"
                                   id="dz-order-search-q"
                                   name="q"
                                   value="{{ $q }}"
                                   maxlength="50"
                                   class="form-control border-start-0 dz-account-input"
                                   placeholder="Tìm theo mã đơn hàng (VD: DZ-2026...)">
                        </div>
                    </div>

                    <div class="col-auto d-flex align-items-center gap-2">
                        <button type="submit" class="dz-btn-primary dz-order-filter-btn">
                            Tìm đơn hàng
                        </button>
                        @if($status !== '' || $q !== '')
                            <a href="{{ route('account.orders.index') }}" class="dz-btn-secondary dz-order-filter-btn">
                                Xóa bộ lọc
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Danh sách đơn hàng hoặc Empty State -->
            @if(!$hasAnyOrder && empty($appliedFilters))
                <div class="dz-empty-state py-5">
                    <i class="bi bi-receipt dz-empty-icon" aria-hidden="true"></i>
                    <p class="fw-semibold text-dark mb-1">Bạn chưa có đơn hàng nào</p>
                    <p class="small dz-text-muted mb-3">
                        Hãy khám phá các sản phẩm công nghệ tại DIGIZONE và đặt đơn hàng đầu tiên của bạn.
                    </p>
                    <a href="{{ route('shop.products.index') }}" class="dz-btn-primary">
                        Khám phá sản phẩm
                    </a>
                </div>
            @elseif($orders->isEmpty())
                <div class="dz-empty-state py-5">
                    <i class="bi bi-search dz-empty-icon" aria-hidden="true"></i>
                    <p class="fw-semibold text-dark mb-1">Không tìm thấy đơn hàng phù hợp</p>
                    <p class="small dz-text-muted mb-3">
                        Không có đơn hàng nào khớp với bộ lọc hoặc mã đơn hàng bạn đang tìm kiếm.
                    </p>
                    <a href="{{ route('account.orders.index') }}" class="dz-btn-secondary">
                        Xóa bộ lọc
                    </a>
                </div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach($orders as $order)
                        @php
                            $statusMeta = $order->status_meta;
                            $paymentMeta = $order->payment_status_meta;
                        @endphp
                        <article class="dz-order-card">
                            <div class="dz-order-card-head">
                                <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                                    <span class="fw-bold text-dark font-monospace tabular-nums dz-order-code">
                                        {{ $order->order_code }}
                                    </span>
                                    <span class="small dz-text-muted tabular-nums">
                                        Ngày đặt: {{ $order->created_at ? $order->created_at->format('d/m/Y H:i') : '—' }}
                                    </span>
                                    <span class="small dz-text-muted">• COD</span>
                                </div>

                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="{{ $statusMeta['badge_class'] }}">
                                        <i class="bi {{ $statusMeta['icon'] }}" aria-hidden="true"></i>
                                        <span>{{ $statusMeta['label'] }}</span>
                                    </span>
                                    <span class="{{ $paymentMeta['badge_class'] }}">
                                        {{ $paymentMeta['label'] }}
                                    </span>
                                </div>
                            </div>

                            <div class="dz-order-card-body">
                                <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1">
                                    <div class="dz-order-thumb flex-shrink-0">
                                        @if($order->first_product_image_url)
                                            <img src="{{ $order->first_product_image_url }}"
                                                 alt="{{ $order->first_item_name }}"
                                                 class="dz-product-img"
                                                 loading="lazy">
                                        @else
                                            <div class="dz-product-placeholder p-2" aria-label="Đơn hàng DIGIZONE">
                                                <i class="bi bi-box-seam fs-5" aria-hidden="true"></i>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="min-w-0">
                                        <div class="fw-semibold text-dark dz-order-summary-name">
                                            {{ $order->first_item_name }}@if($order->other_items_count > 0) (+ {{ $order->other_items_count }} sản phẩm khác)@endif
                                        </div>
                                        <div class="small dz-text-muted tabular-nums mt-1">
                                            Tổng số lượng: {{ $order->total_product_quantity }} sản phẩm
                                        </div>
                                    </div>
                                </div>

                                <div class="dz-order-card-foot">
                                    <div class="text-md-end">
                                        <div class="small dz-text-muted">Tổng thanh toán</div>
                                        <div class="fw-bold dz-order-total tabular-nums">
                                            {{ $order->total_amount_formatted }}
                                        </div>
                                    </div>

                                    <a href="{{ route('account.orders.show', $order->id) }}"
                                       class="dz-btn-primary dz-order-detail-btn">
                                        Xem chi tiết
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($orders->hasPages())
                    <div class="dz-pagination-wrap mt-4 pt-2">
                        {{ $orders->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
