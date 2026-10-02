<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <title>@hasSection('title')@yield('title') · @endif{{ \App\Helpers\Settings::get('store.name') }}</title>
    @hasSection('description')
        <meta name="description" content="@yield('description')">
    @endif
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @endif
    @stack('head')
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="@yield('body-class')">
    <a href="#main" class="skip-link">Bỏ qua để đến nội dung chính</a>
    @yield('body')
</body>
</html>
