@props(['type' => 'info'])

<div {{ $attributes->class(['alert', "alert-{$type}"]) }} role="{{ in_array($type, ['danger', 'warning']) ? 'alert' : 'status' }}">
    {{ $slot }}
</div>
