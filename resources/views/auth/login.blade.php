@extends('layouts.auth')

@section('title', 'Đăng nhập')
@section('heading', 'Đăng nhập')
@section('lead', 'Chào mừng bạn quay lại.')

@section('content')
    @include('auth._social')
    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <x-ui.input name="email" type="email" label="Email" autocomplete="username" required autofocus />
        <x-ui.input name="password" type="password" label="Mật khẩu" autocomplete="current-password" required />
        <div class="d-flex justify-content-between align-items-start">
            <x-ui.checkbox name="remember" label="Ghi nhớ đăng nhập" />
            <a href="{{ route('password.request') }}" class="small">Quên mật khẩu?</a>
        </div>
        <x-ui.button class="w-100 btn-lg">Đăng nhập</x-ui.button>
    </form>
    <p class="mt-4 mb-0 text-center small text-body-secondary">Chưa có tài khoản? <a href="{{ route('register') }}" class="fw-semibold">Đăng ký ngay</a></p>
@endsection
