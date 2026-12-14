@extends('layouts.shop')

@section('title', 'Chỉnh sửa địa chỉ giao hàng — DIGIZONE')

@section('content')
    <!-- Breadcrumb -->
    <nav aria-label="Đường dẫn điều hướng" class="mb-4">
        <ol class="dz-breadcrumb mb-0">
            <li class="dz-breadcrumb-item">
                <a href="{{ route('shop.index') }}" class="dz-breadcrumb-link">Trang chủ</a>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item">
                <a href="{{ route('account.addresses.index') }}" class="dz-breadcrumb-link">Địa chỉ giao hàng</a>
            </li>
            <li class="dz-breadcrumb-sep" aria-hidden="true">/</li>
            <li class="dz-breadcrumb-item dz-breadcrumb-current" aria-current="page">
                Chỉnh sửa
            </li>
        </ol>
    </nav>

    <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-3">
            @include('account.partials.sidebar')
        </div>

        <div class="col-12 col-lg-9">
            <section class="dz-card p-4 p-lg-5" aria-labelledby="dz-edit-address-heading">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-4 border-bottom">
                    <div>
                        <h1 id="dz-edit-address-heading" class="dz-account-title mb-1">
                            Chỉnh sửa địa chỉ giao hàng
                        </h1>
                        <p class="small dz-text-muted mb-0">
                            Cập nhật thông tin người nhận và địa chỉ giao hàng.
                        </p>
                    </div>
                    @if($address->is_default)
                        <span class="dz-badge-soft">Địa chỉ mặc định</span>
                    @endif
                </div>

                <form method="POST" action="{{ route('account.addresses.update', $address->id) }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="edit-recipient" class="form-label fw-semibold small text-dark">Tên người nhận</label>
                            <input type="text"
                                   id="edit-recipient"
                                   name="recipient_name"
                                   value="{{ is_string(old('recipient_name')) ? old('recipient_name') : $address->recipient_name }}"
                                   maxlength="255"
                                   required
                                   class="form-control dz-account-input @error('recipient_name') is-invalid @enderror">
                            @error('recipient_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="edit-phone" class="form-label fw-semibold small text-dark">Số điện thoại</label>
                            <input type="text"
                                   id="edit-phone"
                                   name="phone"
                                   value="{{ is_string(old('phone')) ? old('phone') : $address->phone }}"
                                   maxlength="20"
                                   required
                                   class="form-control dz-account-input @error('phone') is-invalid @enderror">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit-address" class="form-label fw-semibold small text-dark">Địa chỉ đầy đủ</label>
                        <textarea id="edit-address"
                                  name="address"
                                  rows="3"
                                  maxlength="500"
                                  required
                                  class="form-control dz-account-input @error('address') is-invalid @enderror">{{ is_string(old('address')) ? old('address') : $address->address }}</textarea>
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        @if($address->is_default)
                            <div class="small dz-text-muted">
                                <i class="bi bi-check-circle dz-text-primary me-1" aria-hidden="true"></i>
                                Đây hiện là địa chỉ giao hàng mặc định của bạn.
                            </div>
                        @else
                            <label class="dz-checkbox-item">
                                <input type="checkbox"
                                       name="is_default"
                                       value="1"
                                       {{ old('is_default') ? 'checked' : '' }}>
                                <span>Đặt làm địa chỉ mặc định</span>
                            </label>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="submit" class="dz-btn-primary">
                            Lưu thay đổi
                        </button>
                        <a href="{{ route('account.addresses.index') }}" class="dz-btn-secondary">
                            Quay lại sổ địa chỉ
                        </a>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
