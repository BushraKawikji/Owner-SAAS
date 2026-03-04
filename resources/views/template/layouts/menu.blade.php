<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('messages.menu') }} — {{ config('app.name', 'Restaurant') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if(app()->getLocale() === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
                        <i class="bi bi-search menu-sidebar__search-icon"></i>
                        <input type="text" class="form-control menu-sidebar__search-input" id="menuSearchDesktop"
                            placeholder="{{ __('messages.search_menu') }}" autocomplete="off">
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
                    <i class="bi bi-search"></i>
                </button>
                <div class="menu-categories-bar__list" id="mobileCategoryList">
                    {{-- Filled by JS --}}
                </div>
            </div>
            <div class="menu-categories-bar__search-panel" id="mobileSearchPanel">
                <div class="position-relative">
                    <i class="bi bi-search menu-sidebar__search-icon"></i>
                    <input type="text" class="form-control menu-sidebar__search-input" id="menuSearchMobile"
                        placeholder="{{ __('messages.search_menu') }}" autocomplete="off">
                    <button class="menu-categories-bar__search-close" id="mobileSearchClose" aria-label="{{ __('messages.close_search') }}">
                        <i class="bi bi-x-lg"></i>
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
        <button class="menu-mobile-bottom__btn" id="mobileCartBtn">
            <span id="mobileCartText">{{ __('messages.start_order') }}</span>
        </button>
    </div>

    @stack('scripts')
</body>

</html>
