<aside class="dz-account-sidebar" aria-label="Menu tài khoản khách hàng">
    <nav class="d-flex flex-column gap-1">
        <a href="{{ route('account.profile.edit') }}"
           class="dz-account-nav-link {{ request()->routeIs('account.profile.*') ? 'is-active' : '' }}">
            <i class="bi bi-person" aria-hidden="true"></i>
            <span>Thông tin cá nhân</span>
        </a>

        <a href="{{ route('account.addresses.index') }}"
           class="dz-account-nav-link {{ request()->routeIs('account.addresses.*') ? 'is-active' : '' }}">
            <i class="bi bi-geo-alt" aria-hidden="true"></i>
            <span>Địa chỉ giao hàng</span>
        </a>

        <a href="{{ route('account.orders.index') }}"
           class="dz-account-nav-link {{ request()->routeIs('account.orders.*') ? 'is-active' : '' }}">
            <i class="bi bi-receipt" aria-hidden="true"></i>
            <span>Đơn hàng của tôi</span>
        </a>
    </nav>

    <hr class="my-2">

    <form method="POST" action="{{ route('logout') }}" class="m-0">
        @csrf
        <button type="submit" class="dz-account-nav-link dz-account-logout-btn w-100 text-start">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            <span>Đăng xuất</span>
        </button>
    </form>
</aside>
