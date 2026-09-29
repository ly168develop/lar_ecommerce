@php
    $toasts = collect();
    if (session('status')) {
        $toasts->push(['type' => 'success', 'message' => session('status')]);
    }
    // Business-rule errors (not tied to a form field) arrive under these keys.
    foreach (['user', 'role', 'notice', 'image'] as $key) {
        foreach ($errors->get($key) as $message) {
            $toasts->push(['type' => 'danger', 'message' => $message]);
        }
    }
@endphp

<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090" aria-live="polite" aria-atomic="true">
    @foreach ($toasts as $toast)
        <div class="toast align-items-center text-bg-{{ $toast['type'] }} border-0" role="{{ $toast['type'] === 'danger' ? 'alert' : 'status' }}"
             data-bs-delay="{{ $toast['type'] === 'danger' ? 8000 : 4000 }}">
            <div class="d-flex">
                <div class="toast-body">{{ $toast['message'] }}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
            </div>
        </div>
    @endforeach
</div>
