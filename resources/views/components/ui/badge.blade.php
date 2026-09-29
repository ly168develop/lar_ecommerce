@props(['color' => 'secondary'])

<span {{ $attributes->class(['badge', "text-bg-{$color}"]) }}>{{ $slot }}</span>
