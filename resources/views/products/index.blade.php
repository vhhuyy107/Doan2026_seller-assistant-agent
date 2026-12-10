@extends('layouts.app')

@section('title', 'Quản lý Sản phẩm')
@section('page_title', 'Quản lý Sản phẩm')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold mb-1">Danh sách sản phẩm</h5>
        <p class="text-muted small mb-0">Quản lý toàn bộ sản phẩm thiết bị công nghệ và phụ kiện.</p>
    </div>
    <a href="{{ route('products.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
        <i class="bi bi-plus-circle"></i>
        <span>Thêm sản phẩm</span>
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

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        @if($products->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="bi bi-box-seam fs-1 d-block mb-3 opacity-50"></i>
                <p class="mb-3">Chưa có sản phẩm nào.</p>
                <a href="{{ route('products.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i>Thêm sản phẩm đầu tiên
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:55px;">STT</th>
                            <th style="width:70px;">Ảnh</th>
                            <th>Tên sản phẩm</th>
                            <th>Danh mục</th>
                            <th>Giá bán</th>
                            <th style="width:140px;">Tồn kho</th>
                            <th style="width:160px;">Trạng thái</th>
                            <th style="width:140px;" class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $i => $product)
                            <tr>
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td>
                                    @if($product->image_url)
                                        <img src="{{ $product->image_url }}"
                                             alt="{{ $product->name }}"
                                             class="rounded border bg-white"
                                             style="width:50px;height:50px;object-fit:cover;">
                                    @else
                                        <div class="rounded bg-light border d-flex align-items-center justify-content-center text-muted"
                                             style="width:50px;height:50px;" title="Chưa có hình ảnh">
                                            <i class="bi bi-image opacity-50 fs-5"></i>
                                        </div>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $product->name }}</td>
                                <td class="text-muted small">
                                    {{ $product->category?->name ?? '—' }}
                                </td>
                                <td class="fw-semibold text-success">
                                    {{ number_format($product->price, 0, ',', '.') }}₫
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ number_format($product->stock_quantity, 0, ',', '.') }}</div>
                                    @if($product->isInStock())
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Còn hàng</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Hết hàng</span>
                                    @endif
                                </td>
                                <td>
                                    @if($product->status === 'active')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-check-circle me-1"></i>Đang kinh doanh
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                            <i class="bi bi-pause-circle me-1"></i>Ngừng kinh doanh
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('products.show', $product) }}"
                                       class="btn btn-outline-info btn-sm" title="Xem chi tiết">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('products.edit', $product) }}"
                                       class="btn btn-outline-primary btn-sm" title="Chỉnh sửa">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button"
                                            class="btn btn-outline-danger btn-sm" title="Xóa"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalXoa"
                                            data-id="{{ $product->id }}"
                                            data-name="{{ $product->name }}">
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

{{-- Modal xác nhận xóa --}}
<div class="modal fade" id="modalXoa" tabindex="-1" aria-labelledby="modalXoaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger" id="modalXoaLabel">
                    <i class="bi bi-exclamation-triangle me-2"></i>Xác nhận xóa
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1">
                    Bạn có chắc muốn xóa sản phẩm
                    <strong id="tenSanPham" class="text-danger"></strong>?
                </p>
                <p class="text-muted small mb-0">
                    Toàn bộ thông số kỹ thuật, đánh giá và lịch sử AI của sản phẩm này cũng sẽ bị xóa. Hành động không thể hoàn tác.
                </p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <form id="formXoa" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-1"></i>Xóa sản phẩm
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('modalXoa').addEventListener('show.bs.modal', function (e) {
        const btn  = e.relatedTarget;
        const id   = btn.getAttribute('data-id');
        const name = btn.getAttribute('data-name');
        document.getElementById('tenSanPham').textContent = name;
        document.getElementById('formXoa').action = '{{ route("products.index") }}/' + id;
    });
</script>
@endpush
