<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang chủ tạm thời - DIGIZONE</title>
    <link rel="icon" type="image/png" href="{{ asset('images/branding/digizone-favicon.png') }}">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .main-card {
            max-width: 600px;
            width: 100%;
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-4">

<div class="card main-card p-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
            <div>
                <h4 class="fw-bold text-primary mb-1">DIGIZONE</h4>
                <span class="badge bg-success">Đã xác thực phiên đăng nhập</span>
            </div>
            <!-- Form Đăng xuất -->
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    Đăng xuất
                </button>
            </form>
        </div>

        <div class="alert alert-info py-2 small mb-4">
            Đây là trang hiển thị sau đăng nhập (dành cho việc kiểm tra phiên đăng nhập và thông tin tài khoản).
        </div>

        <!-- Khối thử nghiệm phân quyền RoleMiddleware -->
        <div class="card bg-light border-0 mb-4">
            <div class="card-body">
                <h6 class="fw-bold mb-2 text-dark">Kiểm tra phân quyền (RoleMiddleware Test):</h6>
                <p class="small text-muted mb-3">Nhấp vào các liên kết dưới đây để kiểm tra quyền truy cập của tài khoản hiện tại:</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.test') }}" class="btn btn-outline-danger btn-sm">
                        Truy cập /admin/test (Chỉ Admin)
                    </a>
                    <a href="{{ route('staff.test') }}" class="btn btn-outline-primary btn-sm">
                        Truy cập /staff/test (Admin & Employee)
                    </a>
                </div>
            </div>
        </div>

        <h5 class="fw-bold mb-3">Thông tin tài khoản hiện tại:</h5>
        
        <table class="table table-bordered mb-4">
            <tbody>
                <tr>
                    <th scope="row" class="bg-light" style="width: 35%;">Họ và tên</th>
                    <td class="fw-semibold">{{ auth()->user()->name }}</td>
                </tr>
                <tr>
                    <th scope="row" class="bg-light">Địa chỉ Email</th>
                    <td>{{ auth()->user()->email }}</td>
                </tr>
                <tr>
                    <th scope="row" class="bg-light">Vai trò (Role)</th>
                    <td>
                        @if(auth()->user()->role === 'admin')
                            <span class="badge bg-danger text-uppercase px-2 py-1">Admin (Quản trị viên)</span>
                        @elseif(auth()->user()->role === 'employee')
                            <span class="badge bg-primary text-uppercase px-2 py-1">Employee (Nhân viên)</span>
                        @else
                            <span class="badge bg-secondary text-uppercase px-2 py-1">{{ auth()->user()->role }}</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th scope="row" class="bg-light">Mã ID</th>
                    <td>#{{ auth()->user()->id }}</td>
                </tr>
            </tbody>
        </table>

        <div class="text-muted small">
            <em>Lưu ý: Các module Dashboard, Sidebar, CRUD và phân quyền chi tiết sẽ được xây dựng ở các task tiếp theo theo đúng kế hoạch.</em>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
