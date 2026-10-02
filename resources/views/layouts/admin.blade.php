@extends('layouts.base')

@section('body-class', 'bg-body-tertiary')
@section('robots', 'noindex,nofollow')

@section('body')
    <div class="d-flex min-vh-100">
        <aside class="admin-sidebar p-3 d-none d-lg-block flex-shrink-0">
            @include('admin.partials.sidebar')
        </aside>

        <div class="offcanvas offcanvas-start admin-sidebar-offcanvas p-3" tabindex="-1" id="adminSidebar" aria-label="Menu quản trị">
            <div class="d-flex justify-content-end mb-2">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
            </div>
            @include('admin.partials.sidebar')
        </div>

        <div class="flex-grow-1 d-flex flex-column admin-content">
            <header class="bg-body border-bottom px-3 px-lg-4 py-2 d-flex justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas"
                            data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Mở menu">
                        <i class="bi bi-list" aria-hidden="true"></i>
                    </button>
                    <h1 class="h6 mb-0 fw-semibold">@yield('heading', 'Quản trị')</h1>
                </div>
                <div class="dropdown">
                    <button class="btn btn-sm btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle me-1" aria-hidden="true"></i>{{ auth()->user()->name }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('home') }}">Xem cửa hàng</a></li>
                        <li><a class="dropdown-item" href="{{ route('account') }}">Tài khoản</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}" data-no-loading>
                                @csrf
                                <button type="submit" class="dropdown-item">Đăng xuất</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </header>

            <main id="main" class="p-3 p-lg-4 flex-grow-1" data-warn-unsaved>
                @yield('breadcrumb')
                @yield('content')
            </main>
        </div>
    </div>

    <x-ui.toast-container />
    <x-ui.confirm-modal />
@endsection
