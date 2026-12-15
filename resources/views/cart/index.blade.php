@extends('layouts.shop')

@section('title', 'Giỏ hàng — DIGIZONE')

@section('content')
    <!-- Breadcrumb -->
    <nav aria-label="Đường dẫn điều hướng" class="mb-3">
        <ol class="dz-breadcrumb mb-0">
            <li class="dz-breadcrumb-item">
                <a href="{{ route('shop.index') }}" class="dz-breadcrumb-link">Trang chủ</a>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item dz-breadcrumb-current" aria-current="page">
                Giỏ hàng
            </li>
        </ol>
    </nav>

    <!-- Tiêu đề -->
    <div class="mb-4">
        <h1 class="dz-listing-title mb-1">Giỏ hàng</h1>
        <p class="small dz-text-muted mb-0">
            Kiểm tra danh sách sản phẩm và số lượng trước khi đặt hàng.
        </p>
    </div>

    <!-- Lỗi validation (ví dụ nhập số lượng không hợp lệ) -->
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

    @if($cartRows->isEmpty())
        <!-- Empty State -->
        <div class="dz-empty-state py-5">
            <i class="bi bi-cart3 dz-empty-icon" aria-hidden="true"></i>
            <p class="fw-semibold text-dark mb-1">Giỏ hàng của bạn đang trống</p>
            <p class="small dz-text-muted mb-3">
                Hãy khám phá các thiết bị công nghệ chính hãng tại DIGIZONE để thêm vào giỏ hàng.
            </p>
            <a href="{{ route('shop.products.index') }}" class="dz-btn-primary">
                <span>Tiếp tục mua sắm</span>
            </a>
        </div>
    @else
        <div class="row g-4 align-items-start">
            <!-- Cột trái: Danh sách sản phẩm trong giỏ -->
            <div class="col-12 col-lg-8">
                <div class="dz-cart-table-wrap">
                    <!-- Header bảng trên Desktop (>= 992px) -->
                    <div class="dz-cart-table-head d-none d-lg-grid">
                        <div>Sản phẩm</div>
                        <div class="text-end">Đơn giá</div>
                        <div class="text-center">Số lượng</div>
                        <div class="text-end">Thành tiền</div>
                        <div class="text-end"><span class="visually-hidden">Thao tác</span></div>
                    </div>

                    <div class="dz-cart-rows">
                        @foreach($cartRows as $row)
                            @php
                                $item = $row['item'];
                                $product = $row['product'];
                                $isActive = $row['is_active'];
                                $isOutOfStock = $row['is_out_of_stock'];
                                $isInsufficientStock = $row['is_insufficient_stock'];
                                $canUpdateQty = $isActive && !$isOutOfStock;
                                $imageUrl = $product ? $product->image_url : null;
                            @endphp

                            <article class="dz-cart-row">
                                <!-- Thông tin sản phẩm (Ảnh + Tên + Cảnh báo) -->
                                <div class="dz-cart-col-product d-flex align-items-start gap-3 min-w-0">
                                    <div class="dz-cart-thumb flex-shrink-0 {{ !$canUpdateQty ? 'is-out-of-stock' : '' }}">
                                        @if($imageUrl)
                                            <img src="{{ $imageUrl }}"
                                                 alt="{{ $product->name }}"
                                                 class="dz-product-img"
                                                 loading="lazy">
                                        @else
                                            <div class="dz-product-placeholder p-2" aria-label="Chưa có hình ảnh">
                                                <i class="bi bi-image fs-5"></i>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="min-w-0 flex-grow-1">
                                        @if($product)
                                            @if($isActive)
                                                <h2 class="dz-cart-product-title mb-1">
                                                    <a href="{{ route('shop.products.show', $product->slug) }}" class="dz-product-name-link">
                                                        {{ $product->name }}
                                                    </a>
                                                </h2>
                                            @else
                                                <h2 class="dz-cart-product-title text-muted mb-1">
                                                    {{ $product->name }}
                                                </h2>
                                            @endif

                                            <!-- Đơn giá hiển thị trên Mobile -->
                                            <div class="small dz-text-muted d-lg-none">
                                                Đơn giá: <span class="text-dark fw-medium">{{ $row['unit_price_formatted'] }}</span>
                                            </div>
                                        @else
                                            <h2 class="dz-cart-product-title text-muted mb-1">Sản phẩm không còn tồn tại</h2>
                                        @endif

                                        <!-- Cảnh báo trạng thái / tồn kho -->
                                        @if(!$isActive)
                                            <div class="mt-2">
                                                <span class="dz-stock-badge is-out-of-stock">
                                                    Sản phẩm đã ngừng kinh doanh
                                                </span>
                                            </div>
                                        @elseif($isOutOfStock)
                                            <div class="mt-2">
                                                <span class="dz-stock-badge is-out-of-stock">
                                                    Sản phẩm hiện đã hết hàng
                                                </span>
                                            </div>
                                        @elseif($isInsufficientStock)
                                            <div class="mt-2">
                                                <span class="dz-stock-badge is-out-of-stock">
                                                    Không đủ tồn kho (chỉ còn {{ $product->stock_quantity }} sản phẩm)
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Đơn giá (Desktop) -->
                                <div class="dz-cart-col-price d-none d-lg-block text-end tabular-nums">
                                    {{ $row['unit_price_formatted'] }}
                                </div>

                                <!-- Bộ chọn số lượng + Cập nhật -->
                                <div class="dz-cart-col-qty">
                                    <form method="POST"
                                          action="{{ route('cart.items.update', $item->id) }}"
                                          class="d-flex align-items-center justify-content-lg-center gap-2 m-0"
                                          novalidate>
                                        @csrf
                                        @method('PATCH')

                                        <div class="dz-qty-stepper dz-cart-stepper {{ $canUpdateQty ? 'is-enabled' : '' }}">
                                            <button type="button"
                                                    class="dz-qty-btn {{ $canUpdateQty ? 'is-enabled' : '' }}"
                                                    data-cart-step="-1"
                                                    {{ !$canUpdateQty ? 'disabled' : '' }}
                                                    aria-label="Giảm số lượng">
                                                <i class="bi bi-dash" aria-hidden="true"></i>
                                            </button>

                                            <input type="number"
                                                   name="quantity"
                                                   value="{{ $item->quantity }}"
                                                   min="1"
                                                   max="{{ $product && $product->stock_quantity > 0 ? $product->stock_quantity : 1 }}"
                                                   step="1"
                                                   class="dz-qty-input {{ $canUpdateQty ? 'is-enabled' : '' }}"
                                                   {{ !$canUpdateQty ? 'disabled' : '' }}
                                                   aria-label="Số lượng sản phẩm">

                                            <button type="button"
                                                    class="dz-qty-btn {{ $canUpdateQty ? 'is-enabled' : '' }}"
                                                    data-cart-step="1"
                                                    {{ !$canUpdateQty ? 'disabled' : '' }}
                                                    aria-label="Tăng số lượng">
                                                <i class="bi bi-plus" aria-hidden="true"></i>
                                            </button>
                                        </div>

                                        <button type="submit"
                                                class="dz-btn-secondary dz-cart-update-btn"
                                                {{ !$canUpdateQty ? 'disabled' : '' }}
                                                title="Cập nhật số lượng">
                                            Lưu
                                        </button>
                                    </form>
                                </div>

                                <!-- Thành tiền dòng -->
                                <div class="dz-cart-col-subtotal d-flex align-items-center justify-content-between justify-content-lg-end">
                                    <span class="small dz-text-muted d-lg-none">Thành tiền</span>
                                    <span class="fw-bold text-dark tabular-nums">{{ $row['line_total_formatted'] }}</span>
                                </div>

                                <!-- Nút xóa sản phẩm (luôn hoạt động kể cả khi SP inactive/hết hàng) -->
                                <div class="dz-cart-col-remove d-flex justify-content-end">
                                    <form method="POST"
                                          action="{{ route('cart.items.destroy', $item->id) }}"
                                          class="m-0"
                                          onsubmit="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này khỏi giỏ hàng không?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="dz-cart-remove-btn"
                                                title="Xóa sản phẩm khỏi giỏ hàng"
                                                aria-label="Xóa {{ $product ? $product->name : 'sản phẩm' }} khỏi giỏ hàng">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                            <span class="d-lg-none ms-1 small fw-medium">Xóa</span>
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Cột phải: Tóm tắt đơn hàng -->
            <aside class="col-12 col-lg-4" aria-label="Tóm tắt giỏ hàng">
                <div class="dz-cart-summary">
                    <h2 class="h5 fw-bold text-dark mb-3">Tóm tắt đơn hàng</h2>

                    <div class="d-flex flex-column gap-2 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between gap-2 small">
                            <span class="dz-text-muted">Tổng số lượng</span>
                            <span class="fw-semibold text-dark tabular-nums">{{ $totalQuantity }} sản phẩm</span>
                        </div>

                        <div class="d-flex align-items-center justify-content-between gap-2 small">
                            <span class="dz-text-muted">Tạm tính</span>
                            <span class="fw-semibold text-dark tabular-nums">{{ $cartSubtotalFormatted }}</span>
                        </div>

                        <div class="d-flex align-items-start justify-content-between gap-2 small">
                            <span class="dz-text-muted">Phí vận chuyển</span>
                            <span class="dz-text-muted text-end">Được tính ở bước thanh toán</span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-2 pt-3 mt-3 border-top">
                        <span class="fw-semibold text-dark">
                            {{ $hasInvalidItems ? 'Tạm tính tham khảo' : 'Tổng tạm tính' }}
                        </span>
                        <span class="dz-cart-total-value tabular-nums">{{ $cartSubtotalFormatted }}</span>
                    </div>

                    @if($hasInvalidItems)
                        <div class="alert alert-warning py-2 px-3 small rounded-3 mt-3 mb-0" role="alert">
                            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                            Giỏ hàng đang có sản phẩm ngừng kinh doanh, hết hàng hoặc vượt tồn kho. Vui lòng điều chỉnh số lượng hoặc xóa sản phẩm không hợp lệ — số tiền tạm tính hiện tại chỉ mang tính tham khảo, chưa phải số tiền thanh toán cuối cùng.
                        </div>
                    @endif

                    <div class="d-flex flex-column gap-2 mt-4">
                        @if($hasInvalidItems)
                            <button type="button"
                                    class="dz-btn-primary dz-detail-cart-btn w-100"
                                    disabled
                                    title="Vui lòng cập nhật giỏ hàng trước khi đặt hàng">
                                Tiến hành đặt hàng
                            </button>
                            <p class="small dz-text-muted text-center mb-1">
                                Vui lòng xóa hoặc điều chỉnh sản phẩm không hợp lệ trước khi tiến hành đặt hàng.
                            </p>
                        @else
                            <a href="{{ route('checkout.index') }}" class="dz-btn-primary dz-detail-cart-btn w-100">
                                Tiến hành đặt hàng
                            </a>
                        @endif
                        <a href="{{ route('shop.products.index') }}" class="dz-btn-secondary dz-detail-cart-btn w-100">
                            Tiếp tục mua sắm
                        </a>
                    </div>
                </div>
            </aside>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        document.querySelectorAll('[data-cart-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const stepper = btn.closest('.dz-cart-stepper');
                if (!stepper) return;
                const input = stepper.querySelector('input[name="quantity"]');
                if (!input || input.disabled) return;
                const delta = parseInt(btn.getAttribute('data-cart-step') || '0', 10);
                const maxVal = parseInt(input.getAttribute('max') || '2147483647', 10);
                let current = parseInt(input.value || '1', 10);
                if (isNaN(current)) current = 1;
                const next = Math.max(1, Math.min(maxVal, current + delta));
                input.value = String(next);
            });
        });
    })();
</script>
@endpush
