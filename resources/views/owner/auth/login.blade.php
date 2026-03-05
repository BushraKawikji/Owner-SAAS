<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.sign_in') }} — {{ config('app.name', 'Restaurant') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if(app()->getLocale() === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&family=Playfair+Display:wght@700;800;900&display=swap" rel="stylesheet">
    @else
        <link
            href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800;900&family=Inter:wght@400;500;600;700&display=swap"
            rel="stylesheet">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
                    <label for="email" class="form-label fw-semibold" style="font-size: 0.88rem;">{{ __('messages.email_address') }}</label>
                    <div class="input-group">
                        <span class="input-group-text text-muted">
                            <i class="bi bi-envelope"></i>
                        </span>
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror" placeholder="john@example.com"
                            required autofocus>
                    </div>
                    @error('email')
                        <div class="text-danger mt-1" style="font-size: 0.8rem;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Password --}}
                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold" style="font-size: 0.88rem;">{{ __('messages.password') }}</label>
                    <div class="input-group">
                        <span class="input-group-text text-muted">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input id="password" type="password" name="password"
                            class="form-control @error('password') is-invalid @enderror" placeholder="••••••••"
                            required>
                        <button type="button" class="input-group-text text-muted register-eye-toggle"
                            data-target="password" tabindex="-1">
                            <i class="bi bi-eye-slash"></i>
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
                        <a href="{{ route('password.request', ['locale' => app()->getLocale()]) }}" class="text-decoration-none fw-semibold"
                            style="font-size: 0.82rem; color: var(--color-primary);">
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
                    var icon = btn.querySelector('i');
                    var isHidden = input.type === 'password';
                    input.type = isHidden ? 'text' : 'password';
                    icon.className = isHidden ? 'bi bi-eye' : 'bi bi-eye-slash';
                });
            });
        });
    </script>
</body>

</html>
