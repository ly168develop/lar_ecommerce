@extends('layouts.admin')

@section('title', 'Thêm sản phẩm')
@section('heading', 'Thêm sản phẩm')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Sản phẩm' => route('admin.products.index'), 'Thêm mới' => null]" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.products.store') }}" novalidate>
        @csrf
        @include('admin.products._form')
        <div class="mt-3">
            <x-ui.button>Tạo sản phẩm</x-ui.button>
            <x-ui.button variant="outline-secondary" :href="route('admin.products.index')">Huỷ</x-ui.button>
        </div>
    </form>
@endsection
