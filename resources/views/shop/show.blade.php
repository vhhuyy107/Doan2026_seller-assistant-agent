@extends('layouts.shop')

@section('title', $product->name . ' — DIGIZONE')

@php
    $inStock = $product->isInStock();
    $imageUrl = $product->image_url;
    $quickSpecs = $product->specifications->take(3);
@endphp

@section('content')
    <!-- 1. BREADCRUMB -->
    <nav aria-label="Đường dẫn điều hướng" class="mb-4">
        <ol class="dz-breadcrumb mb-0">
            <li class="dz-breadcrumb-item">
                <a href="{{ route('shop.index') }}" class="dz-breadcrumb-link">Trang chủ</a>
            </li>
            @if($product->category)
                <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
                <li class="dz-breadcrumb-item">
                    <a href="{{ route('shop.products.index', ['category' => $product->category->slug]) }}" class="dz-breadcrumb-link">
                        {{ $product->category->name }}
                    </a>
                </li>
            @endif
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item dz-breadcrumb-current" aria-current="page">
                {{ $product->name }}
            </li>
        </ol>
    </nav>

    <!-- 2. THÔNG TIN CHÍNH SẢN PHẨM (2 CỘT DESKTOP, 1 CỘT MOBILE) -->
    <section class="dz-detail-hero mb-5" aria-labelledby="dz-product-title">
        <div class="row g-4 g-lg-5 align-items-start">
            <!-- Cột ảnh sản phẩm (1 ảnh duy nhất theo schema hiện tại) -->
            <div class="col-12 col-lg-6">
                <div class="dz-detail-image-frame {{ $inStock ? '' : 'is-out-of-stock' }}">
                    @if($imageUrl)
                        <img src="{{ $imageUrl }}"
                             alt="{{ $product->name }}"
                             class="dz-detail-image">
                    @else
                        <div class="dz-detail-placeholder" aria-label="Chưa có hình ảnh">
                            <i class="bi bi-image"></i>
                            <span>Chưa có hình ảnh sản phẩm</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Cột thông tin & thao tác mua hàng -->
            <div class="col-12 col-lg-6">
                <div class="d-flex flex-column gap-3">
                    <!-- Badge tồn kho & danh mục -->
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if($inStock)
                            <span class="dz-stock-badge is-in-stock">Còn hàng</span>
                        @else
                            <span class="dz-stock-badge is-out-of-stock">Hết hàng</span>
                        @endif

                        @if($product->category)
                            <span class="dz-badge-muted">{{ $product->category->name }}</span>
                        @endif
                    </div>

                    <!-- Tên sản phẩm -->
                    <h1 id="dz-product-title" class="dz-detail-title mb-0">
                        {{ $product->name }}
                    </h1>

                    <!-- Tóm tắt nhanh thông số nếu có -->
                    @if($quickSpecs->isNotEmpty())
                        <p class="dz-detail-quick-specs mb-0">
                            @foreach($quickSpecs as $spec)
                                <span>{{ $spec->key }}: {{ $spec->value }}</span>@if(!$loop->last)<span class="mx-1" aria-hidden="true">&bull;</span>@endif
                            @endforeach
                        </p>
                    @endif

                    <!-- Điểm đánh giá trung bình thực tế (chỉ hiển thị khi có review approved) -->
                    @if($reviewCount > 0)
                        <div class="d-flex align-items-center gap-2 small">
                            <span class="dz-rating-stars" aria-label="Đánh giá trung bình {{ number_format($averageRating, 1) }} trên 5 sao">
                                <i class="bi bi-star-fill" aria-hidden="true"></i>
                                <strong>{{ number_format($averageRating, 1) }}</strong>/5
                            </span>
                            <a href="#danh-gia" class="dz-text-muted text-decoration-none">
                                ({{ $reviewCount }} đánh giá)
                            </a>
                        </div>
                    @endif

                    <!-- Giá bán VNĐ -->
                    <div class="dz-detail-price-box py-3">
                        <div class="dz-detail-price">
                            {{ number_format((float) $product->price, 0, ',', '.') }} ₫
                        </div>
                    </div>

                    <!-- Khu vực thao tác mua hàng -->
                    @if(!$inStock)
                        <div class="dz-purchase-box d-flex flex-column gap-3">
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <label for="dz-qty-input" class="small fw-semibold text-dark mb-0">Số lượng</label>
                                <div class="dz-qty-stepper" aria-label="Chọn số lượng (hết hàng)">
                                    <button type="button" class="dz-qty-btn" disabled aria-label="Giảm số lượng">
                                        <i class="bi bi-dash" aria-hidden="true"></i>
                                    </button>
                                    <input id="dz-qty-input" type="number" class="dz-qty-input" value="0" min="1" disabled aria-label="Số lượng sản phẩm">
                                    <button type="button" class="dz-qty-btn" disabled aria-label="Tăng số lượng">
                                        <i class="bi bi-plus" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <button type="button"
                                        class="dz-btn-primary dz-detail-cart-btn w-100 dz-detail-cart-btn-out"
                                        disabled
                                        title="Sản phẩm hiện đang hết hàng">
                                    <i class="bi bi-cart-x" aria-hidden="true"></i>
                                    <span>Sản phẩm đã hết hàng</span>
                                </button>
                                <p class="small dz-text-muted mt-2 mb-0">
                                    Sản phẩm tạm thời hết hàng, hiện chưa thể đặt mua.
                                </p>
                            </div>
                        </div>
                    @elseif(auth()->check() && auth()->user()->isCustomer())
                        <form method="POST" action="{{ route('cart.items.store') }}" class="dz-purchase-box d-flex flex-column gap-3">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">

                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <label for="dz-qty-input" class="small fw-semibold text-dark mb-0">Số lượng</label>
                                <div class="dz-qty-stepper is-enabled">
                                    <button type="button"
                                            class="dz-qty-btn is-enabled"
                                            data-qty-step="-1"
                                            aria-label="Giảm số lượng">
                                        <i class="bi bi-dash" aria-hidden="true"></i>
                                    </button>
                                    <input id="dz-qty-input"
                                           name="quantity"
                                           type="number"
                                           class="dz-qty-input is-enabled"
                                           value="{{ is_scalar(old('quantity')) ? old('quantity') : 1 }}"
                                           min="1"
                                           max="{{ $product->stock_quantity }}"
                                           step="1"
                                           required
                                           aria-label="Số lượng sản phẩm">
                                    <button type="button"
                                            class="dz-qty-btn is-enabled"
                                            data-qty-step="1"
                                            aria-label="Tăng số lượng">
                                        <i class="bi bi-plus" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <span class="small dz-text-muted">
                                    Còn {{ $product->stock_quantity }} sản phẩm
                                </span>
                            </div>

                            @error('quantity')
                                <div class="small text-danger">{{ $message }}</div>
                            @enderror

                            <div>
                                <button type="submit" class="dz-btn-primary dz-detail-cart-btn w-100">
                                    <i class="bi bi-cart-plus" aria-hidden="true"></i>
                                    <span>Thêm vào giỏ hàng</span>
                                </button>
                            </div>
                        </form>
                    @elseif(auth()->guest())
                        <div class="dz-purchase-box d-flex flex-column gap-3">
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <span class="small fw-semibold text-dark">Số lượng</span>
                                <span class="small dz-text-muted">Còn {{ $product->stock_quantity }} sản phẩm</span>
                            </div>

                            <div>
                                <a href="{{ route('login') }}" class="dz-btn-primary dz-detail-cart-btn w-100">
                                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                                    <span>Đăng nhập để thêm vào giỏ hàng</span>
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="dz-purchase-box d-flex flex-column gap-3">
                            <div>
                                <button type="button"
                                        class="dz-btn-primary dz-detail-cart-btn w-100 dz-detail-cart-btn-out"
                                        disabled
                                        title="Giỏ hàng chỉ dành cho tài khoản khách hàng">
                                    <i class="bi bi-cart-plus" aria-hidden="true"></i>
                                    <span>Giỏ hàng chỉ dành cho khách hàng</span>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- 3. MÔ TẢ SẢN PHẨM & BẢNG THÔNG SỐ KỸ THUẬT -->
    <section class="dz-section pt-0" aria-label="Mô tả và thông số kỹ thuật">
        <div class="row g-4 g-lg-5 align-items-start">
            <!-- Mô tả sản phẩm -->
            <div class="col-12 col-lg-5">
                <h2 class="dz-detail-section-title mb-3">Mô tả sản phẩm</h2>
                @if(filled($product->description))
                    <div class="dz-product-description">{{ $product->description }}</div>
                @else
                    <div class="dz-empty-state py-4">
                        <p class="small dz-text-muted mb-0">Đang cập nhật mô tả sản phẩm.</p>
                    </div>
                @endif
            </div>

            <!-- Bảng thông số kỹ thuật -->
            <div class="col-12 col-lg-7">
                <h2 class="dz-detail-section-title mb-3">Thông số kỹ thuật</h2>
                @if($product->specifications->isNotEmpty())
                    <div class="dz-spec-table-wrap">
                        <table class="dz-spec-table w-100">
                            <tbody>
                                @foreach($product->specifications as $spec)
                                    <tr>
                                        <th scope="row" class="dz-spec-key">{{ $spec->key }}</th>
                                        <td class="dz-spec-val">{{ $spec->value }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="dz-empty-state py-4">
                        <p class="small dz-text-muted mb-0">Đang cập nhật thông số kỹ thuật.</p>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <!-- 4. ĐÁNH GIÁ TỪ KHÁCH HÀNG (CHỈ REVIEW APPROVED, CHƯA CÓ FORM GỬI) -->
    <section id="danh-gia" class="dz-section pt-0" aria-labelledby="dz-reviews-heading">
        <div class="dz-reviews-box p-4 p-lg-5">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                <div>
                    <h2 id="dz-reviews-heading" class="dz-detail-section-title mb-1">
                        Đánh giá từ khách hàng
                    </h2>
                    <p class="small dz-text-muted mb-0">
                        Nhận xét thực tế từ khách hàng đã được kiểm duyệt.
                    </p>
                </div>

                @if($reviewCount > 0)
                    <div class="d-flex align-items-center gap-2">
                        <span class="dz-rating-pill">
                            <i class="bi bi-star-fill" aria-hidden="true"></i>
                            <span>{{ number_format($averageRating, 1) }}/5</span>
                        </span>
                        <span class="small dz-text-muted">{{ $reviewCount }} đánh giá</span>
                    </div>
                @endif
            </div>

            @if($reviewCount === 0)
                <div class="dz-review-empty">
                    <i class="bi bi-chat-square-text dz-empty-icon" aria-hidden="true"></i>
                    <p class="small dz-text-muted mb-0">Chưa có đánh giá nào.</p>
                </div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach($product->reviews as $review)
                        <article class="dz-review-card">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-semibold text-dark">{{ $review->reviewer_name }}</span>
                                    <span class="dz-review-stars" aria-label="{{ $review->rating }} trên 5 sao">
                                        @for($star = 1; $star <= 5; $star++)
                                            <i class="bi {{ $star <= $review->rating ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>
                                        @endfor
                                        <span class="ms-1 small text-dark fw-medium">{{ $review->rating }}/5</span>
                                    </span>
                                </div>

                                @if($review->created_at)
                                    <time class="small dz-text-muted" datetime="{{ $review->created_at->toDateString() }}">
                                        {{ $review->created_at->format('d/m/Y') }}
                                    </time>
                                @endif
                            </div>

                            <p class="dz-review-content mb-0">{{ $review->content }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- 5. SẢN PHẨM LIÊN QUAN (CÙNG DANH MỤC, ACTIVE, TỐI ĐA 4, LOẠI TRỪ SP HIỆN TẠI) -->
    @if($relatedProducts->isNotEmpty())
        <section class="dz-section pt-0 pb-2" aria-labelledby="dz-related-heading">
            <div class="d-flex align-items-center justify-content-between gap-3 mb-4">
                <h2 id="dz-related-heading" class="dz-detail-section-title mb-0">
                    Sản phẩm liên quan
                </h2>
                <a href="{{ route('shop.products.index', $product->category ? ['category' => $product->category->slug] : []) }}" class="dz-link-more">
                    <span>Xem tất cả</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="row dz-product-grid row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-lg-4">
                @foreach($relatedProducts as $relatedProduct)
                    <div class="col">
                        @include('shop.partials.product-card', ['product' => $relatedProduct])
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('dz-qty-input');
        if (!input || input.disabled) return;
        const maxQty = parseInt(input.getAttribute('max') || '1', 10);
        document.querySelectorAll('[data-qty-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const delta = parseInt(btn.getAttribute('data-qty-step') || '0', 10);
                let current = parseInt(input.value || '1', 10);
                if (isNaN(current)) current = 1;
                const next = Math.max(1, Math.min(maxQty, current + delta));
                input.value = String(next);
            });
        });
    })();
</script>
@endpush
