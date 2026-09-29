@extends('layouts.base')

@section('body-class', 'bg-body-tertiary')

@section('body')
    <div class="d-flex min-vh-100">
        <aside class="bg-dark text-white p-3 d-none d-md-block" style="width: 15rem" aria-label="Menu quản trị">
            <a href="{{ route('admin.dashboard') }}" class="brand text-white d-block mb-4">{{ config('app.name') }}</a>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="{{ route('admin.dashboard') }}"
                       class="nav-link text-white px-0 {{ request()->routeIs('admin.dashboard') ? 'fw-semibold' : 'opacity-75' }}"
                       @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Tổng quan</a>
                </li>
            </ul>
        </aside>
        <div class="flex-grow-1 d-flex flex-column">
            <header class="bg-body border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold">@yield('heading', 'Quản trị')</span>
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('home') }}" class="small">Xem cửa hàng</a>
                    <span class="small text-body-secondary">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}" data-no-loading>
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Đăng xuất</button>
                    </form>
                </div>
            </header>
            <main id="main" class="p-4 flex-grow-1">
                <x-ui.flash />
                @yield('content')
            </main>
        </div>
    </div>
@endsection
