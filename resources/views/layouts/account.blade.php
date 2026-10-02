@extends('layouts.client')

@php
    $nav = [
        ['account', 'Tổng quan', 'bi-person', fn () => request()->routeIs('account')],
        ['orders.index', 'Đơn hàng', 'bi-bag', fn () => request()->routeIs('orders.*')],
        ['addresses.index', 'Sổ địa chỉ', 'bi-geo-alt', fn () => request()->routeIs('addresses.*')],
        ['wishlist.index', 'Yêu thích', 'bi-heart', fn () => request()->routeIs('wishlist.*')],
        ['notifications.index', 'Thông báo', 'bi-bell', fn () => request()->routeIs('notifications.*')],
    ];
@endphp

@section('content')
    <div class="row g-4">
        <div class="col-lg-3">
            <nav class="account-nav" aria-label="Tài khoản">
                <div class="account-nav-head">
                    <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate">{{ auth()->user()->name }}</div>
                        <div class="small text-body-secondary text-truncate">{{ auth()->user()->email }}</div>
                    </div>
                </div>
                <ul class="account-nav-list">
                    @foreach ($nav as [$route, $label, $icon, $active])
                        <li>
                            <a href="{{ route($route) }}" @class(['active' => $active()]) @if ($active()) aria-current="page" @endif>
                                <i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }}
                                @if ($route === 'notifications.index' && ($unreadNotifications ?? 0) > 0)
                                    <span class="badge rounded-pill text-bg-danger ms-auto">{{ $unreadNotifications }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>
        <div class="col-lg-9">
            @yield('account-content')
        </div>
    </div>
@endsection