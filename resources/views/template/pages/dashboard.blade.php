<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.dashboard') }} — {{ config('app.name', 'Restaurant') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-light">
<nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ url('/') }}">{{ config('app.name', 'Restaurant') }}</a>

        <div class="d-flex align-items-center gap-3">
            <span class="text-muted d-none d-sm-inline" style="font-size: 0.9rem;">{{ Auth::user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-dark btn-sm fw-semibold" style="border-radius: 8px;">
                    <i class="bi bi-box-arrow-right me-1"></i> {{ __('messages.log_out') }}
                </button>
            </form>
        </div>
    </div>
</nav>

<section class="py-5">
    <div class="container">
        <div class="bg-white rounded-4 shadow-sm p-4 p-sm-5" style="max-width: 700px;">
            <h1 class="fw-bold mb-2" style="font-size: 1.5rem;">{{ __('messages.dashboard') }}</h1>
            <p class="text-muted mb-0" style="font-size: 0.92rem;">{{ __('messages.logged_in_as') }} <strong>{{ Auth::user()->email }}</strong>.</p>
        </div>
    </div>
</section>
</body>

</html>
