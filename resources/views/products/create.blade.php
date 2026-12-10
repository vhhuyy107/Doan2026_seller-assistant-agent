@extends('layouts.app')

@section('title', 'Thêm Sản phẩm')
@section('page_title', 'Thêm Sản phẩm')

@section('content')
<div class="mb-4">
    <a href="{{ route('products.index') }}" class="text-decoration-none text-muted small">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
    </a>
</div>

<div class="row">
    <div class="col-12 col-xl-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="mb-0 fw-bold">
                    <i class="bi bi-plus-circle text-primary me-2"></i>Thêm sản phẩm mới
                </h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    <div class="row g-4">
                        {{-- Tên sản phẩm --}}
                        <div class="col-12">
                            <label for="name" class="form-label fw-semibold">
                                Tên sản phẩm <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="name" name="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}"
                                   placeholder="Ví dụ: iPhone 16 Pro Max 256GB"
                                   maxlength="255" autofocus>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Slug URL sẽ được tạo tự động từ tên.</div>
                        </div>

                        {{-- Danh mục --}}
                        <div class="col-12 col-md-6">
                            <label for="category_id" class="form-label fw-semibold">
                                Danh mục <span class="text-danger">*</span>
                            </label>
                            <select id="category_id" name="category_id"
                                    class="form-select @error('category_id') is-invalid @enderror">
                                <option value="">— Chọn danh mục —</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}"
                                        {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Trạng thái --}}
                        <div class="col-12 col-md-6">
                            <label for="status" class="form-label fw-semibold">
                                Trạng thái <span class="text-danger">*</span>
                            </label>
                            <select id="status" name="status"
                                    class="form-select @error('status') is-invalid @enderror">
                                <option value="active"  {{ old('status', 'active') === 'active'   ? 'selected' : '' }}>
                                    Đang kinh doanh
                                </option>
                                <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>
                                    Ngừng kinh doanh
                                </option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Giá bán --}}
                        <div class="col-12 col-md-6">
                            <label for="price" class="form-label fw-semibold">
                                Giá bán (₫) <span class="text-danger">*</span>
                            </label>
                            <input type="number" id="price" name="price"
                                   class="form-control @error('price') is-invalid @enderror"
                                   value="{{ old('price') }}"
                                   placeholder="0" min="0" step="1000">
                            @error('price')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Giá vốn --}}
                        <div class="col-12 col-md-6">
                            <label for="cost_price" class="form-label fw-semibold">
                                Giá vốn (₫) <span class="text-muted fw-normal">(không bắt buộc)</span>
                            </label>
                            <input type="number" id="cost_price" name="cost_price"
                                   class="form-control @error('cost_price') is-invalid @enderror"
                                   value="{{ old('cost_price') }}"
                                   placeholder="0" min="0" step="1000">
                            @error('cost_price')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Số lượng tồn kho --}}
                        <div class="col-12 col-md-6">
                            <label for="stock_quantity" class="form-label fw-semibold">
                                Số lượng tồn kho <span class="text-danger">*</span>
                            </label>
                            <input type="number" id="stock_quantity" name="stock_quantity"
                                   class="form-control @error('stock_quantity') is-invalid @enderror"
                                   value="{{ is_array(old('stock_quantity')) ? '0' : old('stock_quantity', 0) }}"
                                   min="0" step="1" max="2147483647">
                            @error('stock_quantity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Nhập số nguyên không âm (0 = hết hàng).</div>
                        </div>

                        {{-- Hình ảnh --}}
                        <div class="col-12">
                            <label for="image" class="form-label fw-semibold">
                                Hình ảnh sản phẩm <span class="text-muted fw-normal">(không bắt buộc)</span>
                            </label>
                            <input type="file" id="image" name="image"
                                   class="form-control @error('image') is-invalid @enderror"
                                   accept=".jpg,.jpeg,.png,.webp">
                            @error('image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Chấp nhận: JPG, JPEG, PNG, WEBP. Tối đa 2MB.</div>
                        </div>

                        {{-- Mô tả --}}
                        <div class="col-12">
                            <label for="description" class="form-label fw-semibold">
                                Mô tả <span class="text-muted fw-normal">(không bắt buộc)</span>
                            </label>
                            <textarea id="description" name="description"
                                      class="form-control @error('description') is-invalid @enderror"
                                      rows="4"
                                      placeholder="Mô tả ngắn về sản phẩm...">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Nút hành động --}}
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i>Lưu sản phẩm
                            </button>
                            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Hủy</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
