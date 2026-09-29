@extends('layouts.admin')

@section('title', $brand->name)
@section('heading', $brand->name)

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Thương hiệu' => route('admin.brands.index'), $brand->name => null]" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.brands.update', $brand) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.brands._form')
        <div class="mt-3">
            <x-ui.button>Lưu thay đổi</x-ui.button>
            <x-ui.button variant="outline-secondary" :href="route('admin.brands.index')">Quay lại</x-ui.button>
        </div>
    </form>
@endsection
