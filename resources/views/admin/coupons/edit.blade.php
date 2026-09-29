@extends('layouts.admin')

@section('title', $coupon->code)
@section('heading', 'Mã '.$coupon->code)

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Mã giảm giá' => route('admin.coupons.index'), $coupon->code => null]" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.coupons._form')
        <div class="mt-3">
            <x-ui.button>Lưu thay đổi</x-ui.button>
            <x-ui.button variant="outline-secondary" :href="route('admin.coupons.index')">Quay lại</x-ui.button>
        </div>
    </form>
@endsection
