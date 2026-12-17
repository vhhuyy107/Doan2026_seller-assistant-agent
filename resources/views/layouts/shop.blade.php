<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'DIGIZONE — TECH MADE SIMPLE')</title>

    <!-- Favicon DIGIZONE -->
    <link rel="icon" type="image/png" href="{{ asset('images/branding/digizone-favicon.png') }}">

    <!-- Google Font: Be Vietnam Pro -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Bootstrap Icons CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Storefront CSS -->
    <link href="{{ asset('css/shop.css') . '?v=' . filemtime(public_path('css/shop.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="dz-body">

    <!-- HEADER STOREFRONT DIGIZONE -->
    <header class="dz-header">
        <div class="dz-container">
            <div class="dz-header-inner">

                <!-- Nhóm trái: Nút menu Mobile + Logo DIGIZONE + Thanh điều hướng Desktop -->
                <div class="dz-header-left">
                    <button class="dz-icon-btn d-lg-none"
                            type="button"
                            data-bs-toggle="offcanvas"
                            data-bs-target="#shopMobileNav"
                            aria-controls="shopMobileNav"
                            aria-label="Mở menu điều hướng">
                        <i class="bi bi-list fs-5"></i>
                    </button>

                    <a href="{{ route('shop.index') }}" class="dz-brand" aria-label="DIGIZONE — Trang chủ">
                        <img src="{{ asset('images/branding/digizone-logo-horizontal.png') }}"
                             alt="DIGIZONE"
                             class="dz-brand-img d-none d-lg-block">
                        <img src="{{ asset('images/branding/digizone-logo-horizontal.png') }}"
                             alt="DIGIZONE"
                             class="dz-brand-img-mobile d-lg-none">
                    </a>

                    <!-- Navbar Desktop (Trang chủ, Sản phẩm, Tư vấn AI) -->
                    <nav class="dz-nav d-none d-lg-flex" aria-label="Điều hướng chính">
                        <a href="{{ route('shop.index') }}"
                           class="dz-nav-link {{ request()->routeIs('shop.index') ? 'is-active' : '' }}">
                            Trang chủ
                        </a>
                        <a href="{{ route('shop.products.index') }}"
                           class="dz-nav-link {{ request()->routeIs('shop.products.*') ? 'is-active' : '' }}">
                            Sản phẩm
                        </a>
                        <span class="dz-nav-link is-disabled"
                              title="Trợ lý tư vấn AI sẽ triển khai ở giai đoạn tiếp theo"
                              aria-disabled="true">
                            Tư vấn AI
                        </span>
                    </nav>
                </div>

                <!-- Nhóm phải Desktop: Ô tìm kiếm co giãn + Tài khoản + Giỏ hàng -->
                @php
                    $headerProductQuery = request()->routeIs('shop.products.index') && is_string(request('q'))
                        ? trim(request('q'))
                        : '';
                @endphp
                <div class="dz-header-right d-none d-lg-flex">
                    <form method="GET" action="{{ route('shop.products.index') }}" class="dz-search-wrap" role="search">
                        <input type="search"
                               name="q"
                               value="{{ $headerProductQuery }}"
                               maxlength="255"
                               class="dz-search-input"
                               placeholder="Bạn đang tìm sản phẩm gì?"
                               aria-label="Tìm kiếm sản phẩm">
                        <button type="submit" class="dz-search-submit" aria-label="Tìm kiếm">
                            <i class="bi bi-search" aria-hidden="true"></i>
                        </button>
                    </form>

                    <div class="dz-header-actions">
                        @guest
                            <a href="{{ route('login') }}" class="dz-btn-secondary">
                                <i class="bi bi-person"></i>
                                <span>Đăng nhập</span>
                            </a>
                            <a href="{{ route('register') }}" class="dz-btn-primary">
                                <span>Đăng ký</span>
                            </a>
                        @else
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('dashboard') }}" class="dz-btn-secondary" title="Quay lại trang quản trị">
                                    <i class="bi bi-speedometer2"></i>
                                    <span>Quản trị</span>
                                </a>
                            @elseif(auth()->user()->isEmployee())
                                <a href="{{ route('products.index') }}" class="dz-btn-secondary" title="Quay lại quản lý sản phẩm">
                                    <i class="bi bi-box-seam"></i>
                                    <span>Quản lý SP</span>
                                </a>
                            @endif

                            @if(auth()->user()->isCustomer())
                                <div class="dropdown">
                                    <button type="button"
                                            class="dz-user-pill dz-user-dropdown-toggle dropdown-toggle"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false"
                                            title="{{ auth()->user()->name }}">
                                        <i class="bi bi-person-circle"></i>
                                        <span class="dz-truncate ts-truncate">{{ auth()->user()->name }}</span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end dz-account-dropdown">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('account.profile.edit') }}">
                                                <i class="bi bi-person me-2"></i>Thông tin cá nhân
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('account.addresses.index') }}">
                                                <i class="bi bi-geo-alt me-2"></i>Địa chỉ giao hàng
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('account.orders.index') }}">
                                                <i class="bi bi-receipt me-2"></i>Đơn hàng của tôi
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            @else
                                <span class="dz-user-pill" title="{{ auth()->user()->name }}">
                                    <i class="bi bi-person-circle"></i>
                                    <span class="dz-truncate ts-truncate">{{ auth()->user()->name }}</span>
                                </span>
                            @endif

                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="dz-btn-logout" title="Đăng xuất">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <span>Đăng xuất</span>
                                </button>
                            </form>
                        @endguest

                        @if(auth()->check() && auth()->user()->isCustomer())
                            <a href="{{ route('cart.index') }}"
                               class="dz-icon-btn position-relative"
                               title="Giỏ hàng của tôi"
                               aria-label="Giỏ hàng ({{ $cartTotalQuantity ?? 0 }} sản phẩm)">
                                <i class="bi bi-cart3" aria-hidden="true"></i>
                                @if(($cartTotalQuantity ?? 0) > 0)
                                    <span class="dz-cart-badge">{{ $cartTotalQuantity }}</span>
                                @endif
                            </a>
                        @elseif(auth()->guest())
                            <a href="{{ route('login') }}"
                               class="dz-icon-btn"
                               title="Đăng nhập để sử dụng giỏ hàng"
                               aria-label="Đăng nhập để sử dụng giỏ hàng">
                                <i class="bi bi-cart3" aria-hidden="true"></i>
                            </a>
                        @else
                            <button type="button"
                                    class="dz-icon-btn"
                                    disabled
                                    title="Giỏ hàng chỉ dành cho khách hàng"
                                    aria-label="Giỏ hàng chỉ dành cho khách hàng">
                                <i class="bi bi-cart3" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Nhóm phải Mobile (< 992px): Icon tài khoản mở Offcanvas + Icon giỏ hàng -->
                <div class="d-flex d-lg-none align-items-center gap-2 ms-auto">
                    <button type="button"
                            class="dz-icon-btn"
                            data-bs-toggle="offcanvas"
                            data-bs-target="#shopMobileNav"
                            aria-controls="shopMobileNav"
                            aria-label="{{ auth()->check() ? 'Tài khoản của tôi' : 'Đăng nhập hoặc đăng ký' }}"
                            title="{{ auth()->check() ? 'Tài khoản của tôi' : 'Đăng nhập / Đăng ký' }}">
                        <i class="bi {{ auth()->check() ? 'bi-person-check' : 'bi-person' }}"></i>
                    </button>

                    @if(auth()->check() && auth()->user()->isCustomer())
                        <a href="{{ route('cart.index') }}"
                           class="dz-icon-btn position-relative"
                           title="Giỏ hàng của tôi"
                           aria-label="Giỏ hàng ({{ $cartTotalQuantity ?? 0 }} sản phẩm)">
                            <i class="bi bi-cart3" aria-hidden="true"></i>
                            @if(($cartTotalQuantity ?? 0) > 0)
                                <span class="dz-cart-badge">{{ $cartTotalQuantity }}</span>
                            @endif
                        </a>
                    @elseif(auth()->guest())
                        <a href="{{ route('login') }}"
                           class="dz-icon-btn"
                           title="Đăng nhập để sử dụng giỏ hàng"
                           aria-label="Đăng nhập để sử dụng giỏ hàng">
                            <i class="bi bi-cart3" aria-hidden="true"></i>
                        </a>
                    @else
                        <button type="button"
                                class="dz-icon-btn"
                                disabled
                                title="Giỏ hàng chỉ dành cho khách hàng"
                                aria-label="Giỏ hàng chỉ dành cho khách hàng">
                            <i class="bi bi-cart3" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>

            </div>

            <!-- Thanh tìm kiếm hàng riêng trên Mobile (< 992px) -->
            <div class="dz-mobile-search d-lg-none">
                <form method="GET" action="{{ route('shop.products.index') }}" class="dz-search-wrap" role="search">
                    <input type="search"
                           name="q"
                           value="{{ $headerProductQuery }}"
                           maxlength="255"
                           class="dz-search-input"
                           placeholder="Bạn đang tìm sản phẩm gì?"
                           aria-label="Tìm kiếm sản phẩm">
                    <button type="submit" class="dz-search-submit" aria-label="Tìm kiếm">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- OFFCANVAS MENU MOBILE -->
    <div class="offcanvas offcanvas-start dz-offcanvas"
         tabindex="-1"
         id="shopMobileNav"
         aria-labelledby="shopMobileNavLabel">
        <div class="offcanvas-header border-bottom">
            {{-- Logo trong Offcanvas chỉ là nhãn nhận diện (không phải liên kết) để click rơi trúng vùng này
                 khi panel đang trượt không điều hướng ngoài ý muốn. Liên kết "Trang chủ" vẫn có trong menu bên dưới. --}}
            <span class="dz-brand" id="shopMobileNavLabel">
                <img src="{{ asset('images/branding/digizone-logo-horizontal.png') }}"
                     alt="DIGIZONE"
                     class="dz-brand-img-mobile">
            </span>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng menu"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column gap-3">
            <!-- Điều hướng chính -->
            <nav class="d-flex flex-column gap-1" aria-label="Điều hướng di động">
                <a href="{{ route('shop.index') }}"
                   class="dz-offcanvas-link {{ request()->routeIs('shop.index') ? 'is-active' : '' }}">
                    <span><i class="bi bi-house-door me-2"></i>Trang chủ</span>
                </a>
                <a href="{{ route('shop.products.index') }}"
                   class="dz-offcanvas-link {{ request()->routeIs('shop.products.*') ? 'is-active' : '' }}">
                    <span><i class="bi bi-grid me-2"></i>Sản phẩm</span>
                </a>
                <span class="dz-offcanvas-link is-disabled" aria-disabled="true">
                    <span><i class="bi bi-stars me-2"></i>Tư vấn AI</span>
                    <span class="dz-badge-muted">Sắp ra mắt</span>
                </span>
            </nav>

            <hr class="my-1">

            <!-- Tài khoản & Phân quyền theo vai trò -->
            <div class="d-flex flex-column gap-2">
                <div class="small fw-semibold dz-text-muted text-uppercase">Tài khoản</div>

                @guest
                    <a href="{{ route('login') }}" class="dz-btn-primary w-100">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Đăng nhập</span>
                    </a>
                    <a href="{{ route('register') }}" class="dz-btn-secondary w-100">
                        <i class="bi bi-person-plus"></i>
                        <span>Đăng ký tài khoản</span>
                    </a>
                @else
                    <div class="dz-offcanvas-user">
                        <div class="dz-offcanvas-username">{{ auth()->user()->name }}</div>
                        <div class="small dz-text-muted mt-1">
                            @if(auth()->user()->isAdmin())
                                Quản trị viên
                            @elseif(auth()->user()->isEmployee())
                                Nhân viên cửa hàng
                            @else
                                Khách hàng
                            @endif
                        </div>
                    </div>

                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('dashboard') }}" class="dz-btn-primary w-100">
                            <i class="bi bi-speedometer2"></i>
                            <span>Vào trang quản trị</span>
                        </a>
                    @elseif(auth()->user()->isEmployee())
                        <a href="{{ route('products.index') }}" class="dz-btn-primary w-100">
                            <i class="bi bi-box-seam"></i>
                            <span>Quản lý sản phẩm</span>
                        </a>
                    @elseif(auth()->user()->isCustomer())
                        <a href="{{ route('account.profile.edit') }}"
                           class="dz-offcanvas-link {{ request()->routeIs('account.profile.*') ? 'is-active' : '' }}">
                            <span><i class="bi bi-person me-2"></i>Thông tin cá nhân</span>
                        </a>
                        <a href="{{ route('account.addresses.index') }}"
                           class="dz-offcanvas-link {{ request()->routeIs('account.addresses.*') ? 'is-active' : '' }}">
                            <span><i class="bi bi-geo-alt me-2"></i>Địa chỉ giao hàng</span>
                        </a>
                        <a href="{{ route('account.orders.index') }}"
                           class="dz-offcanvas-link {{ request()->routeIs('account.orders.*') ? 'is-active' : '' }}">
                            <span><i class="bi bi-receipt me-2"></i>Đơn hàng của tôi</span>
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="dz-btn-logout w-100">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Đăng xuất</span>
                        </button>
                    </form>
                @endguest
            </div>
        </div>
    </div>

    <!-- NỘI DUNG CHÍNH -->
    <main class="dz-main">
        <div class="dz-container">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show rounded-3 mb-4" role="alert">
                    <i class="bi bi-info-circle me-2"></i>{{ session('info') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- FOOTER DIGIZONE -->
    <footer class="dz-footer">
        <div class="dz-container">
            <div class="row g-4">
                <div class="col-12 col-lg-4">
                    <div class="mb-3">
                        <img src="{{ asset('images/branding/digizone-logo-full.png') }}"
                             alt="DIGIZONE — TECH MADE SIMPLE"
                             class="dz-footer-logo">
                    </div>
                    <p class="dz-footer-item mb-0" style="max-width: 340px;">
                        Cửa hàng bán lẻ thiết bị công nghệ chính hãng với trải nghiệm lựa chọn đơn giản và trợ lý tư vấn AI tích hợp.
                    </p>
                </div>

                <div class="col-6 col-md-4 col-lg-3">
                    <h2 class="dz-footer-heading">Danh mục sản phẩm</h2>
                    <ul class="dz-footer-list">
                        <li class="dz-footer-item">Điện thoại</li>
                        <li class="dz-footer-item">Laptop</li>
                        <li class="dz-footer-item">Máy tính bảng</li>
                        <li class="dz-footer-item">Tai nghe</li>
                        <li class="dz-footer-item">Phụ kiện</li>
                    </ul>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <h2 class="dz-footer-heading">Tài khoản &amp; Đơn hàng</h2>
                    <ul class="dz-footer-list">
                        <li class="dz-footer-item">Tài khoản của tôi</li>
                        <li class="dz-footer-item">Theo dõi đơn hàng</li>
                        <li class="dz-footer-item">Giỏ hàng</li>
                        <li class="dz-footer-item">Tư vấn cùng AI</li>
                    </ul>
                </div>

                <div class="col-12 col-md-4 col-lg-3">
                    <h2 class="dz-footer-heading">Chính sách</h2>
                    <ul class="dz-footer-list">
                        <li class="dz-footer-item">Chính sách mua hàng</li>
                        <li class="dz-footer-item">Chính sách đổi trả</li>
                        <li class="dz-footer-item">Chính sách bảo mật</li>
                    </ul>
                </div>
            </div>

            <div class="dz-footer-bottom">
                <span>&copy; 2026 DIGIZONE. Bảo lưu mọi quyền.</span>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
