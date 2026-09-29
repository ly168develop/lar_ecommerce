{{-- Chart.js canvas. Chart.js is loaded on demand by app.js; an accessible table lives beside each chart. --}}
@props(['id', 'type' => 'line', 'labels', 'datasets', 'format' => 'number', 'label', 'height' => 260])

<div class="position-relative" style="height: {{ $height }}px">
    {{-- {{ }} escapes quotes, so the JSON is safe inside the attribute and decoded again by the browser. --}}
    <canvas id="{{ $id }}" role="img" aria-label="{{ $label }}"
            data-chart="{{ json_encode(['type' => $type, 'labels' => $labels, 'datasets' => $datasets, 'format' => $format], JSON_UNESCAPED_UNICODE) }}"></canvas>
</div>
