@extends('layouts.app')

@section('title', 'Thêm Danh mục')
@section('page_title', 'Thêm Danh mục')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">

        <div class="mb-4">
            <a href="{{ route('categories.index') }}" class="text-decoration-none text-muted small">
                <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
            </a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="mb-0 fw-bold">
                    <i class="bi bi-plus-circle text-primary me-2"></i>Thêm danh mục mới
                </h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('categories.store') }}" novalidate>
                    @csrf

                    {{-- Tên danh mục --}}
                    <div class="mb-4">
                        <label for="name" class="form-label fw-semibold">
                            Tên danh mục <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name') }}"
                            placeholder="Ví dụ: Điện thoại, Laptop, Phụ kiện..."
                            maxlength="255"
                            autofocus
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Tối đa 255 ký tự. Slug sẽ được tạo tự động từ tên.</div>
                    </div>

                    {{-- Mô tả --}}
                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold">
                            Mô tả <span class="text-muted fw-normal">(không bắt buộc)</span>
                        </label>
                        <textarea
                            id="description"
                            name="description"
                            class="form-control @error('description') is-invalid @enderror"
                            rows="4"
                            placeholder="Mô tả ngắn về danh mục này..."
                            maxlength="1000"
                        >{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Nút hành động --}}
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-1"></i>Lưu danh mục
                        </button>
                        <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Hủy</a>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection
