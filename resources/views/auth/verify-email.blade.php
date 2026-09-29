@extends('layouts.auth')

@section('title', 'Xác minh email')
@section('heading', 'Xác minh email')
@section('lead', 'Chúng tôi đã gửi liên kết xác minh tới email của bạn. Vui lòng bấm vào liên kết đó để tiếp tục.')

@section('content')
    <form method="POST" action="{{ route('verification.send') }}" class="mb-3">
        @csrf
        <x-ui.button class="w-100">Gửi lại email xác minh</x-ui.button>
    </form>
    <form method="POST" action="{{ route('logout') }}" data-no-loading>
        @csrf
        <button type="submit" class="btn btn-link p-0">Đăng xuất</button>
    </form>
@endsection
