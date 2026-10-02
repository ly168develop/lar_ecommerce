{{-- One hero slide; layout comes from the banner (full image, or split with the image left/right). --}}
@php
    $src = $banner->image ? \App\Helpers\Media::url($banner->image) : null;
    $imgTag = $src ? '<img src="'.e($src).'" alt="'.e($banner->title).'" class="d-block w-100 banner-img"'.($first ? ' fetchpriority="high"' : ' loading="lazy"').'>' : '';
    $tag = $first ? 'h1' : 'h2';
@endphp

@if ($banner->layout === 'full')
    @if ($first && ! $banner->show_caption)
        <h1 class="visually-hidden">{{ $banner->title }}</h1>
    @endif
    @if ($banner->link && ! $banner->show_caption)
        <a href="{{ $banner->link }}" @if (str_starts_with($banner->link, 'http')) rel="noopener" @endif>{!! $imgTag !!}</a>
    @else
        {!! $imgTag !!}
    @endif
    @if ($banner->show_caption)
        <div class="banner-caption banner-caption--{{ $banner->text_position }}">
            @include('client._hero-text', ['banner' => $banner, 'tag' => $tag])
        </div>
        @if ($banner->accent_text)
            <span class="hero-script banner-accent banner-accent--{{ $banner->text_position }}">{{ $banner->accent_text }}</span>
        @endif
    @endif
@else
    <div class="hero-slide hero-split px-4 px-md-5 py-4 {{ $banner->layout === 'split_left' ? 'flex-md-row-reverse' : '' }}">
        <div class="hero-text">
            @include('client._hero-text', ['banner' => $banner, 'tag' => $tag])
        </div>
        <div class="hero-visual d-none d-md-flex flex-column align-items-center justify-content-center">
            @if ($banner->accent_text)<span class="hero-script">{{ $banner->accent_text }}</span>@endif
            @if ($src)
                <img src="{{ $src }}" alt="" class="hero-visual-img" @if (! $first) loading="lazy" @endif>
            @else
                <i class="bi bi-handbag hero-art" aria-hidden="true"></i>
            @endif
        </div>
    </div>
@endif
