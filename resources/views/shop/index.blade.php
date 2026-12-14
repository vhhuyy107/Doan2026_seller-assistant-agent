@extends('layouts.shop')

@section('title', 'DIGIZONE — TECH MADE SIMPLE')

@php
    // Ánh xạ icon đơn giản theo slug/tên danh mục, có fallback mặc định
    $resolveCategoryIcon = function (string $slug, string $name): string {
        $text = mb_strtolower($slug . ' ' . $name);

        if (str_contains($text, 'dien-thoai') || str_contains($text, 'điện thoại') || str_contains($text, 'phone')) {
            return 'bi-phone';
        }
        if (str_contains($text, 'laptop') || str_contains($text, 'macbook') || str_contains($text, 'may-tinh-xach-tay')) {
            return 'bi-laptop';
        }
        if (str_contains($text, 'may-tinh-bang') || str_contains($text, 'máy tính bảng') || str_contains($text, 'tablet') || str_contains($text, 'ipad')) {
            return 'bi-tablet';
        }
        if (str_contains($text, 'tai-nghe') || str_contains($text, 'tai nghe') || str_contains($text, 'audio') || str_contains($text, 'loa')) {
            return 'bi-headphones';
        }
        if (str_contains($text, 'phu-kien') || str_contains($text, 'phụ kiện') || str_contains($text, 'sac') || str_contains($text, 'cap')) {
            return 'bi-usb-plug';
        }
        if (str_contains($text, 'dong-ho') || str_contains($text, 'đồng hồ') || str_contains($text, 'watch')) {
            return 'bi-smartwatch';
        }
        if (str_contains($text, 'man-hinh') || str_contains($text, 'màn hình') || str_contains($text, 'monitor')) {
            return 'bi-display';
        }

        return 'bi-grid';
    };
@endphp

