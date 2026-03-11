<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('messages.menu') }} — {{ config('app.name', 'Restaurant') }}</title>
    <meta name="description" content="{{ $metaDescription ?? __('messages.meta_description', ['name' => config('app.name', 'Restaurant')]) }}">

    @if(app()->getLocale() === 'ar')
        <link rel="preload" href="/fonts/tajawal/tajawal-400-arabic.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/tajawal/tajawal-800-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @else
        <link rel="preload" href="/fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    @endif

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
</head>

<body class="menu-page-body">

    {{-- Sticky menu header --}}
    @include('template.pages.partials.menu-header')

    <div class="menu-page" id="menuPage">
        {{-- Desktop sidebar --}}
        <aside class="menu-sidebar d-none d-lg-block" id="menuSidebar">
            <div class="menu-sidebar__inner">
                <div class="menu-sidebar__search">
                    <div class="position-relative">
                        <x-icon name="search" class="menu-sidebar__search-icon" />
                        <input type="text" class="form-control menu-sidebar__search-input" id="menuSearchDesktop"
                            placeholder="{{ __('messages.search_menu') }}" aria-label="{{ __('messages.search_menu') }}" autocomplete="off">
                    </div>
                </div>
                <nav class="menu-sidebar__nav" id="sidebarNav">
                    {{-- Filled by JS from category sections --}}
                </nav>
            </div>
        </aside>

        {{-- Mobile horizontal category bar --}}
        <div class="menu-categories-bar d-lg-none" id="menuCategoriesBar">
            <div class="menu-categories-bar__inner">
                <button class="menu-categories-bar__search-btn" id="mobileSearchToggle" aria-label="{{ __('messages.search_menu') }}">
                    <x-icon name="search" />
                </button>
                <div class="menu-categories-bar__list" id="mobileCategoryList">
                    {{-- Filled by JS --}}
                </div>
            </div>
            <div class="menu-categories-bar__search-panel" id="mobileSearchPanel">
                <div class="position-relative">
                    <x-icon name="search" class="menu-sidebar__search-icon" />
                    <input type="text" class="form-control menu-sidebar__search-input" id="menuSearchMobile"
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
    <div class="menu-mobile-bottom d-lg-none" id="menuMobileBottom">
        <button class="menu-mobile-bottom__btn" id="mobileCartBtn" aria-label="{{ __('messages.cart') }}">
            <span id="mobileCartText">{{ __('messages.start_order') }}</span>
        </button>
    </div>

    @stack('scripts')
</body>

</html>
