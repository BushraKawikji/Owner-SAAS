<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.sign_in') }} — {{ config('app.name', 'Restaurant') }}</title>

    @if(app()->getLocale() === 'ar')
        <link rel="preload" href="/fonts/tajawal/tajawal-400-arabic.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/tajawal/tajawal-800-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @else
        <link rel="preload" href="/fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    @endif

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
</head>

<body class="bg-light">
    <section class="d-flex align-items-center justify-content-center" style="min-height: 100vh; padding: 2rem 1rem;">
        <div class="register-card bg-white rounded-4 shadow-sm p-4 p-sm-5 w-100" style="max-width: 460px;">

            <h1 class="text-center fw-bold mb-1" style="font-size: 1.65rem;">{{ __('messages.welcome_back') }}</h1>
            <p class="text-center text-muted mb-4" style="font-size: 0.92rem;">{{ __('messages.sign_in_subtitle') }}</p>

            @if (session('status'))
                <div class="alert alert-success text-center py-2" style="font-size: 0.85rem;">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login', ['locale' => app()->getLocale()]) }}" novalidate>
                @csrf

                {{-- Email Address --}}
<div class="mb-3">
    <label for="email" class="form-label fw-semibold"
        style="font-size: 0.88rem;">{{ __('messages.email_address') }}</label>
    <div class="input-group">
        <span class="input-group-text text-muted">
            <x-icon name="envelope" />
        </span>
        <input id="email" type="email" name="email" value="{{ old('email') }}"
            class="form-control @error('email') is-invalid @enderror" placeholder="john@example.com" required autofocus>
    </div>
    @error('email')
        <div class="text-danger mt-1" style="font-size: 0.8rem;">{{ $message }}</div>
    @enderror
</div>

{{-- Password --}}
<div class="mb-3">
    <label for="password" class="form-label fw-semibold"
        style="font-size: 0.88rem;">{{ __('messages.password') }}</label>
    <div class="input-group">
        <span class="input-group-text text-muted">
            <x-icon name="lock" />
        </span>
        <input id="password" type="password" name="password"
            class="form-control @error('password') is-invalid @enderror" placeholder="••••••••" required>
        <button type="button" class="input-group-text text-muted register-eye-toggle" data-target="password"
            tabindex="-1" aria-label="{{ __('messages.toggle_password_visibility') }}">
            <x-icon name="eye-slash" />
        </button>
    </div>
    @error('password')
        <div class="text-danger mt-1" style="font-size: 0.8rem;">{{ $message }}</div>
    @enderror
</div>

{{-- Remember Me + Forgot Password --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="form-check mb-0">
        <input class="form-check-input" type="checkbox" name="remember" id="remember"
            {{ old('remember') ? 'checked' : '' }}>
        <label class="form-check-label" for="remember" style="font-size: 0.85rem;">
            {{ __('messages.remember_me') }}
        </label>
    </div>
    @if (Route::has('password.request'))
        <a href="{{ route('password.request', ['locale' => app()->getLocale()]) }}"
            class="text-decoration-none fw-semibold" style="font-size: 0.82rem; color: var(--color-primary);">
            {{ __('messages.forgot_password') }}
        </a>
    @endif
</div>

{{-- Submit --}}
<button type="submit" class="btn btn-order-online d-block w-100 py-2 fw-semibold"
    style="font-size: 0.95rem; border-radius: 28px;">
    {{ __('messages.sign_in_btn') }} <span class="ms-1">&rarr;</span>
</button>
</form>

{{-- Register link --}}
<p class="text-center mt-4 mb-0" style="font-size: 0.88rem;">
    {{ __('messages.no_account') }}
    <a href="{{ route('register', ['locale' => app()->getLocale()]) }}" class="fw-semibold text-decoration-none"
        style="color: var(--color-primary);">{{ __('messages.create_one') }}</a>
</p>
</div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.register-eye-toggle').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var input = document.getElementById(btn.dataset.target);
                var svg = btn.querySelector('svg');
                var isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                svg.innerHTML = isHidden
                    ? '<path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>'
                    : '<path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7 7 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z"/><path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829"/><path d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z"/>';
            });
        });
    });
</script>
</body>

</html>
