<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · LabTrack</title>
    @include('partials.theme-init')
    @include('partials.favicon')
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=13">
</head>
<body>
<main class="login-right" style="min-height:100vh">
    <div class="login-card text-center">
        <img src="{{ asset(config('labtrack.logo')) }}" alt="" class="card-seal mb-3">
        <div class="confirm-icon mx-auto mb-3 bg-soft-@yield('tone', 'warning')"><i class="bi @yield('icon', 'bi-exclamation-triangle')" aria-hidden="true"></i></div>
        <h1 class="h4 fw-bold mb-2">@yield('heading')</h1>
        <p class="text-muted mb-4">@yield('message')</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-light">Go back</a>
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary">{{ auth()->check() ? 'Go to the dashboard' : 'Sign in' }}</a>
        </div>
        <p class="cell-sub mt-4 mb-0">Error @yield('code') · If this keeps happening, tell the laboratory custodian or the administrator.</p>
    </div>
</main>
</body>
</html>
