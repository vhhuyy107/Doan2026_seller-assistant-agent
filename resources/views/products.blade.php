@extends('layouts.app')

@section('title', 'Quản lý Sản phẩm')
@section('page_title', 'Danh sách sản phẩm & Thông số')

@section('content')
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center py-5">
        <div class="mb-3">
            <i class="bi bi-box-seam text-warning" style="font-size: 3.5rem;"></i>
        </div>
        <h4 class="fw-bold text-dark">Chức năng Quản lý Sản phẩm đang phát triển</h4>
        <p class="text-muted mx-auto" style="max-width: 540px;">
            Module CRUD sản phẩm, thông số kỹ thuật và tích hợp AI tạo mô tả sẽ được triển khai chi tiết ở Tuần 2 & Tuần 3.
        </p>
        <div class="d-inline-flex align-items-center gap-2 px-3 py-2 bg-light rounded-pill border text-muted small">
            <i class="bi bi-people text-primary"></i>
            <span>Phân quyền: Cả <strong>Admin</strong> và <strong>Employee</strong> đều có quyền truy cập module này.</span>
        </div>
    </div>
</div>
@endsection
