<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f3b22">
    <title>Sign in · LabTrack</title>
    @include('partials.theme-init')
    @include('partials.favicon')
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=13">
</head>
<body>
<div class="login-wrap">
    <section class="login-left">
        <img src="{{ asset(config('labtrack.logo_large')) }}" alt="{{ config('labtrack.school_name') }} logo" class="login-seal">
        <h1>Computer<br>Laboratory<br><span>Management</span> System</h1>
        <p>Keep equipment records, maintenance reports, and laboratory bookings organized in one simple system.</p>
        <p class="small mt-4 mb-0 login-foot">{{ config('labtrack.lab_name') }} · {{ config('labtrack.school_name') }}</p>
    </section>
    <section class="login-right">
        @include('partials.theme-switch', ['class' => 'login-theme'])
        <div class="login-card">
            <div class="d-flex align-items-center gap-2 mb-3">
                <img src="{{ asset(config('labtrack.logo')) }}" alt="" class="card-seal">
                <div>
                    <div class="fw-bold" style="color:var(--lt-primary)">LabTrack</div>
                    <div class="small text-muted">{{ config('labtrack.school_name') }}</div>
                </div>
            </div>
            <h2 class="h4 fw-bold mb-1">Welcome back</h2>
            <p class="text-muted small mb-4">Sign in to access the laboratory records.</p>

            @if (session('success'))
                <div class="alert alert-success py-2 small">{{ session('success') }}</div>
            @endif
            @error('login')
                <div class="alert alert-danger py-2 small" role="alert"><i class="bi bi-x-circle me-1"></i>{{ $message }}</div>
            @enderror

            <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="login">Username or Email Address</label>
                    <input id="login" name="login" class="form-control @error('login') is-invalid @enderror" value="{{ old('login') }}" required autofocus autocomplete="username">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <input id="password" type="password" name="password" class="form-control" required autocomplete="current-password">
                        <button type="button" class="btn btn-light" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.firstElementChild.classList.toggle('bi-eye');this.firstElementChild.classList.toggle('bi-eye-slash')" aria-label="Show password"><i class="bi bi-eye"></i></button>
                    </div>
                    @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                        <label class="form-check-label small" for="remember">Remember me</label>
                    </div>
                    <span class="small text-muted" title="Ask the Administrator to reset your password.">Forgot password? Ask the admin.</span>
                </div>
                <button class="btn btn-primary w-100 py-2 fw-semibold">Sign In</button>
            </form>
        </div>
    </section>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}?v=10"></script>
</body>
</html>
