<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f3b22">
    <title>Choose a new password · LabTrack</title>
    @include('partials.theme-init')
    @include('partials.favicon')
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=13">
</head>
<body>
<div class="login-right" style="min-height:100vh">
    @include('partials.theme-switch', ['class' => 'login-theme'])
    <div class="login-card">
        <div class="d-flex align-items-center gap-2 mb-3">
            <img src="{{ asset(config('labtrack.logo')) }}" alt="" class="card-seal">
            <div>
                <div class="fw-bold" style="color:var(--lt-primary)">LabTrack</div>
                <div class="small text-muted">{{ config('labtrack.school_name') }}</div>
            </div>
        </div>
        <h1 class="h4 fw-bold mb-1">Choose your own password</h1>
        <p class="text-muted small mb-4">Hi {{ $user->name }}. Your account is using a temporary password. Please replace it before continuing.</p>

        @if ($errors->any())
            <div class="alert alert-danger py-2 small" role="alert">
                <ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label" for="current_password">Temporary (current) password</label>
                <input id="current_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password" autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">New password</label>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password" minlength="8">
                <div class="cell-sub mt-1">At least 8 characters. Use a phrase that is easy for you to remember.</div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
            </div>
            <button class="btn btn-primary w-100 py-2 fw-semibold">Save and continue</button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="text-center mt-3">@csrf
            <button class="btn btn-link btn-sm text-muted">Log out</button>
        </form>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}?v=10"></script>
</body>
</html>
