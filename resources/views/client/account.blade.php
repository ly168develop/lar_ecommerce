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
    <dl class="row">
        <dt class="col-sm-3">Họ và tên</dt><dd class="col-sm-9">{{ $user->name }}</dd>
        <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $user->email }}</dd>
        <dt class="col-sm-3">Điện thoại</dt><dd class="col-sm-9">{{ $user->phone ?? '—' }}</dd>
    </dl>
@endsection
