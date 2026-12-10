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

{{-- Thông báo thành công --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-check-circle-fill flex-shrink-0"></i>
        <span>{{ session('success') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
@endif

{{-- Thông báo lỗi --}}
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
        <span>{{ session('error') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
@endif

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

                    <dt class="col-sm-4 text-muted fw-normal">Tồn kho</dt>
                    <dd class="col-sm-8 d-flex align-items-center gap-2">
                        <span class="fw-semibold">{{ number_format($product->stock_quantity, 0, ',', '.') }}</span>
                        @if($product->isInStock())
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Còn hàng</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Hết hàng</span>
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

{{-- Khu vực Thông số kỹ thuật --}}
<div class="card shadow-sm border-0 mt-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0 fw-bold">
                <i class="bi bi-cpu text-primary me-2"></i>Thông số kỹ thuật
            </h5>
        </div>
        <a href="{{ route('products.specifications.create', $product) }}" class="btn btn-primary btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-plus-circle"></i>
            <span>Thêm thông số</span>
        </a>
    </div>
    <div class="card-body p-0">
        @if($product->specifications->isEmpty())
            <div class="text-center py-4 text-muted">
                <i class="bi bi-list-ul fs-2 d-block mb-2 opacity-50"></i>
                <p class="mb-0 small">Chưa có thông số kỹ thuật nào cho sản phẩm này.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tên thông số</th>
                            <th>Giá trị</th>
                            <th style="width: 140px;" class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($product->specifications as $spec)
                            <tr>
                                <td class="fw-semibold">{{ $spec->key }}</td>
                                <td>{{ $spec->value }}</td>
                                <td class="text-center">
                                    <a href="{{ route('products.specifications.edit', [$product, $spec]) }}"
                                       class="btn btn-outline-primary btn-sm"
                                       title="Sửa">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <button type="button"
                                            class="btn btn-outline-danger btn-sm"
                                            title="Xóa"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalXoaThongSo"
                                            data-key="{{ $spec->key }}"
                                            data-action="{{ route('products.specifications.destroy', [$product, $spec]) }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Modal xác nhận xóa thông số --}}
<div class="modal fade" id="modalXoaThongSo" tabindex="-1" aria-labelledby="modalXoaThongSoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger" id="modalXoaThongSoLabel">
                    <i class="bi bi-exclamation-triangle me-2"></i>Xác nhận xóa thông số
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">
                    Bạn có chắc muốn xóa thông số
                    <strong id="tenThongSo" class="text-danger"></strong>?
                </p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <form id="formXoaThongSo" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-1"></i>Xóa thông số
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('modalXoaThongSo').addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        document.getElementById('tenThongSo').textContent = btn.getAttribute('data-key');
        document.getElementById('formXoaThongSo').action = btn.getAttribute('data-action');
    });
</script>
@endpush
