{{-- Product image with a neutral placeholder when nothing has been uploaded. --}}
@props(['path' => null, 'alt' => '', 'thumb' => true, 'priority' => false])

@if ($path)
    <img src="{{ \App\Helpers\Media::url($path, $thumb) }}" alt="{{ $alt }}"
         {{ $attributes->class(['product-img']) }}
         @unless ($priority) loading="lazy" decoding="async" @endunless
         width="{{ $thumb ? 400 : 800 }}" height="{{ $thumb ? 400 : 800 }}">
@else
    <div {{ $attributes->class(['product-img', 'product-img-empty']) }} role="img" aria-label="{{ $alt ?: 'Chưa có ảnh' }}">
        <i class="bi bi-image" aria-hidden="true"></i>
    </div>
@endif
