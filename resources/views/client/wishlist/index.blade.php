@extends('layouts.client')

@section('title', 'Yêu thích')
@section('robots', 'noindex,nofollow')

@section('content')
    <h1 class="h3 mb-3">Sản phẩm yêu thích</h1>

    @if ($products->isEmpty())
        <x-ui.empty-state icon="heart" title="Danh sách yêu thích đang trống" text="Bấm biểu tượng trái tim trên sản phẩm để lưu lại.">
            <x-ui.button :href="route('products.index')">Khám phá sản phẩm</x-ui.button>
        </x-ui.empty-state>
    @else
        <div class="row g-3 g-md-4">
            @foreach ($products as $product)
                <div class="col-6 col-md-4 col-lg-3"><x-shop.card :product="$product" :wishlisted="true" /></div>
            @endforeach
        </div>
    @endif
@endsection
