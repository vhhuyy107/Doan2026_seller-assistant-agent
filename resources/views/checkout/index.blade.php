@extends('layouts.shop')

@section('title', 'Thanh toán — DIGIZONE')

@section('content')
    <!-- Breadcrumb -->
    <nav aria-label="Đường dẫn điều hướng" class="mb-3">
        <ol class="dz-breadcrumb mb-0">
            <li class="dz-breadcrumb-item">
                <a href="{{ route('shop.index') }}" class="dz-breadcrumb-link">Trang chủ</a>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item">
                <a href="{{ route('cart.index') }}" class="dz-breadcrumb-link">Giỏ hàng</a>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item dz-breadcrumb-current" aria-current="page">Thanh toán</li>
        </ol>
    </nav>

    <div class="mb-4">
        <h1 class="dz-listing-title mb-1">Thanh toán</h1>
        <p class="small dz-text-muted mb-0">
            Xác nhận địa chỉ giao hàng và phương thức thanh toán khi nhận hàng.
        </p>
    </div>

    <!-- Hiển thị lỗi validation từ server -->
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
            <ul class="mb-0 ps-3 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    @php
        $canPlaceOrder = $addresses->isNotEmpty();
        $oldAddressId = old('address_id');
        $checkedAddressId = is_scalar($oldAddressId) && ctype_digit((string) $oldAddressId)
            ? (int) $oldAddressId
            : $selectedAddressId;
        $oldNote = is_string(old('note')) ? old('note') : '';
    @endphp

    <form method="POST" action="{{ route('checkout.store') }}" id="dz-checkout-form">
        @csrf
        <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">

        <div class="row g-4 align-items-start">
            <!-- Cột trái: địa chỉ, thanh toán, ghi chú -->
            <div class="col-12 col-lg-7">
                <!-- Thông tin giao hàng -->
                <section class="dz-checkout-card mb-4" aria-label="Thông tin giao hàng">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="h5 fw-bold text-dark mb-0">
                            <i class="bi bi-geo-alt dz-checkout-icon me-1" aria-hidden="true"></i>Thông tin giao hàng
                        </h2>
                        @if($addresses->isNotEmpty())
                            <a href="{{ route('account.addresses.index') }}" class="dz-btn-secondary dz-checkout-small-btn">
                                Quản lý địa chỉ
                            </a>
                        @endif
                    </div>

                    @if($addresses->isEmpty())
                        <div class="dz-empty-state py-4">
                            <i class="bi bi-geo-alt dz-empty-icon" aria-hidden="true"></i>
                            <p class="fw-semibold text-dark mb-1">Bạn chưa có địa chỉ nhận hàng</p>
                            <p class="small dz-text-muted mb-3">
                                Vui lòng thêm địa chỉ nhận hàng trước khi đặt hàng.
                            </p>
                            <a href="{{ route('account.addresses.index') }}" class="dz-btn-primary">
                                Thêm địa chỉ nhận hàng
                            </a>
                        </div>
                    @else
                        <div class="d-flex flex-column gap-2" role="radiogroup" aria-label="Chọn địa chỉ nhận hàng">
                            @foreach($addresses as $address)
                                <label class="dz-address-option {{ $address->id === $checkedAddressId ? 'is-selected' : '' }}"
                                       for="address_{{ $address->id }}">
                                    <input type="radio"
                                           class="form-check-input dz-address-radio"
                                           name="address_id"
                                           id="address_{{ $address->id }}"
                                           value="{{ $address->id }}"
                                           {{ $address->id === $checkedAddressId ? 'checked' : '' }}>
                                    <span class="d-block min-w-0">
                                        <span class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="fw-bold text-dark">{{ $address->recipient_name }}</span>
                                            <span class="dz-checkout-phone tabular-nums">{{ $address->phone }}</span>
                                            @if($address->is_default)
                                                <span class="dz-badge-soft">Mặc định</span>
                                            @endif
                                        </span>
                                        <span class="d-block small text-dark mt-1">{{ $address->address }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </section>

                <!-- Phương thức thanh toán -->
                <section class="dz-checkout-card mb-4" aria-label="Phương thức thanh toán">
                    <h2 class="h5 fw-bold text-dark mb-3">
                        <i class="bi bi-cash-stack dz-checkout-icon me-1" aria-hidden="true"></i>Phương thức thanh toán
                    </h2>
                    <label class="dz-address-option is-selected" for="payment_cod">
                        <input type="radio"
                               class="form-check-input dz-address-radio"
                               name="payment_method"
                               id="payment_cod"
                               value="cod"
                               checked>
                        <span class="d-block">
                            <span class="d-block fw-bold text-dark">Thanh toán khi nhận hàng (COD)</span>
                            <span class="d-block small dz-checkout-cod-note">Khách hàng thanh toán khi nhận được đơn hàng.</span>
                        </span>
                    </label>
                </section>

                <!-- Ghi chú đơn hàng -->
                <section class="dz-checkout-card" aria-label="Ghi chú đơn hàng">
                    <label for="order_note" class="h5 fw-bold text-dark d-block mb-2">Ghi chú đơn hàng</label>
                    <textarea id="order_note"
                              name="note"
                              class="form-control dz-checkout-textarea"
                              rows="3"
                              maxlength="500"
                              placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi giao (không bắt buộc)">{{ $oldNote }}</textarea>
                    <div class="form-text small">Tối đa 500 ký tự.</div>
                </section>
            </div>

            <!-- Cột phải: sản phẩm và tóm tắt -->
            <aside class="col-12 col-lg-5" aria-label="Tóm tắt đơn hàng">
                <div class="dz-cart-summary">
                    <h2 class="h5 fw-bold text-dark mb-3">Tóm tắt đơn hàng</h2>

                    <div class="dz-checkout-items">
                        @foreach($checkoutRows as $row)
                            @php
                                $product = $row['product'];
                                $imageUrl = $product->image_url;
                            @endphp
                            <article class="dz-checkout-item">
                                <div class="dz-cart-thumb flex-shrink-0">
                                    @if($imageUrl)
                                        <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="dz-product-img" loading="lazy">
                                    @else
                                        <div class="dz-product-placeholder p-2" aria-label="Chưa có hình ảnh">
                                            <i class="bi bi-image fs-5"></i>
                                        </div>
                                    @endif
                                </div>
                                <div class="dz-checkout-item-body flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-dark dz-checkout-item-name">{{ $product->name }}</div>
                                    <div class="small dz-text-muted dz-checkout-item-meta">
                                        Số lượng: {{ $row['item']->quantity }} × {{ $row['unit_price_formatted'] }}
                                    </div>
                                </div>
                                <div class="dz-checkout-item-total fw-bold text-dark tabular-nums">
                                    {{ $row['line_total_formatted'] }}
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="d-flex flex-column gap-2 pt-3 mt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between gap-2 small">
                            <span class="dz-text-muted">Tổng số lượng</span>
                            <span class="fw-semibold text-dark tabular-nums">{{ $totalQuantity }} sản phẩm</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 small">
                            <span class="dz-text-muted">Tạm tính</span>
                            <span class="fw-semibold text-dark tabular-nums">{{ $subtotalFormatted }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 small">
                            <span class="dz-text-muted">Phí vận chuyển</span>
                            <span class="fw-semibold text-dark tabular-nums">{{ $shippingFeeFormatted }}</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 mt-3 border-top">
                        <span class="fw-semibold text-dark">Tổng thanh toán</span>
                        <span class="dz-cart-total-value tabular-nums">{{ $totalAmountFormatted }}</span>
                    </div>

                    <div class="d-flex flex-column gap-2 mt-4">
                        @if($canPlaceOrder)
                            <button type="submit"
                                    class="dz-btn-primary dz-detail-cart-btn w-100"
                                    id="dz-place-order-btn">
                                Đặt hàng
                            </button>
                        @else
                            <button type="button"
                                    class="dz-btn-primary dz-detail-cart-btn w-100"
                                    disabled
                                    title="Vui lòng thêm địa chỉ nhận hàng trước khi đặt hàng">
                                Đặt hàng
                            </button>
                            <p class="small dz-text-muted text-center mb-1">
                                Vui lòng thêm địa chỉ nhận hàng trước khi đặt hàng.
                            </p>
                        @endif

                        <a href="{{ route('cart.index') }}" class="dz-btn-secondary dz-detail-cart-btn w-100">
                            Quay lại giỏ hàng
                        </a>
                    </div>
                </div>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('dz-checkout-form');
        const submitBtn = document.getElementById('dz-place-order-btn');
        if (!form || !submitBtn) return;

        form.addEventListener('submit', function () {
            if (submitBtn.disabled) return;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Đang xử lý...';
        });
    })();
</script>
@endpush
