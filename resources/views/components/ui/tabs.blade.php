{{-- Server-side tabs (each tab is a link). $items: [['label' => '', 'href' => '', 'active' => bool]] --}}
@props(['items' => []])

<ul class="nav nav-tabs mb-3">
    @foreach ($items as $item)
        <li class="nav-item">
            <a class="nav-link {{ $item['active'] ?? false ? 'active' : '' }}" href="{{ $item['href'] }}"
               @if ($item['active'] ?? false) aria-current="page" @endif>{{ $item['label'] }}</a>
        </li>
    @endforeach
</ul>
