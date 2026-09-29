@extends('layouts.admin')

@section('title', 'Thêm mã giảm giá')
@section('heading', 'Thêm mã giảm giá')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Mã giảm giá' => route('admin.coupons.index'), 'Thêm mới' => null]" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.coupons.store') }}" novalidate>
        @csrf
        @include('admin.coupons._form')
        <div class="mt-3">
            <x-ui.button>Tạo mã</x-ui.button>
            <x-ui.button variant="outline-secondary" :href="route('admin.coupons.index')">Huỷ</x-ui.button>
        </div>
    </form>
@endsection
