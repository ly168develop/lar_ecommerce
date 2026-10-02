@props(['title' => null, 'flush' => false])

<div {{ $attributes->class(['card']) }}>
    @if ($title || isset($actions))
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center gap-2">
            @if ($title)<h2 class="h6 mb-0">{{ $title }}</h2>@else<span></span>@endif
            @isset($actions) <div>{{ $actions }}</div> @endisset
        </div>
    @endif
    <div @class(['card-body' => ! $flush])>{{ $slot }}</div>
    @isset($footer) <div class="card-footer bg-transparent">{{ $footer }}</div> @endisset
</div>
