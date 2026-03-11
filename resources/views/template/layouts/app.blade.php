<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Restaurant') }}</title>
    <meta name="description" content="{{ $metaDescription ?? __('messages.meta_description', ['name' => config('app.name', 'Restaurant')]) }}">

    @hasSection('hero_preload')
        @yield('hero_preload')
    @endif

    <style>
        :root{--color-primary:#D95F24;--color-primary-hover:#B84C1C;--color-dark:#1a1a1a;--color-white:#fff;--font-display:'Inter',system-ui,-apple-system,sans-serif;--font-body:'Inter',system-ui,-apple-system,sans-serif;--header-height:72px}
        [dir="rtl"]{--font-display:'Tajawal',system-ui,-apple-system,sans-serif;--font-body:'Tajawal',system-ui,-apple-system,sans-serif}
        *,::after,::before{box-sizing:border-box}
        body{margin:0;font-family:var(--font-body);color:var(--color-dark);overflow-x:hidden}
        .container{width:100%;max-width:1180px;padding-right:calc(var(--bs-gutter-x, 1.5rem)*.5);padding-left:calc(var(--bs-gutter-x, 1.5rem)*.5);margin-right:auto;margin-left:auto}
        .position-relative{position:relative!important}
        .fw-semibold{font-weight:600!important}
        .text-white{color:#fff!important}
        .mb-0{margin-bottom:0!important}
        .mb-2{margin-bottom:.5rem!important}
        .d-none{display:none!important}
        .d-flex{display:flex!important}
        .align-items-center{align-items:center!important}
        .fixed-top{position:fixed;top:0;right:0;left:0;z-index:1030}
        @media(min-width:992px){.d-lg-inline-block{display:inline-block!important}.d-lg-none{display:none!important}}
        .navbar{--bs-navbar-padding-y:0.5rem;--bs-navbar-padding-x:0;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;padding:var(--bs-navbar-padding-y) var(--bs-navbar-padding-x)}
        .site-header{height:var(--header-height);background:rgba(255,255,255,.87);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);box-shadow:0 1px 4px rgba(0,0,0,.06);z-index:1050}
        .header-logo{height:3.125rem;width:auto;object-fit:contain}
        .hero{position:relative;width:100%;min-height:100vh;display:flex;align-items:flex-end;padding-top:var(--header-height);overflow:hidden;background:#111}
        .hero__img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center center;z-index:0}
        .hero__overlay{position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.72) 0%,rgba(0,0,0,.35) 40%,rgba(0,0,0,.05) 70%,transparent 100%);z-index:1}
        .hero__content{padding-bottom:5rem;z-index:2}
        .hero__headline{font-family:var(--font-display);font-weight:800;font-size:clamp(2.4rem,5vw,3.75rem);line-height:1.12;color:var(--color-white);margin-bottom:1.75rem}
        .btn.btn-order-online,.btn-order-online{background-color:var(--color-primary)!important;color:var(--color-white)!important;font-weight:600;font-size:.95rem;border:2px solid var(--color-primary)!important;border-radius:10px;padding:.55rem 1.25rem;white-space:nowrap;text-decoration:none;display:inline-block}
        [dir="rtl"] .hero__content{text-align:right}
        @media(max-width:991.98px){:root{--header-height:60px}.header-logo{height:40px}.hero{min-height:70vh}.hero__headline{font-size:clamp(1.75rem,7vw,2.5rem)}.hero__content{padding-bottom:2.5rem}}
    </style>

    @if (app()->getLocale() === 'ar')
        <link rel="preload" href="/fonts/tajawal/tajawal-400-arabic.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/tajawal/tajawal-800-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @else
        <link rel="preload" href="/fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    @endif

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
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
        <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}"
            class="btn btn-order-online d-block w-100 text-center fw-semibold border-0"
            style="font-size: 0.95rem; padding: 0.7rem 1rem;">
            {{ __('messages.order_online') }}
        </a>
    </div>

    @stack('scripts')

    <script>
        (function() {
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

            window.addEventListener('scroll', onScroll, {
                passive: true
            });
            onScroll();
        })();
    </script>
</body>

</html>
