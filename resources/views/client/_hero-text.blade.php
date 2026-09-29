{{-- Text block of a hero slide: eyebrow, title, subtitle and button (all but the title optional). --}}
@if ($banner->eyebrow)<p class="hero-eyebrow text-uppercase mb-2">{{ $banner->eyebrow }}</p>@endif
<{{ $tag ?? 'h2' }} class="hero-title mb-3">{!! nl2br(e($banner->title)) !!}</{{ $tag ?? 'h2' }}>
@if ($banner->subtitle)<p class="text-body-secondary mb-4">{!! nl2br(e($banner->subtitle)) !!}</p>@endif
@if ($banner->link)
    <a href="{{ $banner->link }}" class="btn btn-primary btn-lg" @if (str_starts_with($banner->link, 'http')) rel="noopener" @endif>{{ $banner->button_text ?: 'Mua ngay' }} <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
@endif
