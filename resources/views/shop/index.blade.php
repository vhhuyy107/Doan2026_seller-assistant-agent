@extends('layouts.shop')

@section('title', 'DIGIZONE — TECH MADE SIMPLE')

@section('content')
<section class="dz-card p-4 p-lg-5">
    <div class="row align-items-center g-4">
        <div class="col-12 col-lg-8">
            <span class="dz-badge-soft mb-3 d-inline-block">DIGIZONE &bull; TECH MADE SIMPLE</span>
            <h1 class="dz-display-title mb-3">
                Chào mừng đến cửa hàng DIGIZONE
            </h1>
            <p class="dz-text-muted fs-6 mb-4" style="max-width: 600px;">
                Khám phá thiết bị công nghệ chính hãng và phụ kiện phù hợp với nhu cầu của bạn. Danh mục động, danh sách sản phẩm nổi bật, giỏ hàng và trợ lý tư vấn AI sẽ được triển khai ở các giai đoạn tiếp theo.
            </p>

            @auth
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="dz-btn-secondary" style="cursor: default;">
                        <i class="bi bi-person-check dz-text-primary"></i>
                        <span>Xin chào, <strong>{{ auth()->user()->name }}</strong></span>
                    </span>

                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('dashboard') }}" class="dz-btn-primary">
                            <i class="bi bi-speedometer2"></i>
                            <span>Vào trang quản trị</span>
                        </a>
                    @elseif(auth()->user()->isEmployee())
                        <a href="{{ route('products.index') }}" class="dz-btn-primary">
                            <i class="bi bi-box-seam"></i>
                            <span>Vào trang quản lý sản phẩm</span>
                        </a>
                    @endif
                </div>
            @else
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('login') }}" class="dz-btn-primary">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Đăng nhập tài khoản</span>
                    </a>
                    <a href="{{ route('register') }}" class="dz-btn-secondary">
                        <i class="bi bi-person-plus"></i>
                        <span>Đăng ký tài khoản mới</span>
                    </a>
                </div>
            @endauth
        </div>

        <div class="col-12 col-lg-4">
            <div class="dz-card-tonal p-4">
                <div class="fw-semibold mb-2 text-dark">
                    <i class="bi bi-stars dz-text-primary me-1"></i>Tính năng sắp ra mắt
                </div>
                <ul class="list-unstyled mb-0 small dz-text-muted d-flex flex-column gap-2">
                    <li class="d-flex align-items-center gap-2">
                        <i class="bi bi-grid dz-text-primary"></i>
                        <span>Danh mục &amp; sản phẩm nổi bật từ dữ liệu thực</span>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="bi bi-search dz-text-primary"></i>
                        <span>Tìm kiếm &amp; lọc sản phẩm thông minh</span>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="bi bi-cart3 dz-text-primary"></i>
                        <span>Giỏ hàng &amp; đặt hàng thanh toán COD</span>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="bi bi-stars dz-text-primary"></i>
                        <span>Trợ lý AI tư vấn &amp; so sánh thiết bị</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</section>
@endsection
