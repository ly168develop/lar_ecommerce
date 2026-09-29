@props(['caption' => null])

<table {{ $attributes->class(['table', 'table-hover', 'align-middle', 'mb-0']) }}>
    @if ($caption) <caption class="visually-hidden">{{ $caption }}</caption> @endif
    @isset($head)
        <thead class="table-light"><tr>{{ $head }}</tr></thead>
    @endisset
    <tbody>{{ $slot }}</tbody>
</table>
