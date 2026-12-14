@extends('layouts.shop')

@section('title', 'Giỏ hàng — DIGIZONE')

@section('content')
    <!-- Breadcrumb -->
    <nav aria-label="Đường dẫn điều hướng" class="mb-4">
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

    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-4">
        <h1 class="dz-listing-title mb-0">Giỏ hàng của tôi</h1>
        <span class="dz-result-count">
            {{ $items->sum('quantity') }} sản phẩm
        </span>
    </div>

    @if($items->isEmpty())
        <div class="dz-empty-state py-5">
            <i class="bi bi-cart3 dz-empty-icon" aria-hidden="true"></i>
            <p class="fw-semibold text-dark mb-1">Giỏ hàng của bạn đang trống</p>
            <p class="small dz-text-muted mb-3">
                Hãy khám phá các thiết bị công nghệ chính hãng tại DIGIZONE và thêm sản phẩm yêu thích vào giỏ.
            </p>
            <a href="{{ route('shop.products.index') }}" class="dz-btn-primary">
                <span>Khám phá sản phẩm</span>
            </a>
        </div>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach($items as $item)
                @php
                    $product = $item->product;
                    $isActive = $product && $product->status === 'active';
                    $isOutOfStock = !$product || $product->stock_quantity <= 0;
                    $isInsufficientStock = $product && $product->stock_quantity > 0 && $item->quantity > $product->stock_quantity;
                    $imageUrl = $product ? $product->image_url : null;
                @endphp

                <article class="dz-cart-item-card">
                    <div class="d-flex align-items-start gap-3">
                        <!-- Ảnh sản phẩm -->
                        <div class="dz-cart-thumb flex-shrink-0">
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

                        <!-- Thông tin sản phẩm -->
                        <div class="min-w-0 flex-grow-1">
                            <div class="d-flex flex-column flex-md-row align-items-start justify-content-between gap-2">
                                <div class="min-w-0">
                                    @if($product)
                                        @if($isActive)
                                            <h2 class="h6 fw-semibold mb-1 dz-address-name">
                                                <a href="{{ route('shop.products.show', $product->slug) }}" class="dz-product-name-link">
                                                    {{ $product->name }}
                                                </a>
                                            </h2>
                                        @else
                                            <h2 class="h6 fw-semibold text-muted mb-1 dz-address-name">
                                                {{ $product->name }}
                                            </h2>
                                        @endif

                                        <div class="dz-product-price fs-6">
                                            {{ number_format((float) $product->price, 0, ',', '.') }} ₫
                                        </div>
                                    @else
                                        <h2 class="h6 fw-semibold text-muted mb-1">Sản phẩm không còn tồn tại</h2>
                                    @endif
                                </div>

                                <div class="small text-dark fw-semibold flex-shrink-0">
                                    Số lượng: <span class="dz-badge-soft">{{ $item->quantity }}</span>
                                </div>
                            </div>

                            <!-- Cảnh báo trạng thái sản phẩm / tồn kho -->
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
                </article>
            @endforeach
        </div>

        <div class="mt-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <a href="{{ route('shop.products.index') }}" class="dz-btn-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Tiếp tục xem sản phẩm</span>
            </a>
            <span class="small dz-text-muted">
                Tính năng cập nhật số lượng, xóa sản phẩm và tính tổng tiền sẽ được hoàn thiện ở T14.
            </span>
        </div>
    @endif
@endsection
