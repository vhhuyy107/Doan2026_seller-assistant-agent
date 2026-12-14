@extends('layouts.shop')

@section('title', 'Thông tin cá nhân — DIGIZONE')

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
                Thông tin cá nhân
            </li>
        </ol>
    </nav>

    <div class="row g-4 align-items-start">
        <!-- Menu tài khoản -->
        <div class="col-12 col-lg-3">
            @include('account.partials.sidebar')
        </div>

        <!-- Form cập nhật hồ sơ -->
        <div class="col-12 col-lg-9">
            <section class="dz-card p-4 p-lg-5" aria-labelledby="dz-profile-heading">
                <div class="pb-3 mb-4 border-bottom">
                    <h1 id="dz-profile-heading" class="dz-account-title mb-1">
                        Thông tin cá nhân
                    </h1>
                    <p class="small dz-text-muted mb-0">
                        Cập nhật họ tên và số điện thoại liên hệ của bạn.
                    </p>
                </div>

                <form method="POST" action="{{ route('account.profile.update') }}" style="max-width: 560px;" novalidate>
                    @csrf
                    @method('PUT')

                    <!-- Họ và tên -->
                    <div class="mb-3">
                        <label for="profile-name" class="form-label fw-semibold small text-dark">Họ và tên</label>
                        <input type="text"
                               id="profile-name"
                               name="name"
                               value="{{ is_string(old('name')) ? old('name') : $user->name }}"
                               maxlength="255"
                               required
                               class="form-control dz-account-input @error('name') is-invalid @enderror"
                               placeholder="Nhập họ và tên">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Email (chỉ đọc) -->
                    <div class="mb-3">
                        <label for="profile-email" class="form-label fw-semibold small text-dark">Email</label>
                        <input type="email"
                               id="profile-email"
                               value="{{ $user->email }}"
                               class="form-control dz-account-input dz-input-readonly"
                               readonly
                               disabled>
                        <div class="form-text small dz-text-muted">
                            Email dùng để đăng nhập và không thể thay đổi.
                        </div>
                    </div>

                    <!-- Số điện thoại -->
                    <div class="mb-4">
                        <label for="profile-phone" class="form-label fw-semibold small text-dark">Số điện thoại</label>
                        <input type="text"
                               id="profile-phone"
                               name="phone"
                               value="{{ is_string(old('phone')) ? old('phone') : ($user->phone ?? '') }}"
                               maxlength="20"
                               required
                               class="form-control dz-account-input @error('phone') is-invalid @enderror"
                               placeholder="Ví dụ: 0912345678">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="dz-btn-primary dz-btn-lg">
                        Lưu thay đổi
                    </button>
                </form>
            </section>
        </div>
    </div>
@endsection
