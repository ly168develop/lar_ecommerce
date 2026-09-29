@extends('layouts.auth')

@section('title', 'Đặt lại mật khẩu')
@section('heading', 'Đặt lại mật khẩu')

@section('content')
    <form method="POST" action="{{ route('password.store') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.input name="email" type="email" label="Email" :value="$request->query('email')" autocomplete="username" required />
        <x-ui.input name="password" type="password" label="Mật khẩu mới" autocomplete="new-password" hint="Tối thiểu 8 ký tự, gồm chữ và số." required autofocus />
        <x-ui.input name="password_confirmation" type="password" label="Nhập lại mật khẩu" autocomplete="new-password" required />
        <x-ui.button class="w-100">Đặt lại mật khẩu</x-ui.button>
    </form>
@endsection
