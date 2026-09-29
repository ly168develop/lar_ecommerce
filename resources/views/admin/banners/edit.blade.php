@extends('layouts.admin')

@section('title', $banner->title)
@section('heading', $banner->title)

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Banner' => route('admin.banners.index'), $banner->title => null]" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.banners.update', $banner) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.banners._form')
        <div class="mt-3">
            <x-ui.button>Lưu thay đổi</x-ui.button>
            <x-ui.button variant="outline-secondary" :href="route('admin.banners.index')">Quay lại</x-ui.button>
        </div>
    </form>
@endsection
