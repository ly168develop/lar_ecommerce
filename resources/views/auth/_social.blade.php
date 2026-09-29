{{-- "Continue with Google / Facebook" buttons; renders nothing until a provider has credentials. --}}
@php($providers = \App\Support\SocialProviders::available())

@if ($providers)
    <div class="d-grid gap-2">
        @foreach ($providers as $key => $label)
            <a href="{{ route('social.redirect', $key) }}" class="btn btn-outline-secondary d-flex align-items-center justify-content-center gap-2" data-no-loading>
                <i class="bi bi-{{ $key }} {{ $key === 'google' ? 'text-danger' : 'text-primary' }}" aria-hidden="true"></i>
                Tiếp tục với {{ $label }}
            </a>
        @endforeach
    </div>
    <div class="d-flex align-items-center gap-2 my-3 text-body-secondary small" role="separator">
        <hr class="flex-grow-1 m-0"><span>hoặc</span><hr class="flex-grow-1 m-0">
    </div>
@endif
