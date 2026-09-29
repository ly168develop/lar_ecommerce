@extends('layouts.base')

@section('body-class', 'd-flex flex-column min-vh-100')
@section('robots', 'noindex,nofollow')

@section('body')
    <header class="container py-4">
        <a href="{{ route('home') }}" class="brand">{{ \App\Helpers\Settings::get('store.name') }}</a>
    </header>
    <main id="main" class="container flex-grow-1 d-flex justify-content-center align-items-start pb-5">
        <div class="auth-card">
            <h1 class="h3 mb-1">@yield('heading')</h1>
            @hasSection('lead')
                <p class="text-body-secondary mb-4">@yield('lead')</p>
            @endif
            <x-ui.flash />
            @yield('content')
        </div>
    </main>
@endsection
