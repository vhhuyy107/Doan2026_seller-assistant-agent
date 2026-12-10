@extends('layouts.app')

@section('title', 'Chỉnh sửa: ' . $product->name)
@section('page_title', 'Chỉnh sửa Sản phẩm')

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
                    <i class="bi bi-pencil text-warning me-2"></i>Chỉnh sửa: {{ $product->name }}
                </h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('products.update', $product) }}"
                      enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="row g-4">
                        {{-- Tên sản phẩm --}}
                        <div class="col-12">
                            <label for="name" class="form-label fw-semibold">
                                Tên sản phẩm <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="name" name="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $product->name) }}"
                                   maxlength="255" autofocus>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Slug hiện tại: <code>{{ $product->slug }}</code>
                                — sẽ được tạo lại tự động nếu đổi tên.
                            </div>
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
                                        {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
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
                                <option value="active"
                                    {{ old('status', $product->status) === 'active' ? 'selected' : '' }}>
                                    Đang kinh doanh
                                </option>
                                <option value="inactive"
                                    {{ old('status', $product->status) === 'inactive' ? 'selected' : '' }}>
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
                                   value="{{ old('price', $product->price) }}"
                                   min="0" step="1000">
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
                                   value="{{ old('cost_price', $product->cost_price) }}"
                                   min="0" step="1000">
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
                                   value="{{ is_array(old('stock_quantity')) ? $product->stock_quantity : old('stock_quantity', $product->stock_quantity) }}"
                                   min="0" step="1" max="2147483647">
                            @error('stock_quantity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Nhập số nguyên không âm (0 = hết hàng). Trạng thái kinh doanh được quản lý độc lập.</div>
                        </div>

                        {{-- Ảnh hiện tại + upload mới --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold">Hình ảnh sản phẩm</label>
                            @if($product->image_url)
                                <div class="mb-3">
                                    <div class="d-flex align-items-center gap-3 p-3 border rounded bg-light">
                                        <img src="{{ $product->image_url }}"
                                             alt="{{ $product->name }}"
                                             class="rounded border bg-white shadow-sm"
                                             style="width:80px;height:80px;object-fit:contain;">
                                        <div>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle mb-1">
                                                <i class="bi bi-check-circle me-1"></i>Đang có hình ảnh
                                            </span>
                                            <div class="text-muted small">Tải ảnh mới bên dưới nếu muốn thay thế ảnh này. Để trống = giữ nguyên ảnh cũ.</div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="mb-3">
                                    <div class="d-flex align-items-center gap-2 text-muted small p-2 border rounded bg-light">
                                        <i class="bi bi-info-circle text-primary"></i>
                                        <span>Sản phẩm này hiện <strong>chưa có hình ảnh</strong>. Bạn có thể chọn tải ảnh bên dưới.</span>
                                    </div>
                                </div>
                            @endif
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
                                      rows="4">{{ old('description', $product->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Nút hành động --}}
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-warning text-dark">
                                <i class="bi bi-check-circle me-1"></i>Cập nhật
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
