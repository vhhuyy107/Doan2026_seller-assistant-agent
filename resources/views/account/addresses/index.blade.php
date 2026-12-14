@extends('layouts.shop')

@section('title', 'Địa chỉ giao hàng — DIGIZONE')

@php
    $showAddForm = $errors->any() || $addresses->isEmpty();
@endphp

@section('content')
    <!-- Breadcrumb -->
    <nav aria-label="Đường dẫn điều hướng" class="mb-4">
        <ol class="dz-breadcrumb mb-0">
            <li class="dz-breadcrumb-item">
                <a href="{{ route('shop.index') }}" class="dz-breadcrumb-link">Trang chủ</a>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item">
                <span class="dz-breadcrumb-text">Tài khoản</span>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item dz-breadcrumb-current" aria-current="page">
                Địa chỉ giao hàng
            </li>
        </ol>
    </nav>

    <div class="row g-4 align-items-start">
        <!-- Menu tài khoản -->
        <div class="col-12 col-lg-3">
            @include('account.partials.sidebar')
        </div>

        <!-- Nội dung sổ địa chỉ -->
        <div class="col-12 col-lg-9">
            <!-- Tiêu đề & nút mở form thêm -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div>
                    <h1 class="dz-account-title mb-1">Địa chỉ giao hàng</h1>
                    <p class="small dz-text-muted mb-0">
                        Quản lý danh sách địa chỉ nhận hàng của bạn.
                    </p>
                </div>

                <button type="button"
                        class="dz-btn-primary"
                        data-bs-toggle="collapse"
                        data-bs-target="#addAddressFormWrap"
                        aria-expanded="{{ $showAddForm ? 'true' : 'false' }}"
                        aria-controls="addAddressFormWrap">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Thêm địa chỉ</span>
                </button>
            </div>

            <!-- Form thêm địa chỉ mới -->
            <div class="collapse {{ $showAddForm ? 'show' : '' }} mb-4" id="addAddressFormWrap">
                <section class="dz-card-tonal p-4" aria-labelledby="dz-add-address-heading">
                    <h2 id="dz-add-address-heading" class="h6 fw-bold text-dark mb-3">
                        Thêm địa chỉ mới
                    </h2>

                    <form method="POST" action="{{ route('account.addresses.store') }}" novalidate>
                        @csrf

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label for="addr-recipient" class="form-label fw-semibold small text-dark">Tên người nhận</label>
                                <input type="text"
                                       id="addr-recipient"
                                       name="recipient_name"
                                       value="{{ is_string(old('recipient_name')) ? old('recipient_name') : '' }}"
                                       maxlength="255"
                                       required
                                       class="form-control dz-account-input @error('recipient_name') is-invalid @enderror"
                                       placeholder="Ví dụ: Nguyễn Minh Anh">
                                @error('recipient_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="addr-phone" class="form-label fw-semibold small text-dark">Số điện thoại</label>
                                <input type="text"
                                       id="addr-phone"
                                       name="phone"
                                       value="{{ is_string(old('phone')) ? old('phone') : '' }}"
                                       maxlength="20"
                                       required
                                       class="form-control dz-account-input @error('phone') is-invalid @enderror"
                                       placeholder="Ví dụ: 0912345678">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="addr-full" class="form-label fw-semibold small text-dark">Địa chỉ đầy đủ</label>
                            <textarea id="addr-full"
                                      name="address"
                                      rows="2"
                                      maxlength="500"
                                      required
                                      class="form-control dz-account-input @error('address') is-invalid @enderror"
                                      placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố">{{ is_string(old('address')) ? old('address') : '' }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="dz-checkbox-item">
                                <input type="checkbox"
                                       name="is_default"
                                       value="1"
                                       {{ $addresses->isEmpty() || old('is_default') ? 'checked' : '' }}>
                                <span>Đặt làm địa chỉ mặc định</span>
                            </label>
                            @if($addresses->isEmpty())
                                <div class="form-text small dz-text-muted">
                                    Địa chỉ đầu tiên sẽ tự động được đặt làm mặc định.
                                </div>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="submit" class="dz-btn-primary">
                                Lưu địa chỉ
                            </button>
                            @if($addresses->isNotEmpty())
                                <button type="button"
                                        class="dz-btn-secondary"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#addAddressFormWrap">
                                    Hủy
                                </button>
                            @endif
                        </div>
                    </form>
                </section>
            </div>

            <!-- Danh sách địa chỉ hoặc Empty State -->
            @if($addresses->isEmpty())
                <div class="dz-empty-state">
                    <i class="bi bi-geo-alt dz-empty-icon" aria-hidden="true"></i>
                    <p class="fw-semibold text-dark mb-1">Chưa có địa chỉ giao hàng nào</p>
                    <p class="small dz-text-muted mb-0">
                        Thêm địa chỉ nhận hàng ở biểu mẫu phía trên để thuận tiện cho các đơn hàng sau này.
                    </p>
                </div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach($addresses as $item)
                        <article class="dz-address-card">
                            <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="fw-semibold text-dark dz-address-name">{{ $item->recipient_name }}</span>
                                        <span class="dz-text-muted small">&bull; {{ $item->phone }}</span>
                                        @if($item->is_default)
                                            <span class="dz-badge-soft">Địa chỉ mặc định</span>
                                        @endif
                                    </div>
                                    <p class="small dz-text-muted mb-0 dz-address-text">{{ $item->address }}</p>
                                </div>

                                <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                                    @if(!$item->is_default)
                                        <form method="POST" action="{{ route('account.addresses.default', $item->id) }}" class="m-0">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="dz-btn-secondary dz-btn-sm-account">
                                                Đặt làm mặc định
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('account.addresses.edit', $item->id) }}"
                                       class="dz-btn-secondary dz-btn-sm-account">
                                        Chỉnh sửa
                                    </a>

                                    <form method="POST"
                                          action="{{ route('account.addresses.destroy', $item->id) }}"
                                          class="m-0"
                                          onsubmit="return confirm('Bạn có chắc chắn muốn xóa địa chỉ giao hàng này không?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dz-btn-logout dz-btn-sm-account">
                                            Xóa
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
