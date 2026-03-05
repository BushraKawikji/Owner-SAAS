<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.create_account_btn') }} — {{ config('app.name', 'Restaurant') }}</title>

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

            <h1 class="text-center fw-bold mb-1" style="font-size: 1.65rem;">{{ __('messages.create_account_heading') }}</h1>
            <p class="text-center text-muted mb-4" style="font-size: 0.92rem;">{{ __('messages.create_account_subtitle') }}</p>

            <form method="POST" action="{{ route('register', ['locale' => app()->getLocale()]) }}" id="registerForm" novalidate>
                @csrf

                {{-- Full Name --}}
                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold" style="font-size: 0.88rem;">{{ __('messages.full_name') }}</label>
                    <div class="input-group">
                        <span class="input-group-text text-muted">
                            <i class="bi bi-person"></i>
                        </span>
                        <input id="name" type="text" name="name" value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror" placeholder="John Doe" required
                            autofocus>
                    </div>
                    @error('name')
                        <div class="text-danger mt-1" style="font-size: 0.8rem;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Email Address --}}
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold" style="font-size: 0.88rem;">{{ __('messages.email_address') }}</label>
                    <div class="input-group">
                        <span class="input-group-text text-muted">
                            <i class="bi bi-envelope"></i>
                        </span>
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror" placeholder="john@example.com"
                            required>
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
                            class="form-control @error('password') is-invalid @enderror" placeholder="••••••••" required
                            minlength="8" autocomplete="new-password">
                        <button type="button" class="input-group-text text-muted register-eye-toggle"
                            data-target="password" tabindex="-1">
                            <i class="bi bi-eye-slash"></i>
                        </button>
                    </div>
                    <div class="mt-2" id="strengthMeter" style="display: none;">
                        <div class="d-flex gap-1">
                            <div class="register-strength-bar rounded-pill" id="str1"></div>
                            <div class="register-strength-bar rounded-pill" id="str2"></div>
                            <div class="register-strength-bar rounded-pill" id="str3"></div>
                            <div class="register-strength-bar rounded-pill" id="str4"></div>
                        </div>
                        <small class="fw-semibold mt-1 d-block" id="strengthLabel"
                            style="font-size: 0.78rem;">&nbsp;</small>
                    </div>
                    @error('password')
                        <div class="text-danger mt-1" style="font-size: 0.8rem;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Confirm Password --}}
                <div class="mb-4">
                    <label for="password_confirmation" class="form-label fw-semibold"
                        style="font-size: 0.88rem;">{{ __('messages.confirm_password') }}</label>
                    <div class="input-group">
                        <span class="input-group-text text-muted">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input id="password_confirmation" type="password" name="password_confirmation"
                            class="form-control" placeholder="••••••••" required>
                        <button type="button" class="input-group-text text-muted register-eye-toggle"
                            data-target="password_confirmation" tabindex="-1">
                            <i class="bi bi-eye-slash"></i>
                        </button>
                    </div>
                </div>

                {{-- Submit --}}
                <button type="submit" class="btn btn-order-online d-block w-100 py-2 fw-semibold"
                    style="font-size: 0.95rem; border-radius: 28px;">
                    {{ __('messages.create_account_btn') }} <span class="ms-1">&rarr;</span>
                </button>

                {{-- Terms --}}
                <p class="text-center text-muted mt-3 mb-0" style="font-size: 0.8rem;">
                    {{ __('messages.terms_agreement') }}
                    <a href="#" class="text-decoration-none fw-semibold"
                        style="color: var(--color-primary);">{{ __('messages.terms') }}</a> and
                    <a href="#" class="text-decoration-none fw-semibold"
                        style="color: var(--color-primary);">{{ __('messages.privacy_policy') }}</a>.
                </p>
            </form>

            {{-- Sign in link --}}
            <p class="text-center mt-4 mb-0" style="font-size: 0.88rem;">
                {{ __('messages.already_have_account') }}
                <a href="{{ route('login', ['locale' => app()->getLocale()]) }}" class="fw-semibold text-decoration-none"
                    style="color: var(--color-primary);">{{ __('messages.sign_in') }}</a>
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

            const pw = document.getElementById('password');
            const bars = [
                document.getElementById('str1'),
                document.getElementById('str2'),
                document.getElementById('str3'),
                document.getElementById('str4')
            ];
            const label = document.getElementById('strengthLabel');
            const meter = document.getElementById('strengthMeter');

            const colors = {
                weak: '#ef4444',
                fair: '#f59e0b',
                good: '#22c55e',
                strong: '#16a34a'
            };

            var strengthLabels = {
                0: {
                    text: '',
                    color: '#999'
                },
                1: {
                    text: @json(__('messages.weak_password')),
                    color: colors.weak
                },
                2: {
                    text: @json(__('messages.fair_password')),
                    color: colors.fair
                },
                3: {
                    text: @json(__('messages.good_password')),
                    color: colors.good
                },
                4: {
                    text: @json(__('messages.strong_password')),
                    color: colors.strong
                }
            };

            function score(val) {
                let s = 0;
                if (val.length >= 8) s++;
                if (/[a-z]/.test(val) && /[A-Z]/.test(val)) s++;
                if (/\d/.test(val)) s++;
                if (/[^a-zA-Z0-9]/.test(val)) s++;
                return s;
            }

            pw.addEventListener('input', function() {
                const v = pw.value;

                if (v.length === 0) {
                    meter.style.display = 'none';
                    return;
                }

                meter.style.display = 'block';
                const s = Math.max(score(v), 1);
                const info = strengthLabels[s];

                bars.forEach(function(bar, i) {
                    bar.style.background = i < s ? info.color : '#e5e7eb';
                });

                label.textContent = info.text || '\u00A0';
                label.style.color = info.color;
            });
        });
    </script>
</body>

</html>
