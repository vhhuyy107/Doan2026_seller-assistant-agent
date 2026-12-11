<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Quản trị') - DIGIZONE</title>
    <link rel="icon" type="image/png" href="{{ asset('images/branding/digizone-favicon.png') }}">
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 250px;
            --sidebar-bg: #1e293b;
            --sidebar-color: #cbd5e1;
            --sidebar-hover-bg: #334155;
            --sidebar-active-bg: #2563eb;
            --topbar-height: 60px;
        }

        body {
            background-color: #f8fafc;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            min-height: 100vh;
        }

        /* Sidebar trên Desktop */
        .app-sidebar {
            width: var(--sidebar-width);
            background-color: var(--sidebar-bg);
            color: var(--sidebar-color);
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 1000;
            overflow-y: auto;
            transition: all 0.3s ease;
        }

        .sidebar-brand {
            height: var(--topbar-height);
            display: flex;
            align-items: center;
            padding: 0 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            color: #ffffff;
            font-weight: 700;
            font-size: 1.05rem;
            text-decoration: none;
        }

        .sidebar-nav {
            padding: 1rem 0.75rem;
        }

        .nav-section-header {
            font-size: 0.72rem;
            text-transform: uppercase;
            font-weight: 700;
            color: #64748b;
            padding: 0.5rem 0.75rem 0.25rem;
            letter-spacing: 0.05em;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 0.65rem 0.85rem;
            color: var(--sidebar-color);
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 0.25rem;
            font-size: 0.92rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .sidebar-link i {
            font-size: 1.15rem;
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }

        .sidebar-link:hover {
            background-color: var(--sidebar-hover-bg);
            color: #ffffff;
        }

        .sidebar-link.active {
            background-color: var(--sidebar-active-bg);
            color: #ffffff;
            font-weight: 600;
        }

        /* Header / Topbar */
        .app-topbar {
            height: var(--topbar-height);
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 900;
            padding: 0 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Wrapper nội dung chính */
        .app-main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: calc(100vh - var(--topbar-height));
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .app-content {
            padding: 1.5rem;
            flex: 1;
        }

        .app-footer {
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 0.75rem 1.5rem;
            font-size: 0.82rem;
            color: #64748b;
        }

        /* Responsive cho thiết bị di động (< 992px) */
        @media (max-width: 991.98px) {
            .app-sidebar {
                display: none;
            }
            .app-main-wrapper {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

<!-- 1. SIDEBAR TRÊN MÀN HÌNH LỚN (DESKTOP) -->
<aside class="app-sidebar">
    <a href="{{ route('home') }}" class="sidebar-brand">
        <span class="bg-white rounded-2 d-inline-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px; padding: 3px;">
            <img src="{{ asset('images/branding/digizone-favicon.png') }}" alt="DIGIZONE" style="width: 100%; height: 100%; object-fit: contain;">
        </span>
        <span class="tracking-wide">DIGIZONE</span>
    </a>

    <div class="sidebar-nav">
        <!-- Khối Menu dành riêng cho ADMIN -->
        @if(auth()->user()->isAdmin())
            <div class="nav-section-header">Quản trị hệ thống</div>
            
            <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('categories.index') }}" class="sidebar-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags"></i>
                <span>Danh mục</span>
            </a>
        @endif

        <!-- Khối Menu dành cho cả ADMIN & EMPLOYEE -->
        <div class="nav-section-header">Nghiệp vụ sản phẩm</div>

        <a href="{{ route('products.index') }}" class="sidebar-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam"></i>
            <span>Sản phẩm</span>
        </a>

        <a href="{{ route('reviews.index') }}" class="sidebar-link {{ request()->routeIs('reviews.*') ? 'active' : '' }}">
            <i class="bi bi-chat-heart"></i>
            <span>Đánh giá</span>
        </a>

        <!-- Menu AI Đề xuất giá: Chỉ dành cho ADMIN -->
        @if(auth()->user()->isAdmin())
            <div class="nav-section-header">Trợ lý AI</div>

            <a href="{{ route('pricing.index') }}" class="sidebar-link {{ request()->routeIs('pricing.*') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i>
                <span>AI đề xuất giá</span>
            </a>
        @endif
    </div>
</aside>

<!-- 2. OFFCANVAS SIDEBAR CHO MÀN HÌNH NHỎ (MOBILE / TABLET) -->
<div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel" style="width: 270px; background-color: var(--sidebar-bg) !important;">
    <div class="offcanvas-header border-bottom border-secondary">
        <h5 class="offcanvas-title d-flex align-items-center" id="mobileSidebarLabel">
            <span class="bg-white rounded-2 d-inline-flex align-items-center justify-content-center me-2" style="width: 28px; height: 28px; padding: 3px;">
                <img src="{{ asset('images/branding/digizone-favicon.png') }}" alt="DIGIZONE" style="width: 100%; height: 100%; object-fit: contain;">
            </span>
            <span class="fw-bold">DIGIZONE</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-3">
        @if(auth()->user()->isAdmin())
            <div class="nav-section-header">Quản trị hệ thống</div>
            <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="{{ route('categories.index') }}" class="sidebar-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags"></i> Danh mục
            </a>
        @endif

        <div class="nav-section-header">Nghiệp vụ sản phẩm</div>
        <a href="{{ route('products.index') }}" class="sidebar-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam"></i> Sản phẩm
        </a>
        <a href="{{ route('reviews.index') }}" class="sidebar-link {{ request()->routeIs('reviews.*') ? 'active' : '' }}">
            <i class="bi bi-chat-heart"></i> Đánh giá
        </a>

        @if(auth()->user()->isAdmin())
            <div class="nav-section-header">Trợ lý AI</div>
            <a href="{{ route('pricing.index') }}" class="sidebar-link {{ request()->routeIs('pricing.*') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i> AI đề xuất giá
            </a>
        @endif
    </div>
</div>

<!-- 3. KHU VỰC CHÍNH BÊN PHẢI -->
<div class="app-main-wrapper">
    <!-- Topbar Header -->
    <header class="app-topbar">
        <!-- Nút mở menu trên mobile -->
        <button class="btn btn-outline-secondary d-lg-none btn-sm me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar">
            <i class="bi bi-list fs-5"></i>
        </button>

        <!-- Tiêu đề trang động -->
        <div class="fw-bold text-dark fs-5">
            @yield('page_title', 'Hệ thống Quản lý')
        </div>

        <!-- Thông tin tài khoản & Nút Đăng xuất -->
        <div class="d-flex align-items-center gap-3">
            <div class="text-end d-none d-sm-block">
                <div class="fw-semibold text-dark lh-1 mb-1">{{ auth()->user()->name }}</div>
                <div>
                    @if(auth()->user()->isAdmin())
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.72rem;">ADMIN</span>
                    @elseif(auth()->user()->isEmployee())
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.72rem;">EMPLOYEE</span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.72rem;">{{ strtoupper(auth()->user()->role) }}</span>
                    @endif
                </div>
            </div>

            <!-- Avatar chữ cái viết tắt -->
            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 36px; height: 36px; font-size: 0.9rem;">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>

            <!-- Form Đăng xuất -->
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1" title="Đăng xuất khỏi hệ thống">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-md-inline">Đăng xuất</span>
                </button>
            </form>
        </div>
    </header>

    <!-- Nội dung chính được nạp vào đây -->
    <main class="app-content">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="app-footer text-center">
        <span>&copy; 2026 <strong>DIGIZONE</strong> - Hệ thống quản lý thiết bị công nghệ &amp; phụ kiện tích hợp AI</span>
    </footer>
</div>

<!-- Bootstrap 5 JS Bundle CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
