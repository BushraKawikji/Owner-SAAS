<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Restaurant') }}</title>
    <meta name="description" content="{{ $metaDescription ?? __('messages.meta_description', ['name' => config('app.name', 'Restaurant')]) }}">

    {{-- LCP: preload hero image first so it is discovered before other resources --}}
    @hasSection('hero_preload')
        @yield('hero_preload')
    @endif

    <style>
        @if(app()->getLocale() === 'ar')
        @font-face{font-family:'Tajawal';font-style:normal;font-weight:400;font-display:swap;src:url('/fonts/tajawal/tajawal-400-arabic.woff2') format('woff2')}
        @font-face{font-family:'Tajawal';font-style:normal;font-weight:700;font-display:swap;src:url('/fonts/tajawal/tajawal-700-arabic.woff2') format('woff2')}
        @font-face{font-family:'Tajawal';font-style:normal;font-weight:800;font-display:swap;src:url('/fonts/tajawal/tajawal-800-arabic.woff2') format('woff2')}
        @else
        @font-face{font-family:'Inter';font-style:normal;font-weight:400;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @font-face{font-family:'Inter';font-style:normal;font-weight:600;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @font-face{font-family:'Inter';font-style:normal;font-weight:700;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @font-face{font-family:'Inter';font-style:normal;font-weight:800;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @endif
        :root,html[lang="en"]{--font-display:'Inter',system-ui,-apple-system,sans-serif;--font-body:'Inter',system-ui,-apple-system,sans-serif}
        html[lang="ar"]{--font-display:'Tajawal',system-ui,-apple-system,sans-serif;--font-body:'Tajawal',system-ui,-apple-system,sans-serif}
        :root{--color-primary:{{ $brandColors['primary'] }};--color-primary-hover:{{ $brandColors['primaryHover'] }};--color-primary-light:{{ $brandColors['primaryLight'] }};--color-primary-rgb:{{ $brandColors['primaryRgb'] }};--color-dark:#1a1a1a;--color-white:#fff;--color-muted:#595f66;--header-height:72px}
        *,::after,::before{box-sizing:border-box}
        body{margin:0;font-family:var(--font-body);color:var(--color-dark);overflow-x:hidden;line-height:1.5}
        img,svg{display:block;max-width:100%}img{height:auto}a{color:inherit}button{font-family:inherit}h1,h2,h3,h4,h5,h6,p{margin:0}
        .mobile-bottom-bar{position:fixed;bottom:0;left:0;right:0;z-index:1040;background:#fff;border-radius:16px 16px 0 0;padding:.65rem .75rem;box-shadow:0 -1px 4px rgba(0,0,0,.06)}
        .mobile-bottom-bar__btn{display:flex;width:100%;text-align:center;font-size:.95rem;padding:.7rem 1rem;border:none}
        @media(min-width:992px){.mobile-bottom-bar{display:none}}
        .site-header{position:fixed;top:0;left:0;right:0;height:var(--header-height);background:rgba(255,255,255,.87);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);box-shadow:0 1px 4px rgba(0,0,0,.06);z-index:1050;display:flex;align-items:center}
        .site-header__container{width:100%;max-width:1180px;margin:0 auto;padding:0 .75rem;display:flex;align-items:center}
        .site-header__logo{display:inline-flex;text-decoration:none;flex-shrink:0}
        .site-header__nav{display:none;align-items:center;gap:.75rem;margin-left:auto}
        .site-header__mobile-controls{display:flex;align-items:center;gap:.5rem;margin-left:auto}
        @media(min-width:992px){.site-header__nav{display:flex}.site-header__mobile-controls{display:none}}
        .header-logo{height:3.125rem;width:auto;object-fit:contain}
        .hero{position:relative;width:100%;min-height:100vh;display:flex;align-items:flex-end;padding-top:var(--header-height);overflow:hidden;background:#111}
        .hero__img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center center;z-index:0}
        .hero__overlay{position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.72) 0%,rgba(0,0,0,.35) 40%,rgba(0,0,0,.05) 70%,transparent 100%);z-index:1}
        .hero__content{position:relative;z-index:2;box-sizing:border-box;width:100%;max-width:1180px;margin-left:auto;margin-right:auto;padding-left:1.5rem;padding-right:1.5rem;padding-bottom:5rem}
        .hero__headline{font-family:var(--font-display);font-weight:800;font-size:clamp(2.4rem,5vw,3.75rem);line-height:1.12;color:var(--color-white);margin-bottom:1.75rem}
        .btn-order-online{background-color:var(--color-primary);color:var(--color-white);font-weight:600;font-size:.95rem;border:2px solid var(--color-primary);border-radius:10px;padding:.55rem 1.25rem;white-space:nowrap;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:.5rem}
        [dir="rtl"] .hero__content{text-align:right}
        @media(max-width:991.98px){:root{--header-height:60px}.header-logo{height:40px}.hero{min-height:70vh}.hero__headline{font-size:clamp(1.75rem,7vw,2.5rem)}.hero__content{padding-bottom:2.5rem;padding-left:1.5rem;padding-right:1.5rem}}
    </style>

    @include('template.partials.font-preload')

    @include('template.partials.vite-assets')
</head>

<body>
    @include('template.partials.header')

    <main>
        @yield('content')
    </main>

    @include('template.partials.footer')

    <div class="mobile-bottom-bar">
        <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn-order-online mobile-bottom-bar__btn">
            {{ __('messages.order_online') }}
        </a>
    </div>

    @stack('scripts')

    <script>
        (function() {
            var header = document.querySelector('.site-header');
            var hero = document.querySelector('.hero');
            if (!header) return;

            var threshold = 50;
            function calcThreshold() {
                threshold = hero ? hero.offsetHeight - header.offsetHeight : 50;
            }

            function onScroll() {
                if (window.scrollY > threshold) {
                    header.classList.add('scrolled');
                } else {
                    header.classList.remove('scrolled');
                }
            }

            requestAnimationFrame(calcThreshold);
            window.addEventListener('scroll', onScroll, { passive: true });
            window.addEventListener('resize', function() { requestAnimationFrame(calcThreshold); }, { passive: true });
        })();
    </script>
</body>

</html>
