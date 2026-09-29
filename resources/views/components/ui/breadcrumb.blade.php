@props(['items' => []])

<nav aria-label="Đường dẫn">
    <ol class="breadcrumb mb-3">
        @foreach ($items as $label => $url)
            @if ($loop->last || ! $url)
                <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
            @else
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @endif
        @endforeach
    </ol>
</nav>
