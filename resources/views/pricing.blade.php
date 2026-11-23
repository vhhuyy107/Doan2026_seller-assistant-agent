@extends('layouts.app')

@section('title', 'AI Đề xuất giá')
@section('page_title', 'Trợ lý AI Đề xuất giá & Khuyến mãi')

@section('content')
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center py-5">
        <div class="mb-3">
            <i class="bi bi-cash-coin text-danger" style="font-size: 3.5rem;"></i>
        </div>
        <h4 class="fw-bold text-dark">Chức năng AI Đề xuất giá đang phát triển</h4>
        <p class="text-muted mx-auto" style="max-width: 540px;">
            Module AI phân tích thông số, giá vốn và đề xuất chiến lược giá/khuyến mãi sẽ được triển khai ở Tuần 3.
        </p>
        <div class="d-inline-flex align-items-center gap-2 px-3 py-2 bg-light rounded-pill border text-muted small">
            <i class="bi bi-shield-lock text-danger"></i>
            <span>Khu vực giới hạn: Chỉ tài khoản <strong>Admin</strong> có quyền sử dụng tính năng này.</span>
        </div>
    </div>
</div>
@endsection
