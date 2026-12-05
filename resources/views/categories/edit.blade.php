@extends('layouts.app')

@section('title', 'Chỉnh sửa: ' . $category->name)
@section('page_title', 'Chỉnh sửa Danh mục')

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
                    <i class="bi bi-pencil text-warning me-2"></i>Chỉnh sửa: {{ $category->name }}
                </h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('categories.update', $category) }}" novalidate>
                    @csrf
                    @method('PUT')

                    {{-- Slug hiện tại (chỉ hiển thị, không cho sửa trực tiếp) --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-muted small">Slug hiện tại</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-link-45deg"></i></span>
                            <input type="text" class="form-control bg-light text-muted" value="{{ $category->slug }}" readonly>
                        </div>
                        <div class="form-text">Slug sẽ được tạo lại tự động nếu bạn đổi tên.</div>
                    </div>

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
                            value="{{ old('name', $category->name) }}"
                            placeholder="Tên danh mục..."
                            maxlength="255"
                            autofocus
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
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
                            maxlength="1000"
                        >{{ old('description', $category->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Nút hành động --}}
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning text-dark">
                            <i class="bi bi-check-circle me-1"></i>Cập nhật
                        </button>
                        <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Hủy</a>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection
