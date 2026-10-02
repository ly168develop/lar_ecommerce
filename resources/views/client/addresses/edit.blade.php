@extends('layouts.account')

@section('title', 'Sửa địa chỉ')
@section('robots', 'noindex,nofollow')

@section('account-content')
    <nav aria-label="Đường dẫn">
        <ol class="breadcrumb mb-3">
            <li class="breadcrumb-item"><a href="{{ route('account') }}">Tài khoản</a></li>
            <li class="breadcrumb-item"><a href="{{ route('addresses.index') }}">Sổ địa chỉ</a></li>
            <li class="breadcrumb-item active" aria-current="page">Sửa</li>
        </ol>
    </nav>
    <div class="col-lg-6">
        <x-ui.card title="Sửa địa chỉ">
            <form method="POST" action="{{ route('addresses.update', $address) }}" novalidate>
                @csrf @method('PUT')
                @include('client.addresses._form')
                <x-ui.button>Lưu thay đổi</x-ui.button>
                <x-ui.button variant="outline-secondary" :href="route('addresses.index')">Huỷ</x-ui.button>
            </form>
        </x-ui.card>
    </div>
@endsection
