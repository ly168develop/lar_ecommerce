@extends('layouts.auth')

@section('title', 'Đăng ký')
@section('heading', 'Tạo tài khoản')
@section('lead', 'Đặt hàng nhanh hơn và theo dõi đơn dễ dàng.')

@section('content')
    @include('auth._social')
    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf
        <x-ui.input name="name" label="Họ và tên" autocomplete="name" required autofocus />
        <x-ui.input name="email" type="email" label="Email" autocomplete="username" required />
        <x-ui.input name="phone" type="tel" label="Số điện thoại" autocomplete="tel" inputmode="tel" hint="Không bắt buộc." />
        <x-ui.input name="password" type="password" label="Mật khẩu" autocomplete="new-password" hint="Tối thiểu 8 ký tự, gồm chữ và số." required />
        <x-ui.input name="password_confirmation" type="password" label="Nhập lại mật khẩu" autocomplete="new-password" required />
        <x-ui.button class="w-100 btn-lg">Tạo tài khoản</x-ui.button>
    </form>
    <p class="mt-4 mb-0 text-center small text-body-secondary">Đã có tài khoản? <a href="{{ route('login') }}" class="fw-semibold">Đăng nhập</a></p>
@endsection
