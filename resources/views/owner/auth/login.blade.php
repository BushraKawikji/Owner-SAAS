<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.sign_in') }} — {{ config('app.name', 'Restaurant') }}</title>

    <style>
        @if(app()->getLocale() === 'ar')
        @font-face{font-family:'Tajawal';font-style:normal;font-weight:400;font-display:swap;src:url('/fonts/tajawal/tajawal-400-arabic.woff2') format('woff2')}
        @font-face{font-family:'Tajawal';font-style:normal;font-weight:700;font-display:swap;src:url('/fonts/tajawal/tajawal-700-arabic.woff2') format('woff2')}
        @else
        @font-face{font-family:'Inter';font-style:normal;font-weight:400;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @font-face{font-family:'Inter';font-style:normal;font-weight:600;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @font-face{font-family:'Inter';font-style:normal;font-weight:700;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @endif
        :root,html[lang="en"]{--font-body:'Inter',system-ui,sans-serif}html[lang="ar"]{--font-body:'Tajawal',system-ui,sans-serif}
        :root{--color-primary:{{ $brandColors['primary'] }};--color-primary-hover:{{ $brandColors['primaryHover'] }};--color-primary-rgb:{{ $brandColors['primaryRgb'] }};--color-dark:#1a1a1a;--color-muted:#595f66}
        *,::after,::before{box-sizing:border-box}body{margin:0;font-family:var(--font-body);color:var(--color-dark);background:#f5f5f5;line-height:1.5}
        img,svg{display:block;max-width:100%}a{color:inherit}button{font-family:inherit}
    </style>

    @include('template.partials.font-preload')
    @include('template.partials.vite-assets', ['cssEntry' => 'resources/css/template-auth.css'])
</head>

<body>
    <section class="auth-page">
        <div class="register-card auth-card">

            <h1 class="auth-card__title">{{ __('messages.welcome_back') }}</h1>
            <p class="auth-card__subtitle">{{ __('messages.sign_in_subtitle') }}</p>

            @if (session('status'))
                <div class="auth-alert auth-alert--success">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login', ['locale' => app()->getLocale()]) }}" novalidate>
                @csrf

                <div class="auth-field">
                    <label for="email" class="auth-field__label">{{ __('messages.email_address') }}</label>
                    <div class="auth-input-group">
                        <span class="auth-input-group__icon"><x-icon name="envelope" /></span>
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                            class="auth-input-group__input @error('email') auth-input-group__input--invalid @enderror" placeholder="john@example.com" required autofocus>
                    </div>
                    @error('email')
                        <div class="auth-field__error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="password" class="auth-field__label">{{ __('messages.password') }}</label>
                    <div class="auth-input-group">
                        <span class="auth-input-group__icon"><x-icon name="lock" /></span>
                        <input id="password" type="password" name="password"
                            class="auth-input-group__input @error('password') auth-input-group__input--invalid @enderror" placeholder="••••••••" required>
                        <button type="button" class="auth-input-group__icon auth-input-group__icon--btn register-eye-toggle" data-target="password"
                            tabindex="-1" aria-label="{{ __('messages.toggle_password_visibility') }}">
                            <x-icon name="eye-slash" />
                        </button>
                    </div>
                    @error('password')
                        <div class="auth-field__error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="auth-row">
                    <label class="auth-check">
                        <input type="checkbox" name="remember" class="auth-check__input" {{ old('remember') ? 'checked' : '' }}>
                        <span class="auth-check__label">{{ __('messages.remember_me') }}</span>
                    </label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request', ['locale' => app()->getLocale()]) }}" class="auth-link">
                            {{ __('messages.forgot_password') }}
                        </a>
                    @endif
                </div>

                <button type="submit" class="btn-order-online auth-submit">
                    {{ __('messages.sign_in_btn') }} <span>&rarr;</span>
                </button>
            </form>

            <p class="auth-card__footer">
                {{ __('messages.no_account') }}
                <a href="{{ route('register', ['locale' => app()->getLocale()]) }}" class="auth-link">{{ __('messages.create_one') }}</a>
            </p>
        </div>
    </section>

    <script>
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
    </script>
</body>

</html>
