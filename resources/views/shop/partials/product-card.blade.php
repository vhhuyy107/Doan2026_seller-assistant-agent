@php
    $inStock = $product->isInStock();
    $imageUrl = $product->image_url;
    $specs = $product->specifications->take(2);
    $detailUrl = route('shop.products.show', $product->slug);
@endphp

<article class="dz-product-card h-100 d-flex flex-column justify-content-between">
    <div class="d-flex flex-column gap-2">
        <!-- Ảnh sản phẩm tỷ lệ 1:1 -->
        <a href="{{ $detailUrl }}"
           class="dz-product-thumb dz-product-thumb-link {{ $inStock ? '' : 'is-out-of-stock' }}"
           aria-label="Xem chi tiết {{ $product->name }}">
            @if($imageUrl)
                <img src="{{ $imageUrl }}"
                     alt="{{ $product->name }}"
                     class="dz-product-img"
                     loading="lazy">
            @else
                <div class="dz-product-placeholder" aria-label="Chưa có hình ảnh">
                    <i class="bi bi-image"></i>
                    <span>Chưa có ảnh</span>
                </div>
            @endif
        </a>

        <!-- Trạng thái tồn kho -->
        <div class="pt-1">
            @if($inStock)
                <span class="dz-stock-badge is-in-stock">Còn hàng</span>
            @else
                <span class="dz-stock-badge is-out-of-stock">Hết hàng</span>
            @endif
        </div>

        <!-- Tên sản phẩm -->
        <h3 class="dz-product-name mb-0" title="{{ $product->name }}">
            <a href="{{ $detailUrl }}" class="dz-product-name-link">
                {{ $product->name }}
            </a>
        </h3>

        <!-- Thông số kỹ thuật tóm tắt hoặc fallback -->
        @if($specs->isNotEmpty())
            <p class="dz-product-specs mb-0">
                @foreach($specs as $spec)
                    <span>{{ $spec->key }}: {{ $spec->value }}</span>@if(!$loop->last)<span class="mx-1" aria-hidden="true">&bull;</span>@endif
                @endforeach
            </p>
        @else
            <p class="dz-product-specs mb-0">
                @if($product->category)
                    {{ $product->category->name }} &bull; Đang cập nhật thông số
                @else
                    Đang cập nhật thông số kỹ thuật
                @endif
            </p>
        @endif
    </div>

    <!-- Giá bán & Nút thao tác -->
    <div class="dz-product-footer d-flex flex-column gap-2 mt-3 pt-3">
        <div class="dz-product-price">
            {{ number_format((float) $product->price, 0, ',', '.') }} ₫
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ $detailUrl }}"
               class="dz-btn-secondary dz-card-detail-btn flex-grow-1">
                Xem chi tiết
            </a>

            @if(!$inStock)
                <button type="button"
                        class="dz-card-cart-btn is-out-of-stock"
                        disabled
                        title="Sản phẩm đã hết hàng"
                        aria-label="Sản phẩm đã hết hàng">
                    <i class="bi bi-cart-x" aria-hidden="true"></i>
                </button>
            @elseif(auth()->check() && auth()->user()->isCustomer())
                <form method="POST" action="{{ route('cart.items.store') }}" class="m-0">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit"
                            class="dz-card-cart-btn is-enabled"
                            title="Thêm vào giỏ hàng"
                            aria-label="Thêm {{ $product->name }} vào giỏ hàng">
                        <i class="bi bi-cart-plus" aria-hidden="true"></i>
                    </button>
                </form>
            @elseif(auth()->guest())
                <a href="{{ route('login') }}"
                   class="dz-card-cart-btn is-enabled text-decoration-none"
                   title="Đăng nhập để thêm vào giỏ hàng"
                   aria-label="Đăng nhập để thêm {{ $product->name }} vào giỏ hàng">
                    <i class="bi bi-cart-plus" aria-hidden="true"></i>
                </a>
            @else
                <button type="button"
                        class="dz-card-cart-btn"
                        disabled
                        title="Giỏ hàng chỉ dành cho tài khoản khách hàng"
                        aria-label="Giỏ hàng chỉ dành cho khách hàng">
                    <i class="bi bi-cart-plus" aria-hidden="true"></i>
                </button>
            @endif
        </div>
    </div>
</article>
