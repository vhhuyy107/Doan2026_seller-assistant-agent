@extends('layouts.app')

@section('title', 'Quản lý Danh mục')
@section('page_title', 'Danh mục sản phẩm')

@section('content')
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center py-5">
        <div class="mb-3">
            <i class="bi bi-tags text-success" style="font-size: 3.5rem;"></i>
        </div>
        <h4 class="fw-bold text-dark">Chức năng Quản lý Danh mục đang phát triển</h4>
        <p class="text-muted mx-auto" style="max-width: 540px;">
            Module CRUD danh mục sản phẩm sẽ được triển khai theo kế hoạch ở Tuần 2.
        </p>
        <div class="d-inline-flex align-items-center gap-2 px-3 py-2 bg-light rounded-pill border text-muted small">
            <i class="bi bi-shield-lock text-danger"></i>
            <span>Khu vực giới hạn: Chỉ tài khoản <strong>Admin</strong> có quyền truy cập.</span>
        </div>
    </div>
</div>
@endsection
