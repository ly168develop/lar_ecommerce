@php
    $bag = $errors->review;
    $current = (int) old('rating', $review?->rating ?? 0);
@endphp

@if ($bag->any())
    <x-ui.alert type="danger"><ul class="mb-0">@foreach ($bag->all() as $message)<li>{{ $message }}</li>@endforeach</ul></x-ui.alert>
@endif

<fieldset class="mb-3">
    <legend class="form-label fs-6">Số sao <span class="text-danger" aria-hidden="true">*</span></legend>
    <div class="d-flex flex-wrap gap-3">
        @foreach (range(5, 1) as $star)
            <div class="form-check">
                <input class="form-check-input" type="radio" name="rating" id="{{ $prefix }}rating-{{ $star }}" value="{{ $star }}" @checked($current === $star) required>
                <label class="form-check-label" for="{{ $prefix }}rating-{{ $star }}">{{ $star }} <i class="bi bi-star-fill text-warning" aria-hidden="true"></i></label>
            </div>
        @endforeach
    </div>
</fieldset>
<x-ui.input name="title" :id="$prefix.'title'" label="Tiêu đề" :value="$review?->title" maxlength="100" />
<x-ui.textarea name="body" :id="$prefix.'body'" label="Nhận xét" :value="$review?->body" rows="4" maxlength="2000" hint="Tối đa 2000 ký tự." />
