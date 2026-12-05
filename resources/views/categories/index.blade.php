@extends('layouts.app')

@section('title', 'Quản lý Danh mục')
@section('page_title', 'Quản lý Danh mục')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold mb-1">Danh sách danh mục</h5>
        <p class="text-muted small mb-0">Quản lý tất cả danh mục sản phẩm trong hệ thống.</p>
    </div>
    <a href="{{ route('categories.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
        <i class="bi bi-plus-circle"></i>
        <span>Thêm danh mục</span>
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
        @if($categories->isEmpty())
            {{-- Trạng thái rỗng --}}
            <div class="text-center py-5 text-muted">
                <i class="bi bi-tags fs-1 d-block mb-3 opacity-50"></i>
                <p class="mb-3">Chưa có danh mục nào.</p>
                <a href="{{ route('categories.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i>Thêm danh mục đầu tiên
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">STT</th>
                            <th>Tên danh mục</th>
                            <th>Slug</th>
                            <th>Mô tả</th>
                            <th style="width: 150px;" class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $index => $category)
                            <tr>
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $category->name }}</td>
                                <td>
                                    <code class="text-secondary small">{{ $category->slug }}</code>
                                </td>
                                <td class="text-muted small">
                                    {{ $category->description ?: '—' }}
                                </td>
                                <td class="text-center">
                                    {{-- Nút Sửa --}}
                                    <a href="{{ route('categories.edit', $category) }}"
                                       class="btn btn-outline-primary btn-sm"
                                       title="Chỉnh sửa">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    {{-- Nút Xóa (mở modal) --}}
                                    <button type="button"
                                            class="btn btn-outline-danger btn-sm"
                                            title="Xóa"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalXoa"
                                            data-id="{{ $category->id }}"
                                            data-name="{{ $category->name }}">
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
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">
                    Bạn có chắc muốn xóa danh mục
                    <strong id="tenDanhMuc" class="text-danger"></strong>?
                    <br>
                    <span class="text-muted small">Hành động này không thể hoàn tác.</span>
                </p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <form id="formXoa" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-1"></i>Xóa danh mục
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Truyền dữ liệu vào modal xóa khi người dùng bấm nút Xóa
    document.getElementById('modalXoa').addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        const id   = btn.getAttribute('data-id');
        const name = btn.getAttribute('data-name');

        document.getElementById('tenDanhMuc').textContent = name;
        document.getElementById('formXoa').action = '{{ url("categories") }}/' + id;
    });
</script>
@endpush
