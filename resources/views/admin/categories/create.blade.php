@extends('layouts.admin')

@section('title', 'Thêm danh mục')
@section('heading', 'Thêm danh mục')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Danh mục' => route('admin.categories.index'), 'Thêm mới' => null]" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.categories._form')
        <div class="mt-3">
            <x-ui.button>Tạo danh mục</x-ui.button>
            <x-ui.button variant="outline-secondary" :href="route('admin.categories.index')">Huỷ</x-ui.button>
        </div>
    </form>
@endsection
