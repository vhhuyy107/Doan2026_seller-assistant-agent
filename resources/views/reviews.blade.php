@extends('layouts.app')

@section('title', 'Quản lý Đánh giá')
@section('page_title', 'Đánh giá sản phẩm & Phản hồi AI')

@section('content')
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center py-5">
        <div class="mb-3">
            <i class="bi bi-chat-heart text-info" style="font-size: 3.5rem;"></i>
        </div>
        <h4 class="fw-bold text-dark">Chức năng Quản lý Đánh giá đang phát triển</h4>
        <p class="text-muted mx-auto" style="max-width: 540px;">
            Module quản lý đánh giá khách hàng, phân loại cảm xúc (sentiment) và gợi ý phản hồi AI sẽ được triển khai ở Tuần 4.
        </p>
        <div class="d-inline-flex align-items-center gap-2 px-3 py-2 bg-light rounded-pill border text-muted small">
            <i class="bi bi-people text-primary"></i>
            <span>Phân quyền: Cả <strong>Admin</strong> và <strong>Employee</strong> đều có quyền quản lý đánh giá.</span>
        </div>
    </div>
</div>
@endsection
