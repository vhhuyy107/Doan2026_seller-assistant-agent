<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - DIGIZONE</title>
    <link rel="icon" type="image/png" href="{{ asset('images/branding/digizone-favicon.png') }}">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
        }
        .register-card {
            max-width: 460px;
            width: 100%;
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-4">

<div class="card register-card p-4">
    <div class="card-body">
        <!-- Logo / Tiêu đề -->
        <div class="text-center mb-4">
            <a href="{{ route('shop.index') }}" class="d-inline-block mb-2" aria-label="DIGIZONE">
                <img src="{{ asset('images/branding/digizone-logo-full.png') }}"
                     alt="DIGIZONE — TECH MADE SIMPLE"
                     style="height: 46px; width: auto; max-width: 100%;">
            </a>
            <p class="text-muted small mb-0">Đăng ký tài khoản khách hàng</p>
        </div>

        <!-- Form Đăng ký -->
        <form method="POST" action="{{ route('register.store') }}" novalidate>
            @csrf

            <!-- Họ và tên -->
            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">Họ và tên</label>
                <input type="text"
                       class="form-control @error('name') is-invalid @enderror"
                       id="name"
                       name="name"
                       value="{{ is_string(old('name')) ? old('name') : '' }}"
                       placeholder="Nguyễn Văn A"
                       maxlength="255"
                       required
                       autofocus>
                @error('name')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <!-- Địa chỉ Email -->
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold">Địa chỉ Email</label>
                <input type="email"
                       class="form-control @error('email') is-invalid @enderror"
                       id="email"
                       name="email"
                       value="{{ is_string(old('email')) ? old('email') : '' }}"
                       placeholder="name@example.com"
                       maxlength="255"
                       required>
                @error('email')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <!-- Số điện thoại -->
            <div class="mb-3">
                <label for="phone" class="form-label fw-semibold">Số điện thoại</label>
                <input type="text"
                       class="form-control @error('phone') is-invalid @enderror"
                       id="phone"
                       name="phone"
                       value="{{ is_string(old('phone')) ? old('phone') : '' }}"
                       placeholder="0901234567"
                       maxlength="20"
                       required>
                @error('phone')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <!-- Mật khẩu -->
            <div class="mb-3">
                <label for="password" class="form-label fw-semibold">Mật khẩu</label>
                <input type="password"
                       class="form-control @error('password') is-invalid @enderror"
                       id="password"
                       name="password"
                       placeholder="Ít nhất 8 ký tự"
                       required>
                @error('password')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <!-- Xác nhận mật khẩu -->
            <div class="mb-4">
                <label for="password_confirmation" class="form-label fw-semibold">Xác nhận mật khẩu</label>
                <input type="password"
                       class="form-control"
                       id="password_confirmation"
                       name="password_confirmation"
                       placeholder="Nhập lại mật khẩu"
                       required>
            </div>

            <!-- Nút Đăng ký -->
            <div class="d-grid gap-2 mb-3">
                <button type="submit" class="btn btn-primary py-2 fw-semibold">
                    Đăng ký
                </button>
            </div>
        </form>

        <div class="text-center small text-muted mt-3">
            Đã có tài khoản?
            <a href="{{ route('login') }}" class="text-decoration-none fw-semibold">Đăng nhập</a>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
