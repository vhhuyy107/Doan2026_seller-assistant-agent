@extends('layouts.app')

@section('title', 'Thêm thông số - ' . $product->name)
@section('page_title', 'Thêm thông số kỹ thuật')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">

        <div class="mb-4">
            <a href="{{ route('products.show', $product) }}" class="text-decoration-none text-muted small">
                <i class="bi bi-arrow-left me-1"></i>Quay lại chi tiết sản phẩm
            </a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="mb-1 fw-bold">
                    <i class="bi bi-plus-circle text-primary me-2"></i>Thêm thông số kỹ thuật
                </h5>
                <div class="text-muted small">Sản phẩm: <strong>{{ $product->name }}</strong></div>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('products.specifications.store', $product) }}" novalidate>
                    @csrf

                    {{-- Tên thông số --}}
                    <div class="mb-4">
                        <label for="key" class="form-label fw-semibold">
                            Tên thông số <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="key"
                            name="key"
                            class="form-control @error('key') is-invalid @enderror"
                            value="{{ is_array(old('key')) ? '' : old('key') }}"
                            placeholder="Ví dụ: RAM, CPU, Màn hình, Dung lượng pin..."
                            maxlength="255"
                            autofocus
                        >
                        @error('key')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Tối đa 255 ký tự. Không trùng tên thông số trong cùng sản phẩm.</div>
                    </div>

                    {{-- Giá trị thông số --}}
                    <div class="mb-4">
                        <label for="value" class="form-label fw-semibold">
                            Giá trị thông số <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="value"
                            name="value"
                            class="form-control @error('value') is-invalid @enderror"
                            value="{{ is_array(old('value')) ? '' : old('value') }}"
                            placeholder="Ví dụ: 8GB, Apple A17 Pro, 6.1 inch OLED..."
                            maxlength="255"
                        >
                        @error('value')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Tối đa 255 ký tự.</div>
                    </div>

                    {{-- Nút hành động --}}
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-1"></i>Lưu thông số
                        </button>
                        <a href="{{ route('products.show', $product) }}" class="btn btn-outline-secondary">Hủy</a>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection
