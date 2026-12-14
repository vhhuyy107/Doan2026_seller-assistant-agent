@php
    $inStock = $product->isInStock();
    $imageUrl = $product->image_url;
    $specs = $product->specifications->take(2);
@endphp

<article class="dz-product-card h-100 d-flex flex-column justify-content-between">
    <div class="d-flex flex-column gap-2">
        <!-- Ảnh sản phẩm tỷ lệ 1:1 -->
        <div class="dz-product-thumb {{ $inStock ? '' : 'is-out-of-stock' }}">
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
        </div>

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
            {{ $product->name }}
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
            <button type="button"
                    class="dz-btn-secondary dz-card-detail-btn flex-grow-1"
                    disabled
                    title="Trang chi tiết sản phẩm sẽ triển khai ở giai đoạn tiếp theo">
                Xem chi tiết
            </button>

            <button type="button"
                    class="dz-card-cart-btn {{ $inStock ? '' : 'is-out-of-stock' }}"
                    disabled
                    title="{{ $inStock ? 'Chức năng giỏ hàng sẽ triển khai ở giai đoạn tiếp theo' : 'Sản phẩm đã hết hàng' }}"
                    aria-label="{{ $inStock ? 'Thêm vào giỏ hàng (chưa khả dụng)' : 'Sản phẩm đã hết hàng' }}">
                <i class="bi {{ $inStock ? 'bi-cart-plus' : 'bi-cart-x' }}" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</article>