@section('content')
    <!-- 1. HERO BANNER -->
    <section class="dz-section dz-hero" aria-labelledby="dz-hero-heading">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-12 col-lg-6">
                <span class="dz-badge-soft mb-3 d-inline-block">DIGIZONE &bull; TECH MADE SIMPLE</span>
                <h1 id="dz-hero-heading" class="dz-hero-title mb-3">
                    Công nghệ dành cho bạn.
                </h1>
                <p class="dz-hero-subtitle mb-4">
                    Chào mừng đến cửa hàng DIGIZONE — khám phá những thiết bị công nghệ chính hãng phù hợp với nhu cầu và phong cách sống của bạn.
                </p>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <a href="#san-pham" class="dz-btn-primary dz-btn-lg">
                        <span>Khám phá sản phẩm</span>
                    </a>
                    <a href="#tu-van-ai" class="dz-btn-secondary dz-btn-lg">
                        <i class="bi bi-stars dz-text-primary" aria-hidden="true"></i>
                        <span>Tư vấn cùng AI</span>
                    </a>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <!-- Placeholder banner cục bộ gọn gàng (chờ chủ dự án bổ sung ảnh sản phẩm chính thức) -->
                <div class="dz-hero-visual">
                    <div class="dz-hero-visual-inner">
                        <img src="{{ asset('images/branding/digizone-logo-full.png') }}"
                             alt="DIGIZONE — TECH MADE SIMPLE"
                             class="dz-hero-visual-logo">

                        <div class="dz-hero-device-strip" aria-hidden="true">
                            <span class="dz-hero-device-chip"><i class="bi bi-phone"></i></span>
                            <span class="dz-hero-device-chip"><i class="bi bi-laptop"></i></span>
                            <span class="dz-hero-device-chip"><i class="bi bi-tablet"></i></span>
                            <span class="dz-hero-device-chip"><i class="bi bi-headphones"></i></span>
                        </div>

                        <p class="small dz-text-muted mb-0">
                            Thiết bị công nghệ &amp; phụ kiện chính hãng
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. KHÁM PHÁ DANH MỤC (DỮ LIỆU THẬT TỪ MYSQL) -->
    <section class="dz-section" aria-labelledby="dz-categories-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-4">
            <h2 id="dz-categories-heading" class="dz-section-title mb-0">
                Khám phá danh mục
            </h2>
            <span class="dz-badge-muted">Lọc danh mục sắp ra mắt</span>
        </div>

        @if($categories->isEmpty())
            <div class="dz-empty-state">
                <i class="bi bi-folder2-open dz-empty-icon" aria-hidden="true"></i>
                <p class="fw-semibold mb-1 text-dark">Chưa có danh mục sản phẩm nào</p>
                <p class="small dz-text-muted mb-0">Danh mục thiết bị công nghệ sẽ hiển thị tại đây ngay khi được thêm từ hệ thống quản trị.</p>
            </div>
        @else
            <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-5 g-3">
                @foreach($categories as $category)
                    <div class="col">
                        <div class="dz-category-card h-100" title="Chức năng lọc theo danh mục sẽ triển khai ở giai đoạn tiếp theo">
                            <div class="dz-category-icon" aria-hidden="true">
                                <i class="bi {{ $resolveCategoryIcon($category->slug, $category->name) }}"></i>
                            </div>
                            <span class="dz-category-name">{{ $category->name }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- 3. SẢN PHẨM NỔI BẬT (TỐI ĐA 8 SẢN PHẨM ACTIVE MỚI NHẤT) -->
    <section id="san-pham" class="dz-section" aria-labelledby="dz-products-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-4">
            <h2 id="dz-products-heading" class="dz-section-title mb-0">
                Sản phẩm nổi bật
            </h2>
            <span class="small dz-text-muted" title="Trang danh sách tất cả sản phẩm sẽ triển khai ở giai đoạn tiếp theo">
                Hiển thị tối đa 8 sản phẩm mới nhất
            </span>
        </div>

        @if($products->isEmpty())
            <div class="dz-empty-state">
                <i class="bi bi-box-seam dz-empty-icon" aria-hidden="true"></i>
                <p class="fw-semibold mb-1 text-dark">Hiện chưa có sản phẩm nào đang kinh doanh</p>
                <p class="small dz-text-muted mb-0">Các sản phẩm đang mở bán tại DIGIZONE sẽ xuất hiện tại đây.</p>
            </div>
        @else
            <div class="row dz-product-grid row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-lg-4">
                @foreach($products as $product)
                    <div class="col">
                        @include('shop.partials.product-card', ['product' => $product])
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- 4. KHU VỰC GIỚI THIỆU TRỢ LÝ AI (MINH HỌA, CHƯA GỌI API) -->
    <section id="tu-van-ai" class="dz-section pb-2" aria-labelledby="dz-ai-heading">
        <div class="dz-ai-banner p-4 p-lg-5">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-12 col-lg-6">
                    <div class="dz-ai-icon-box mb-3" aria-hidden="true">
                        <i class="bi bi-stars"></i>
                    </div>
                    <h2 id="dz-ai-heading" class="dz-section-title mb-2">
                        Chọn công nghệ dễ dàng hơn.
                    </h2>
                    <p class="dz-text-muted mb-4" style="max-width: 480px;">
                        Trợ lý AI của DIGIZONE giúp bạn tìm sản phẩm phù hợp với nhu cầu sử dụng và ngân sách dự kiến.
                    </p>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button"
                                class="dz-btn-primary dz-btn-lg"
                                disabled
                                title="Trợ lý tư vấn AI sẽ triển khai ở giai đoạn tiếp theo">
                            <i class="bi bi-stars" aria-hidden="true"></i>
                            <span>Nhận tư vấn AI</span>
                        </button>
                        <span class="dz-badge-muted">Sắp ra mắt</span>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="dz-ai-preview-card p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="small fw-semibold text-dark">Gợi ý theo nhu cầu (Minh họa)</span>
                            <span class="dz-badge-muted">Chưa khả dụng</span>
                        </div>

                        <div class="mb-3">
                            <label for="ai-need-preview" class="form-label small fw-medium text-dark mb-1">Nhu cầu sử dụng</label>
                            <select id="ai-need-preview" class="form-select dz-preview-select" disabled>
                                <option>Học tập &amp; Làm việc văn phòng</option>
                            </select>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label for="ai-budget-preview" class="form-label small fw-medium text-dark mb-1">Ngân sách</label>
                                <select id="ai-budget-preview" class="form-select dz-preview-select" disabled>
                                    <option>15.000.000 ₫ – 25.000.000 ₫</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="ai-category-preview" class="form-label small fw-medium text-dark mb-1">Loại sản phẩm</label>
                                <select id="ai-category-preview" class="form-select dz-preview-select" disabled>
                                    <option>Laptop / Điện thoại / Phụ kiện</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
