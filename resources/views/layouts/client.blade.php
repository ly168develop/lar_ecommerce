@extends('layouts.base')

@section('body-class', 'd-flex flex-column min-vh-100')

@section('body')
    <nav class="navbar navbar-expand-md bg-body border-bottom" aria-label="Điều hướng chính">
        <div class="container">
            <a href="{{ route('home') }}" class="brand navbar-brand">{{ config('app.name') }}</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto align-items-md-center gap-md-2">
                    @auth
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                {{ auth()->user()->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('account') }}">Tài khoản</a></li>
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
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Đăng nhập</a></li>
                        <li class="nav-item"><x-ui.button variant="primary" :href="route('register')" class="btn-sm">Đăng ký</x-ui.button></li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main id="main" class="container py-4 flex-grow-1">
        <x-ui.flash />
        @yield('content')
    </main>

    <footer class="border-top py-4 mt-auto">
        <div class="container small text-body-secondary">
            © {{ date('Y') }} {{ config('app.name') }}
        </div>
    </footer>
@endsection
