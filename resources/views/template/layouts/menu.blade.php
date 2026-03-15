<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('messages.menu') }} — {{ config('app.name', 'Restaurant') }}</title>
    <meta name="description" content="{{ $metaDescription ?? __('messages.meta_description', ['name' => config('app.name', 'Restaurant')]) }}">

    <style>
        @if(app()->getLocale() === 'ar')
        @font-face{font-family:'Tajawal';font-style:normal;font-weight:400;font-display:swap;src:url('/fonts/tajawal/tajawal-400-arabic.woff2') format('woff2')}
        @font-face{font-family:'Tajawal';font-style:normal;font-weight:700;font-display:swap;src:url('/fonts/tajawal/tajawal-700-arabic.woff2') format('woff2')}
        @else
        @font-face{font-family:'Inter';font-style:normal;font-weight:400;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @font-face{font-family:'Inter';font-style:normal;font-weight:600;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @font-face{font-family:'Inter';font-style:normal;font-weight:800;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @endif
        :root,html[lang="en"]{--font-display:'Inter',system-ui,-apple-system,sans-serif;--font-body:'Inter',system-ui,-apple-system,sans-serif}
        html[lang="ar"]{--font-display:'Tajawal',system-ui,-apple-system,sans-serif;--font-body:'Tajawal',system-ui,-apple-system,sans-serif}
        :root{--color-primary:{{ $brandColors['primary'] }};--color-primary-hover:{{ $brandColors['primaryHover'] }};--color-primary-light:{{ $brandColors['primaryLight'] }};--color-primary-rgb:{{ $brandColors['primaryRgb'] }};--color-dark:#1a1a1a;--color-white:#fff;--color-muted:#595f66}
        *,::after,::before{box-sizing:border-box}body{margin:0;font-family:var(--font-body);color:var(--color-dark);overflow-x:hidden;line-height:1.5}
        img,svg{display:block;max-width:100%}img{height:auto}a{color:inherit}button{font-family:inherit}h1,h2,h3,h4,h5,h6,p{margin:0}
    </style>

    @include('template.partials.font-preload')

    @include('template.partials.vite-assets', ['cssEntry' => 'resources/css/template-menu.css'])
</head>

<body class="menu-page-body">

    {{-- Sticky menu header --}}
    @include('template.pages.partials.menu-header')

    <div class="menu-page" id="menuPage">
        {{-- Desktop sidebar --}}
        <aside class="menu-sidebar" id="menuSidebar">
            <div class="menu-sidebar__inner">
                <div class="menu-sidebar__search">
                    <div class="menu-sidebar__search-wrap">
                        <x-icon name="search" class="menu-sidebar__search-icon" />
                        <input type="text" class="menu-sidebar__search-input" id="menuSearchDesktop"
                            placeholder="{{ __('messages.search_menu') }}" aria-label="{{ __('messages.search_menu') }}" autocomplete="off">
                    </div>
                </div>
                <nav class="menu-sidebar__nav" id="sidebarNav">
                    {{-- Filled by JS from category sections --}}
                </nav>
            </div>
        </aside>

        {{-- Mobile horizontal category bar --}}
        <div class="menu-categories-bar" id="menuCategoriesBar">
            <div class="menu-categories-bar__inner">
                <button class="menu-categories-bar__search-btn" id="mobileSearchToggle" aria-label="{{ __('messages.search_menu') }}">
                    <x-icon name="search" />
                </button>
                <div class="menu-categories-bar__list" id="mobileCategoryList">
                    {{-- Filled by JS --}}
                </div>
            </div>
            <div class="menu-categories-bar__search-panel" id="mobileSearchPanel">
                <div class="menu-categories-bar__search-wrap">
                    <x-icon name="search" class="menu-sidebar__search-icon" />
                    <input type="text" class="menu-sidebar__search-input" id="menuSearchMobile"
                        placeholder="{{ __('messages.search_menu') }}" aria-label="{{ __('messages.search_menu') }}" autocomplete="off">
                    <button class="menu-categories-bar__search-close" id="mobileSearchClose" aria-label="{{ __('messages.close_search') }}">
                        <x-icon name="x-lg" />
                    </button>
                </div>
            </div>
        </div>

        {{-- Main menu content --}}
        <main class="menu-content" id="menuContent">
            @yield('content')
        </main>
    </div>

    {{-- Mobile sticky bottom bar --}}
    <div class="menu-mobile-bottom" id="menuMobileBottom">
        <button type="button" class="btn-order-online menu-mobile-bottom__btn" id="mobileCartBtn" aria-label="{{ __('messages.cart') }}">
            <span id="mobileCartText">{{ __('messages.order_online') }}</span>
        </button>
    </div>

    @stack('scripts')
</body>

</html>
