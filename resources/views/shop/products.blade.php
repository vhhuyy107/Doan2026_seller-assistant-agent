@extends('layouts.shop')

@section('title', ($selectedCategory ? $selectedCategory->name . ' — ' : '') . 'Sản phẩm — DIGIZONE')

@php
    $hasActiveFilters = $q !== ''
        || $selectedCategory !== null
        || $minPriceInput !== ''
        || $maxPriceInput !== ''
        || $inStockOnly;

    $activeFilterCount = ($q !== '' ? 1 : 0)
        + ($selectedCategory !== null ? 1 : 0)
        + (($minPriceInput !== '' || $maxPriceInput !== '') ? 1 : 0)
        + ($inStockOnly ? 1 : 0);
@endphp

@section('content')
    <!-- 1. BREADCRUMB & TIÊU ĐỀ TRANG -->
    <nav aria-label="Đường dẫn điều hướng" class="mb-2">
        <ol class="dz-breadcrumb mb-0">
            <li class="dz-breadcrumb-item">
                <a href="{{ route('shop.index') }}" class="dz-breadcrumb-link">Trang chủ</a>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            @if($selectedCategory)
                <li class="dz-breadcrumb-item">
                    <a href="{{ route('shop.products.index') }}" class="dz-breadcrumb-link">Sản phẩm</a>
                </li>
                <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
                <li class="dz-breadcrumb-item dz-breadcrumb-current" aria-current="page">
                    {{ $selectedCategory->name }}
                </li>
            @else
                <li class="dz-breadcrumb-item dz-breadcrumb-current" aria-current="page">
                    Sản phẩm
                </li>
            @endif
        </ol>
    </nav>

    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-4">
        <div>
            <h1 class="dz-listing-title mb-0">
                {{ $selectedCategory ? $selectedCategory->name : 'Sản phẩm' }}
            </h1>
            @if($q !== '')
                <p class="small dz-text-muted mt-1 mb-0">
                    Kết quả tìm kiếm cho từ khóa: <strong class="text-dark">&ldquo;{{ $q }}&rdquo;</strong>
                </p>
            @endif
        </div>

        <p class="dz-result-count mb-0">
            Hiển thị <strong>{{ $products->total() }}</strong> sản phẩm
        </p>
    </div>

    <!-- Thông báo khi có tham số lọc không hợp lệ -->
    @if(!empty($filterErrors))
        <div class="alert alert-warning rounded-3 py-2 px-3 mb-4" role="alert">
            <ul class="mb-0 ps-3 small">
                @foreach($filterErrors as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 2. KHU VỰC CHÍNH: SIDEBAR BỘ LỌC (DESKTOP) + DANH SÁCH SẢN PHẨM -->
    <div class="row g-4 align-items-start">
        <!-- Sidebar Bộ lọc Desktop (>= 992px) -->
        <aside class="col-lg-3 d-none d-lg-block" aria-label="Bộ lọc sản phẩm">
            <div class="dz-filter-sidebar">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                    <h2 class="dz-filter-heading mb-0">Bộ lọc</h2>
                    @if($hasActiveFilters || $sort !== 'newest')
                        <a href="{{ route('shop.products.index') }}" class="dz-reset-link">
                            Xóa bộ lọc
                        </a>
                    @endif
                </div>

                <form method="GET" action="{{ route('shop.products.index') }}" class="d-flex flex-column gap-3">
                    @if($sort !== 'newest')
                        <input type="hidden" name="sort" value="{{ $sort }}">
                    @endif

                    <!-- Từ khóa -->
                    <div>
                        <label for="dz-desktop-q" class="dz-filter-label">Tìm kiếm</label>
                        <div class="position-relative">
                            <input id="dz-desktop-q"
                                   type="search"
                                   name="q"
                                   value="{{ $q }}"
                                   maxlength="255"
                                   placeholder="Tên sản phẩm..."
                                   class="dz-filter-input pe-4">
                            <i class="bi bi-search dz-filter-search-icon" aria-hidden="true"></i>
                        </div>
                    </div>

                    <!-- Danh mục -->
                    <fieldset class="dz-filter-fieldset">
                        <legend class="dz-filter-label mb-2">Danh mục</legend>
                        <div class="d-flex flex-column gap-2">
                            <label class="dz-radio-item">
                                <input type="radio"
                                       name="category"
                                       value=""
                                       {{ $selectedCategory === null ? 'checked' : '' }}>
                                <span>Tất cả</span>
                            </label>

                            @foreach($categories as $cat)
                                <label class="dz-radio-item">
                                    <input type="radio"
                                           name="category"
                                           value="{{ $cat->slug }}"
                                           {{ $selectedCategory && $selectedCategory->id === $cat->id ? 'checked' : '' }}>
                                    <span>{{ $cat->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <!-- Khoảng giá -->
                    <div>
                        <span class="dz-filter-label d-block mb-2">Khoảng giá (₫)</span>
                        <div class="d-flex flex-column gap-2">
                            <div>
                                <label for="dz-desktop-min" class="dz-filter-sublabel">Tối thiểu</label>
                                <input id="dz-desktop-min"
                                       type="number"
                                       name="min_price"
                                       min="0"
                                       step="any"
                                       value="{{ $minPriceInput }}"
                                       placeholder="0"
                                       class="dz-filter-input">
                            </div>
                            <div>
                                <label for="dz-desktop-max" class="dz-filter-sublabel">Tối đa</label>
                                <input id="dz-desktop-max"
                                       type="number"
                                       name="max_price"
                                       min="0"
                                       step="any"
                                       value="{{ $maxPriceInput }}"
                                       placeholder="50000000"
                                       class="dz-filter-input">
                            </div>
                        </div>
                    </div>

                    <!-- Chỉ còn hàng -->
                    <div class="pt-2 border-top">
                        <label class="dz-checkbox-item">
                            <input type="checkbox"
                                   name="in_stock"
                                   value="1"
                                   {{ $inStockOnly ? 'checked' : '' }}>
                            <span>Chỉ sản phẩm còn hàng</span>
                        </label>
                    </div>

                    <div class="d-grid gap-2 pt-1">
                        <button type="submit" class="dz-btn-primary w-100">
                            Áp dụng bộ lọc
                        </button>
                    </div>
                </form>
            </div>
        </aside>

        <!-- Khu vực danh sách & sắp xếp -->
        <div class="col-12 col-lg-9">
            <!-- Thanh công cụ: Nút mở Bộ lọc Mobile + Sắp xếp -->
            <div class="dz-listing-toolbar mb-4">
                <div class="d-flex align-items-center gap-2">
                    <!-- Nút mở Offcanvas bộ lọc trên Mobile (< 992px) -->
                    <button type="button"
                            class="dz-btn-secondary d-lg-none"
                            data-bs-toggle="offcanvas"
                            data-bs-target="#shopFilterOffcanvas"
                            aria-controls="shopFilterOffcanvas">
                        <i class="bi bi-sliders" aria-hidden="true"></i>
                        <span>Bộ lọc</span>
                        @if($activeFilterCount > 0)
                            <span class="dz-filter-count-badge">{{ $activeFilterCount }}</span>
                        @endif
                    </button>

                    @if($hasActiveFilters || $sort !== 'newest')
                        <a href="{{ route('shop.products.index') }}" class="dz-reset-link d-lg-none ms-1">
                            Xóa lọc
                        </a>
                    @endif

                    <p class="small dz-text-muted mb-0 d-none d-lg-block">
                        Chọn lọc thiết bị chính hãng, giá niêm yết rõ ràng.
                    </p>
                </div>

                <!-- Dropdown sắp xếp -->
                <form method="GET" action="{{ route('shop.products.index') }}" class="d-flex align-items-center gap-2 m-0">
                    @foreach($appliedFilters as $paramKey => $paramVal)
                        @if($paramKey !== 'sort')
                            <input type="hidden" name="{{ $paramKey }}" value="{{ $paramVal }}">
                        @endif
                    @endforeach

                    <label for="dz-sort-select" class="small fw-medium text-dark mb-0 d-none d-sm-inline">Sắp xếp:</label>
                    <select id="dz-sort-select"
                            name="sort"
                            class="dz-sort-select"
                            aria-label="Sắp xếp sản phẩm"
                            onchange="this.form.submit()">
                        <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Mới nhất</option>
                        <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Giá: Thấp đến cao</option>
                        <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Giá: Cao đến thấp</option>
                    </select>
                    <noscript>
                        <button type="submit" class="dz-btn-secondary py-1 px-2">Lọc</button>
                    </noscript>
                </form>
            </div>

            <!-- Grid sản phẩm hoặc Empty State -->
            @if($products->isEmpty())
                <div class="dz-empty-state py-5">
                    <i class="bi bi-search dz-empty-icon" aria-hidden="true"></i>
                    <p class="fw-semibold text-dark mb-1">Không tìm thấy sản phẩm phù hợp</p>
                    <p class="small dz-text-muted mb-3">
                        Hãy thử thay đổi từ khóa tìm kiếm hoặc điều chỉnh lại các điều kiện lọc.
                    </p>
                    @if($hasActiveFilters || $sort !== 'newest')
                        <a href="{{ route('shop.products.index') }}" class="dz-btn-secondary">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                            <span>Xóa bộ lọc</span>
                        </a>
                    @endif
                </div>
            @else
                <div class="row dz-product-grid row-cols-2 row-cols-md-3 g-3 g-lg-4">
                    @foreach($products as $product)
                        <div class="col">
                            @include('shop.partials.product-card', ['product' => $product])
                        </div>
                    @endforeach
                </div>

                <!-- Phân trang Bootstrap 5 -->
                @if($products->hasPages())
                    <div class="dz-pagination-wrap mt-4 pt-2">
                        {{ $products->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    <!-- 3. OFFCANVAS BỘ LỌC TRÊN MOBILE (ID RIÊNG: #shopFilterOffcanvas) -->
    <div class="offcanvas offcanvas-start dz-offcanvas"
         tabindex="-1"
         id="shopFilterOffcanvas"
         aria-labelledby="shopFilterOffcanvasLabel">
        <div class="offcanvas-header border-bottom">
            <span class="fw-bold text-dark" id="shopFilterOffcanvasLabel">Bộ lọc sản phẩm</span>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng bộ lọc"></button>
        </div>

        <div class="offcanvas-body">
            <form method="GET" action="{{ route('shop.products.index') }}" class="d-flex flex-column gap-3">
                @if($sort !== 'newest')
                    <input type="hidden" name="sort" value="{{ $sort }}">
                @endif

                <div>
                    <label for="dz-mobile-q" class="dz-filter-label">Tìm kiếm</label>
                    <input id="dz-mobile-q"
                           type="search"
                           name="q"
                           value="{{ $q }}"
                           maxlength="255"
                           placeholder="Tên sản phẩm..."
                           class="dz-filter-input">
                </div>

                <fieldset class="dz-filter-fieldset">
                    <legend class="dz-filter-label mb-2">Danh mục</legend>
                    <div class="d-flex flex-column gap-2">
                        <label class="dz-radio-item">
                            <input type="radio"
                                   name="category"
                                   value=""
                                   {{ $selectedCategory === null ? 'checked' : '' }}>
                            <span>Tất cả</span>
                        </label>

                        @foreach($categories as $cat)
                            <label class="dz-radio-item">
                                <input type="radio"
                                       name="category"
                                       value="{{ $cat->slug }}"
                                       {{ $selectedCategory && $selectedCategory->id === $cat->id ? 'checked' : '' }}>
                                <span>{{ $cat->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div>
                    <span class="dz-filter-label d-block mb-2">Khoảng giá (₫)</span>
                    <div class="d-flex flex-column gap-2">
                        <div>
                            <label for="dz-mobile-min" class="dz-filter-sublabel">Tối thiểu</label>
                            <input id="dz-mobile-min"
                                   type="number"
                                   name="min_price"
                                   min="0"
                                   step="any"
                                   value="{{ $minPriceInput }}"
                                   placeholder="0"
                                   class="dz-filter-input">
                        </div>
                        <div>
                            <label for="dz-mobile-max" class="dz-filter-sublabel">Tối đa</label>
                            <input id="dz-mobile-max"
                                   type="number"
                                   name="max_price"
                                   min="0"
                                   step="any"
                                   value="{{ $maxPriceInput }}"
                                   placeholder="50000000"
                                   class="dz-filter-input">
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-top">
                    <label class="dz-checkbox-item">
                        <input type="checkbox"
                               name="in_stock"
                               value="1"
                               {{ $inStockOnly ? 'checked' : '' }}>
                        <span>Chỉ sản phẩm còn hàng</span>
                    </label>
                </div>

                <div class="d-flex align-items-center gap-2 pt-3 border-top mt-2">
                    <a href="{{ route('shop.products.index') }}" class="dz-btn-secondary flex-grow-1">
                        Xóa bộ lọc
                    </a>
                    <button type="submit" class="dz-btn-primary flex-grow-1">
                        Áp dụng
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
