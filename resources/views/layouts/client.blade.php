@extends('layouts.base')

@section('body-class', 'd-flex flex-column min-vh-100')

@section('body')
    <div class="topbar d-none d-md-block">
        <div class="container py-1 d-flex justify-content-between gap-3">
            <span><i class="bi bi-truck me-1" aria-hidden="true"></i>Miễn phí vận chuyển cho đơn từ {{ \App\Helpers\Money::format((int) \App\Helpers\Settings::get('shipping.free_threshold')) }}</span>
            <span><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Đổi trả trong 7 ngày</span>
            <span><i class="bi bi-shield-check me-1" aria-hidden="true"></i>Thanh toán an toàn</span>
        </div>
    </div>

    <header class="site-header sticky-top">
        <div class="container py-2 d-flex flex-wrap align-items-center gap-2 gap-lg-4">
            <a href="{{ route('home') }}" class="brand">{{ \App\Helpers\Settings::get('store.name') }}</a>

            <form action="{{ route('products.index') }}" method="GET" role="search" class="header-search input-group flex-grow-1 order-3 order-lg-2 w-100 w-lg-auto mx-lg-auto" data-no-loading>
                <label for="site-search" class="visually-hidden">Tìm sản phẩm</label>
                <input id="site-search" name="q" type="search" class="form-control" placeholder="Tìm kiếm sản phẩm, danh mục…" value="{{ request()->routeIs('products.index') ? request('q') : '' }}" maxlength="100">
                <button class="btn btn-primary" type="submit" aria-label="Tìm kiếm"><i class="bi bi-search" aria-hidden="true"></i></button>
            </form>

            <div class="d-flex align-items-center gap-3 order-2 order-lg-3 ms-auto ms-lg-0">
                @auth
                    <a href="{{ route('notifications.index') }}" class="header-action position-relative" aria-label="Thông báo{{ $unreadNotifications ? " ({$unreadNotifications} chưa đọc)" : '' }}">
                        <i class="bi bi-bell fs-5" aria-hidden="true"></i>
                        @if ($unreadNotifications)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger">{{ $unreadNotifications }}</span>
                        @endif
                    </a>
                @endauth
                <a href="{{ route('wishlist.index') }}" class="header-action position-relative" aria-label="Yêu thích{{ $wishlistCount ? " ({$wishlistCount} sản phẩm)" : '' }}">
                    <i class="bi bi-heart fs-5" aria-hidden="true"></i>
                    @if ($wishlistCount)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-primary">{{ $wishlistCount }}</span>
                    @endif
                </a>
                <a href="{{ route('cart.show') }}" class="header-action position-relative" aria-label="Giỏ hàng{{ $cartCount ? " ({$cartCount} sản phẩm)" : '' }}">
                    <i class="bi bi-cart2 fs-5" aria-hidden="true"></i>
                    @if ($cartCount)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger">{{ $cartCount }}</span>
                    @endif
                </a>
                @auth
                    <div class="dropdown">
                        <button class="btn btn-link header-action p-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Tài khoản của {{ auth()->user()->name }}">
                            <i class="bi bi-person-circle fs-5" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="px-3 py-2">
                                <div class="fw-semibold text-truncate" style="max-width: 14rem">{{ auth()->user()->name }}</div>
                                <div class="small text-body-secondary text-truncate" style="max-width: 14rem">{{ auth()->user()->email }}</div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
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
                    <a class="header-action d-none d-md-inline" href="{{ route('login') }}">Đăng nhập</a>
                    <a class="header-action d-none d-md-inline" href="{{ route('register') }}">Đăng ký</a>
                    <a class="header-action d-md-none" href="{{ route('login') }}" aria-label="Đăng nhập"><i class="bi bi-person fs-5" aria-hidden="true"></i></a>
                @endauth
                <button class="header-action btn btn-link p-0 d-lg-none order-first" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                        aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu">
                    <i class="bi bi-list fs-2" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <nav class="navbar navbar-expand-lg site-nav" aria-label="Điều hướng chính">
            <div class="container">
                <div class="collapse navbar-collapse justify-content-center" id="mainNav">
                    <ul class="navbar-nav mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Trang chủ</a></li>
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
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('products.index') ? 'active' : '' }}" href="{{ route('products.index') }}">Tất cả sản phẩm</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#home-blog">Tin tức</a></li>
                        <li class="nav-item"><a class="nav-link" href="#contact">Liên hệ</a></li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main id="main" class="container py-4 flex-grow-1">
        <x-ui.flash />
        @yield('content')
    </main>

    <footer class="site-footer mt-auto" id="contact">
        <div class="container py-4">
            <div class="row g-4">
                <div class="col-lg-4">
                    <a href="{{ route('home') }}" class="brand">{{ \App\Helpers\Settings::get('store.name') }}</a>
                    @if ($tagline = \App\Helpers\Settings::get('store.tagline'))<p class="text-body-secondary mt-2 mb-0">{{ $tagline }}</p>@endif
                </div>
                <div class="col-6 col-lg-2">
                    <h3>Hỗ trợ khách hàng</h3>
                    <ul>
                        <li>Trung tâm trợ giúp</li>
                        <li>Chính sách đổi trả</li>
                        <li>Phương thức thanh toán</li>
                        <li>Vận chuyển</li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h3>Về chúng tôi</h3>
                    <ul>
                        <li>Giới thiệu</li>
                        <li>Tuyển dụng</li>
                        <li><a href="#contact" class="text-reset text-decoration-none">Liên hệ</a></li>
                        <li><a href="{{ route('home') }}#home-blog" class="text-reset text-decoration-none">Tin tức</a></li>
                    </ul>
                    @if ($phone = \App\Helpers\Settings::get('store.phone'))<div class="mt-2"><i class="bi bi-telephone me-1" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="text-reset">{{ $phone }}</a></div>@endif
                    @if ($email = \App\Helpers\Settings::get('store.email'))<div><i class="bi bi-envelope me-1" aria-hidden="true"></i><a href="mailto:{{ $email }}" class="text-reset">{{ $email }}</a></div>@endif
                    @if ($address = \App\Helpers\Settings::get('store.address'))<div><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $address }}</div>@endif
                </div>
                <div class="col-6 col-lg-2">
                    <h3>Kết nối với chúng tôi</h3>
                    <div class="social d-flex gap-2">
                        <a href="https://facebook.com" rel="noopener" class="social-fb" aria-label="Facebook"><i class="bi bi-facebook" aria-hidden="true"></i></a>
                        <a href="https://instagram.com" rel="noopener" class="social-ig" aria-label="Instagram"><i class="bi bi-instagram" aria-hidden="true"></i></a>
                        <a href="https://youtube.com" rel="noopener" class="social-yt" aria-label="YouTube"><i class="bi bi-youtube" aria-hidden="true"></i></a>
                        <a href="https://tiktok.com" rel="noopener" class="social-tt" aria-label="TikTok"><i class="bi bi-tiktok" aria-hidden="true"></i></a>
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <h3><i class="bi bi-shield-check me-1" aria-hidden="true"></i>Thanh toán an toàn</h3>
                    <div class="d-flex flex-wrap gap-1">
                        <span class="pay text-primary">VISA</span><span class="pay text-danger">Mastercard</span><span class="pay text-primary">PayPal</span>
                    </div>
                </div>
            </div>
            <hr class="my-3">
            <div class="d-flex flex-wrap justify-content-between gap-2 text-body-secondary">
                <span>© {{ date('Y') }} {{ \App\Helpers\Settings::get('store.name') }}. All rights reserved.</span>
                <span>Điều khoản sử dụng &nbsp;|&nbsp; Chính sách bảo mật</span>
            </div>
        </div>
    </footer>

    <x-ui.toast-container />
    <x-ui.confirm-modal />
@endsection
