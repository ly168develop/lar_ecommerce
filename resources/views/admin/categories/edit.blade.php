@extends('layouts.admin')

@section('title', $category->name)
@section('heading', $category->name)

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Danh mục' => route('admin.categories.index'), $category->name => null]" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.categories._form')
        <div class="mt-3">
            <x-ui.button>Lưu thay đổi</x-ui.button>
            <x-ui.button variant="outline-secondary" :href="route('admin.categories.index')">Quay lại</x-ui.button>
        </div>
    </form>
@endsection
