@extends('layouts.base')

@section('body-class', 'auth-body')
@section('robots', 'noindex,nofollow')

@section('body')
    @php($store = \App\Helpers\Settings::get('store.name'))

    <div class="auth-shell">
        <aside class="auth-aside">
            <a href="{{ route('home') }}" class="auth-aside-brand" translate="no">{{ $store }}</a>

            <div class="auth-aside-body">
                <h2 class="auth-aside-title">Thời trang cho<br>phong cách của bạn</h2>
                <p class="auth-aside-lead">Tạo tài khoản để mua sắm nhanh hơn và nhận nhiều ưu đãi hơn.</p>
                <ul class="auth-perks">
                    <li><i class="bi bi-box-seam" aria-hidden="true"></i>Theo dõi đơn hàng theo thời gian thực</li>
                    <li><i class="bi bi-heart" aria-hidden="true"></i>Lưu sản phẩm yêu thích để mua sau</li>
                    <li><i class="bi bi-geo-alt" aria-hidden="true"></i>Lưu địa chỉ, thanh toán chỉ trong vài bước</li>
                    <li><i class="bi bi-arrow-repeat" aria-hidden="true"></i>Đổi trả trong 7 ngày</li>
                </ul>
            </div>

            <i class="bi bi-handbag auth-aside-art" aria-hidden="true"></i>
        </aside>

        <main id="main" class="auth-main">
            <a href="{{ route('home') }}" class="brand auth-mobile-brand" translate="no">{{ $store }}</a>

            <div class="auth-card">
                <h1 class="h3 mb-1">@yield('heading')</h1>
                @hasSection('lead')
                    <p class="text-body-secondary mb-4">@yield('lead')</p>
                @endif
                <x-ui.flash />
                @yield('content')
            </div>

            <a href="{{ route('home') }}" class="auth-back"><i class="bi bi-arrow-left" aria-hidden="true"></i> Về trang chủ</a>
        </main>
    </div>
@endsection
