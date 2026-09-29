@extends('layouts.admin')

@section('title', 'Thêm người dùng')
@section('heading', 'Thêm người dùng')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Người dùng' => route('admin.users.index'), 'Thêm mới' => null]" />
@endsection

@section('content')
    <x-ui.card class="col-lg-6">
        <form method="POST" action="{{ route('admin.users.store') }}" novalidate>
            @csrf
            @include('admin.users._form')
            <x-ui.button>Tạo người dùng</x-ui.button>
            <x-ui.button variant="outline-secondary" :href="route('admin.users.index')">Huỷ</x-ui.button>
        </form>
    </x-ui.card>
@endsection
