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
        <x-ui.checkbox name="remember" label="Ghi nhớ đăng nhập" />
        <x-ui.button class="w-100">Đăng nhập</x-ui.button>
    </form>
    <p class="mt-3 mb-1 small"><a href="{{ route('password.request') }}">Quên mật khẩu?</a></p>
    <p class="small text-body-secondary">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p>
@endsection
