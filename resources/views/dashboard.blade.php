@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Bảng điều khiển (Dashboard)')

@section('content')
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center py-5">
        <div class="mb-3">
            <i class="bi bi-speedometer2 text-primary" style="font-size: 3.5rem;"></i>
        </div>
        <h4 class="fw-bold text-dark">Chức năng Dashboard đang được xây dựng</h4>
        <p class="text-muted mx-auto" style="max-width: 540px;">
            Trang thống kê số liệu tổng quan sẽ được triển khai theo kế hoạch ở các task tiếp theo (Tuần 4). Hiện tại cấu trúc giao diện và phân quyền đã sẵn sàng.
        </p>
        <div class="d-inline-flex align-items-center gap-2 px-3 py-2 bg-light rounded-pill border text-muted small">
            <i class="bi bi-info-circle text-primary"></i>
            <span>Chỉ tài khoản vai trò <strong>Admin</strong> mới có quyền truy cập trang này.</span>
        </div>
    </div>
</div>
@endsection
