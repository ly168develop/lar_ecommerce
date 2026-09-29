<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100">
    <main class="text-center">
        <h1 class="h3">{{ config('app.name') }}</h1>
        <p class="text-body-secondary mb-0">Laravel {{ app()->version() }} · Bootstrap 5.3</p>
    </main>
</body>
</html>
