<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - DIGIZONE</title>
    <link rel="icon" type="image/png" href="{{ asset('images/branding/digizone-favicon.png') }}">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
        }
        .login-card {
            max-width: 420px;
            width: 100%;
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-4">

<div class="card login-card p-4">
    <div class="card-body">
        <!-- Logo / Tiêu đề -->
        <div class="text-center mb-4">
            <a href="{{ route('shop.index') }}" class="d-inline-block mb-2" aria-label="DIGIZONE">
                <img src="{{ asset('images/branding/digizone-logo-full.png') }}"
                     alt="DIGIZONE — TECH MADE SIMPLE"
                     style="height: 46px; width: auto; max-width: 100%;">
            </a>
            <p class="text-muted small mb-0">Hệ thống quản lý &amp; cửa hàng thiết bị công nghệ</p>
        </div>

        <!-- Thông báo đăng xuất thành công nếu có -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Thông báo lỗi phiên đăng nhập (VD: tài khoản bị khóa) -->
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Form Đăng nhập -->
        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <!-- Ô nhập Email -->
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold">Địa chỉ Email</label>
                <input type="email" 
                       class="form-control @error('email') is-invalid @enderror" 
                       id="email" 
                       name="email" 
                       value="{{ old('email') }}" 
                       placeholder="name@example.com"
                       required 
                       autofocus>
                @error('email')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <!-- Ô nhập Mật khẩu -->
            <div class="mb-3">
                <label for="password" class="form-label fw-semibold">Mật khẩu</label>
                <input type="password" 
                       class="form-control @error('password') is-invalid @enderror" 
                       id="password" 
                       name="password" 
                       placeholder="••••••••"
                       required>
                @error('password')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <!-- Ghi nhớ đăng nhập -->
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                <label class="form-check-label text-muted small" for="remember">Ghi nhớ đăng nhập</label>
            </div>

            <!-- Nút bấm Đăng nhập -->
            <div class="d-grid gap-2 mb-3">
                <button type="submit" class="btn btn-primary py-2 fw-semibold">
                    Đăng nhập
                </button>
            </div>
        </form>

        <div class="text-center small text-muted mt-3">
            Chưa có tài khoản?
            <a href="{{ route('register') }}" class="text-decoration-none fw-semibold">Đăng ký</a>
        </div>

        <!-- Khối hiển thị thông tin tài khoản demo tiện lợi khi test -->
        <div class="mt-4 pt-3 border-top text-center text-muted small">
            <p class="fw-semibold mb-1">Tài khoản demo sẵn có:</p>
            <div class="bg-light p-2 rounded text-start" style="font-size: 0.82rem;">
                <div><strong>Admin:</strong> <code>admin@example.com</code> | <code>Demo@1234</code></div>
                <div><strong>Employee:</strong> <code>employee@example.com</code> | <code>Demo@1234</code></div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
