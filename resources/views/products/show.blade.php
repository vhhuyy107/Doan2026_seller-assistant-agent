@extends('layouts.app')

@section('title', 'Chi tiết: ' . $product->name)
@section('page_title', 'Chi tiết Sản phẩm')

@section('content')
<div class="mb-4 d-flex gap-2 align-items-center">
    <a href="{{ route('products.index') }}" class="text-decoration-none text-muted small">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
    </a>
    <span class="text-muted small">|</span>
    <a href="{{ route('products.edit', $product) }}" class="text-decoration-none small">
        <i class="bi bi-pencil me-1"></i>Chỉnh sửa
    </a>
</div>

<div class="row g-4">
    {{-- Ảnh sản phẩm --}}
    <div class="col-12 col-md-4 col-lg-3">
        @if($product->image_url)
            <div class="card shadow-sm border-0 text-center p-3">
                <img src="{{ $product->image_url }}"
                     alt="{{ $product->name }}"
                     class="img-fluid rounded border shadow-sm mx-auto"
                     style="max-height:260px;object-fit:contain;background-color:#fff;">
            </div>
        @else
            <div class="card shadow-sm border-0 text-center p-4">
                <div class="rounded bg-light border d-flex flex-column align-items-center justify-content-center mx-auto p-4"
                     style="width:100%;min-height:200px;">
                    <i class="bi bi-image text-secondary fs-1 mb-2 opacity-50"></i>
                    <span class="text-muted small fw-medium">Chưa có hình ảnh</span>
                </div>
            </div>
        @endif
    </div>

    {{-- Thông tin chi tiết --}}
    <div class="col-12 col-md-8 col-lg-9">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">{{ $product->name }}</h5>
                @if($product->status === 'active')
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-check-circle me-1"></i>Đang kinh doanh
                    </span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                        <i class="bi bi-pause-circle me-1"></i>Ngừng kinh doanh
                    </span>
                @endif
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted fw-normal">Danh mục</dt>
                    <dd class="col-sm-8">{{ $product->category?->name ?? '—' }}</dd>

                    <dt class="col-sm-4 text-muted fw-normal">Giá bán</dt>
                    <dd class="col-sm-8 fw-bold text-success fs-5">
                        {{ number_format($product->price, 0, ',', '.') }}₫
                    </dd>

                    <dt class="col-sm-4 text-muted fw-normal">Giá vốn</dt>
                    <dd class="col-sm-8">
                        @if($product->cost_price)
                            {{ number_format($product->cost_price, 0, ',', '.') }}₫
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted fw-normal">Slug</dt>
                    <dd class="col-sm-8"><code>{{ $product->slug }}</code></dd>

                    <dt class="col-sm-4 text-muted fw-normal">Mô tả</dt>
                    <dd class="col-sm-8">
                        {{ $product->description ?: '—' }}
                    </dd>

                    <dt class="col-sm-4 text-muted fw-normal">Ngày tạo</dt>
                    <dd class="col-sm-8">{{ $product->created_at->format('d/m/Y H:i') }}</dd>

                    <dt class="col-sm-4 text-muted fw-normal">Cập nhật lần cuối</dt>
                    <dd class="col-sm-8">{{ $product->updated_at->format('d/m/Y H:i') }}</dd>
                </dl>
            </div>
            <div class="card-footer bg-white border-top d-flex gap-2">
                <a href="{{ route('products.edit', $product) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i>Chỉnh sửa
                </a>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">
                    Quay lại
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
