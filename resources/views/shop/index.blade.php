<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Assistant Agent</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold text-primary d-flex align-items-center gap-2" href="{{ route('shop.index') }}">
            <i class="bi bi-shop"></i>
            <span>Seller Assistant Agent</span>
        </a>

        <div class="d-flex align-items-center gap-3">
            @auth
                <span class="text-muted small">
                    Xin chào, <strong class="text-dark">{{ auth()->user()->name }}</strong>
                </span>

                @if(auth()->user()->isAdmin() || auth()->user()->isEmployee())
                    <a href="{{ route('home') }}" class="btn btn-outline-primary btn-sm">
                        Trang quản trị
                    </a>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        Đăng xuất
                    </button>
                </form>
            @else
                <a href="{{ route('register') }}" class="btn btn-outline-primary btn-sm">
                    Đăng ký
                </a>
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm">
                    Đăng nhập
                </a>
            @endauth
        </div>
    </div>
</nav>

<main class="container my-auto py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm text-center p-4">
                <div class="card-body py-4">
                    <i class="bi bi-bag-check text-primary fs-1 mb-3 d-block"></i>
                    <h3 class="fw-bold mb-2">Chào mừng đến cửa hàng</h3>
                    <p class="text-muted mb-4">
                        Seller Assistant Agent – Cửa hàng thiết bị công nghệ và phụ kiện.
                    </p>

                    @auth
                        <div class="alert alert-light border small mb-0">
                            Đang đăng nhập với tài khoản: <strong>{{ auth()->user()->name }}</strong>
                        </div>
                    @else
                        <div class="d-flex justify-content-center gap-2">
                            <a href="{{ route('login') }}" class="btn btn-primary">
                                Đăng nhập tài khoản
                            </a>
                            <a href="{{ route('register') }}" class="btn btn-outline-primary">
                                Đăng ký
                            </a>
                        </div>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="bg-white border-top py-3 text-center text-muted small">
    &copy; 2026 Seller Assistant Agent
</footer>

<!-- Bootstrap 5 JS Bundle CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
