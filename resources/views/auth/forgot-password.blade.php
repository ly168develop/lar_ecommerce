@extends('layouts.auth')

@section('title', 'Quên mật khẩu')
@section('heading', 'Quên mật khẩu')
@section('lead', 'Nhập email, chúng tôi sẽ gửi liên kết đặt lại mật khẩu.')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-ui.input name="email" type="email" label="Email" autocomplete="username" required autofocus />
        <x-ui.button class="w-100">Gửi liên kết</x-ui.button>
    </form>
    <p class="mt-3 small"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
@endsection
