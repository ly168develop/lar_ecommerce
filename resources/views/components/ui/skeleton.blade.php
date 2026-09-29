@props(['lines' => 3])

<div class="placeholder-glow" aria-hidden="true">
    @for ($i = 0; $i < $lines; $i++)
        <span class="placeholder col-{{ [12, 9, 6][$i % 3] }} d-block mb-2"></span>
    @endfor
</div>
