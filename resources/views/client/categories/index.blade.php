@extends('layouts.client')

@section('title', 'Danh mục')
@section('description', 'Tất cả danh mục sản phẩm tại '.\App\Helpers\Settings::get('store.name').'.')

@push('head')
    <x-seo title="Danh mục" :canonical="route('categories.index')" />
@endpush

@section('content')
    <h1 class="h3 mb-3">Danh mục sản phẩm</h1>

    @if ($categories->isEmpty())
        <x-ui.empty-state icon="diagram-3" title="Chưa có danh mục" />
    @else
        <div class="row g-3">
            @foreach ($categories->where('depth', 1) as $root)
                <div class="col-md-6 col-lg-4">
                    <x-ui.card class="h-100">
                        <h2 class="h5"><a href="{{ route('categories.show', $root) }}" class="text-reset text-decoration-none">{{ $root->name }}</a></h2>
                        <ul class="list-unstyled mb-0">
                            @foreach ($categories->where('parent_id', $root->id) as $child)
                                <li><a href="{{ route('categories.show', $child) }}">{{ $child->name }}</a>
                                    <span class="text-body-secondary small">({{ $child->products_count }})</span></li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                </div>
            @endforeach
        </div>
    @endif
@endsection
