@extends('layouts.client')

@section('title', 'Tài khoản')
@section('robots', 'noindex,nofollow')

@section('content')
    <h1 class="h3">Tài khoản</h1>
    @unless ($user->hasVerifiedEmail())
        <x-ui.alert type="warning">
            Email của bạn chưa được xác minh.
            <a href="{{ route('verification.notice') }}">Xác minh ngay</a>
        </x-ui.alert>
    @endunless
    <p class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('addresses.index') }}"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>Sổ địa chỉ</a>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('orders.index') }}"><i class="bi bi-bag me-1" aria-hidden="true"></i>Đơn hàng</a>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('wishlist.index') }}"><i class="bi bi-heart me-1" aria-hidden="true"></i>Yêu thích</a>
    </p>
    <dl class="row">
        <dt class="col-sm-3">Họ và tên</dt><dd class="col-sm-9">{{ $user->name }}</dd>
        <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $user->email }}</dd>
        <dt class="col-sm-3">Điện thoại</dt><dd class="col-sm-9">{{ $user->phone ?? '—' }}</dd>
    </dl>
@endsection
