@extends('layouts.admin')

@section('title', 'Thêm thương hiệu')
@section('heading', 'Thêm thương hiệu')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Thương hiệu' => route('admin.brands.index'), 'Thêm mới' => null]" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.brands.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.brands._form')
        <div class="mt-3">
            <x-ui.button>Tạo thương hiệu</x-ui.button>
            <x-ui.button variant="outline-secondary" :href="route('admin.brands.index')">Huỷ</x-ui.button>
        </div>
    </form>
@endsection
