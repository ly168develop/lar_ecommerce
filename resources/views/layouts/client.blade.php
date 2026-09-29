@extends('layouts.base')

@section('body-class', 'd-flex flex-column min-vh-100')

@section('body')
    <header class="bg-body border-bottom">
        <nav class="navbar navbar-expand-lg" aria-label="Điều hướng chính">
            <div class="container gap-2">
                <a href="{{ route('home') }}" class="brand navbar-brand me-lg-4">{{ \App\Helpers\Settings::get('store.name') }}</a>

                <div class="d-flex align-items-center gap-1 order-lg-last">
                    <a href="{{ route('wishlist.index') }}" class="btn btn-link text-reset position-relative" aria-label="Yêu thích{{ $wishlistCount ? " ({$wishlistCount} sản phẩm)" : '' }}">
                        <i class="bi bi-heart fs-5" aria-hidden="true"></i>
                        @if ($wishlistCount)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-primary" style="margin-left:-0.6rem;margin-top:0.6rem">{{ $wishlistCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('cart.show') }}" class="btn btn-link text-reset position-relative" aria-label="Giỏ hàng{{ $cartCount ? " ({$cartCount} sản phẩm)" : '' }}">
                        <i class="bi bi-bag fs-5" aria-hidden="true"></i>
                        @if ($cartCount)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-primary" style="margin-left:-0.6rem;margin-top:0.6rem">{{ $cartCount }}</span>
                        @endif
                    </a>
                    @auth
                        <a href="{{ route('notifications.index') }}" class="btn btn-link text-reset position-relative" aria-label="Thông báo{{ $unreadNotifications ? " ({$unreadNotifications} chưa đọc)" : '' }}">
                            <i class="bi bi-bell fs-5" aria-hidden="true"></i>
                            @if ($unreadNotifications)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger" style="margin-left:-0.6rem;margin-top:0.6rem">{{ $unreadNotifications }}</span>
                            @endif
                        </a>
                        <div class="dropdown">
                            <button class="btn btn-link text-reset dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle fs-5 me-1" aria-hidden="true"></i><span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('account') }}">Tài khoản</a></li>
                                <li><a class="dropdown-item" href="{{ route('orders.index') }}">Đơn hàng của tôi</a></li>
                                <li><a class="dropdown-item" href="{{ route('wishlist.index') }}">Yêu thích</a></li>
                                @can('admin.access')
                                    <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">Trang quản trị</a></li>
                                @endcan
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}" data-no-loading>
                                        @csrf
                                        <button type="submit" class="dropdown-item">Đăng xuất</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @else
                        <a class="btn btn-link text-reset d-none d-md-inline" href="{{ route('login') }}">Đăng nhập</a>
                        <x-ui.button :href="route('register')" class="btn-sm d-none d-md-inline">Đăng ký</x-ui.button>
                        <a class="btn btn-link text-reset d-md-none" href="{{ route('login') }}" aria-label="Đăng nhập"><i class="bi bi-person fs-5" aria-hidden="true"></i></a>
                    @endauth
                    <button class="navbar-toggler ms-1" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                            aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                </div>

                <div class="collapse navbar-collapse" id="mainNav">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link" href="{{ route('products.index') }}">Tất cả sản phẩm</a></li>
                        @foreach ($navCategories as $root)
                            @if (empty($root['children']))
                                <li class="nav-item"><a class="nav-link" href="{{ route('categories.show', $root['slug']) }}">{{ $root['name'] }}</a></li>
                            @else
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="{{ route('categories.show', $root['slug']) }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">{{ $root['name'] }}</a>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item fw-medium" href="{{ route('categories.show', $root['slug']) }}">Tất cả {{ $root['name'] }}</a></li>
                                        @foreach ($root['children'] as $child)
                                            <li><a class="dropdown-item" href="{{ route('categories.show', $child['slug']) }}">{{ $child['name'] }}</a></li>
                                        @endforeach
                                    </ul>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                    <form action="{{ route('products.index') }}" method="GET" role="search" class="d-flex" data-no-loading>
                        <label for="site-search" class="visually-hidden">Tìm sản phẩm</label>
                        <input id="site-search" name="q" type="search" class="form-control" placeholder="Tìm sản phẩm…" value="{{ request()->routeIs('products.index') ? request('q') : '' }}" maxlength="100">
                        <button class="btn btn-outline-secondary ms-1" type="submit" aria-label="Tìm kiếm"><i class="bi bi-search" aria-hidden="true"></i></button>
                    </form>
                </div>
            </div>
        </nav>
    </header>

    <main id="main" class="container py-4 flex-grow-1">
        <x-ui.flash />
        @yield('content')
    </main>

    <footer class="border-top py-4 mt-auto">
        <div class="container small text-body-secondary d-flex flex-wrap justify-content-between gap-2">
            <span>© {{ date('Y') }} {{ \App\Helpers\Settings::get('store.name') }}
                @if ($tagline = \App\Helpers\Settings::get('store.tagline')) · {{ $tagline }}@endif
            </span>
            @if ($phone = \App\Helpers\Settings::get('store.phone'))<span><i class="bi bi-telephone me-1" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="text-reset">{{ $phone }}</a></span>@endif
            @if ($email = \App\Helpers\Settings::get('store.email'))<span><i class="bi bi-envelope me-1" aria-hidden="true"></i><a href="mailto:{{ $email }}" class="text-reset">{{ $email }}</a></span>@endif
            @if ($address = \App\Helpers\Settings::get('store.address'))<span><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $address }}</span>@endif
            <span><a href="{{ route('categories.index') }}" class="text-reset">Danh mục</a> · <a href="{{ route('products.index') }}" class="text-reset">Sản phẩm</a></span>
        </div>
    </footer>

    <x-ui.toast-container />
    <x-ui.confirm-modal />
@endsection
