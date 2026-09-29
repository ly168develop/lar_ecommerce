@extends('layouts.admin')

@section('title', 'Thêm banner')
@section('heading', 'Thêm banner')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Banner' => route('admin.banners.index'), 'Thêm mới' => null]" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.banners._form')
        <div class="mt-3">
            <x-ui.button>Tạo banner</x-ui.button>
            <x-ui.button variant="outline-secondary" :href="route('admin.banners.index')">Huỷ</x-ui.button>
        </div>
    </form>
@endsection
