{{-- Canonical + Open Graph/Twitter tags. Push into <head> with @push('head'). --}}
@props(['title', 'description' => null, 'image' => null, 'type' => 'website', 'canonical' => null])

@php
    $canonical ??= url()->current();
    $description = $description ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $description)), 200) : null;
@endphp

<link rel="canonical" href="{{ $canonical }}">
<meta property="og:site_name" content="{{ \App\Helpers\Settings::get('store.name') }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
@if ($description)
    <meta property="og:description" content="{{ $description }}">
@endif
@if ($image)
    <meta property="og:image" content="{{ $image }}">
@endif
<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
