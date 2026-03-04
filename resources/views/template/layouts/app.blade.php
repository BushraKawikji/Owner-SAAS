<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Restaurant') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if(app()->getLocale() === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    @include('template.partials.header')

    <main>
        @yield('content')
    </main>

    @include('template.partials.footer')

    {{-- Mobile sticky bottom bar --}}
    <div class="mobile-bottom-bar d-lg-none position-fixed bottom-0 start-0 end-0 bg-white shadow-sm"
        style="z-index: 1040; border-radius: 16px 16px 0 0; padding: 0.65rem 0.75rem;">
        <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn btn-order-online d-block w-100 text-center fw-semibold border-0"
            style="font-size: 0.95rem; padding: 0.7rem 1rem;">
            {{ __('messages.order_online') }}
        </a>
    </div>

    @stack('scripts')

    <script>
    (function () {
        var header = document.querySelector('.site-header');
        var hero = document.querySelector('.hero');
        if (!header) return;

        function onScroll() {
            var threshold = hero ? hero.offsetHeight - header.offsetHeight : 50;
            if (window.scrollY > threshold) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    })();
    </script>
</body>

</html>
