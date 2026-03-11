<header>
    <nav class="navbar navbar-expand-lg fixed-top site-header">
        <div class="container">

            {{-- Logo --}}
            @php
                $headerBiz = $business ?? (auth()->check() ? \App\Models\Business::where('user_id', auth()->id())->first() : null);
                $logoSrc = ($headerBiz && $headerBiz->logo)
                    ? (Str::startsWith($headerBiz->logo, ['http://', 'https://']) ? $headerBiz->logo : asset('storage/' . $headerBiz->logo))
                    : asset('images/logo.png');
            @endphp
            <a class="navbar-brand p-0" href="{{ locale_url('/') }}">
                <img src="{{ $logoSrc }}" alt="{{ config('app.name', 'Restaurant') }}" class="header-logo" width="150" height="50">
            </a>

            {{-- Desktop nav (lg+) --}}
            <div class="collapse navbar-collapse justify-content-end" id="mainNav">
                <div class="d-flex align-items-center gap-3">
                    <x-template::header-nav-link :href="route('menu', ['locale' => app()->getLocale()])">{{ __('messages.menu') }}</x-template::header-nav-link>
                    <x-template::header-nav-link>{{ __('messages.catering') }}</x-template::header-nav-link>
                    <x-template::header-nav-link>{{ __('messages.locations') }}</x-template::header-nav-link>
                    <x-template::header-nav-link>{{ __('messages.about_us') }}</x-template::header-nav-link>
                    <x-template::header-nav-link>{{ __('messages.contact') }}</x-template::header-nav-link>

                    <x-template::auth-buttons variant="landing" />

                    <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn btn-order-online">
                        {{ __('messages.order_online') }} <x-icon name="chevron-right" class="small" />
                    </a>

                    {{-- Language Switcher (temporarily hidden)
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle rounded-pill" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.82rem; padding: 0.3rem 0.9rem;">
                            <x-icon name="globe2" class="me-1" />{{ app()->getLocale() === 'ar' ? 'العربية' : 'EN' }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item {{ app()->getLocale() === 'ar' ? 'active' : '' }}" href="{{ switch_locale_url('ar') }}">العربية</a></li>
                            <li><a class="dropdown-item {{ app()->getLocale() === 'en' ? 'active' : '' }}" href="{{ switch_locale_url('en') }}">English</a></li>
                        </ul>
                    </div>
                    --}}
                </div>
            </div>

            {{-- Mobile: Menu button + hamburger (visible below lg) --}}
            <div class="d-flex d-lg-none align-items-center gap-2">
                <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn btn-outline-dark btn-sm rounded-2 fw-semibold btn-mobile-menu-cta">{{ __('messages.menu') }}</a>
                <button class="btn p-0 border-0 text-dark fs-3 lh-1" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#mobileMenu" aria-controls="mobileMenu" aria-label="{{ __('messages.open_menu') }}">
                    <x-icon name="list" />
                </button>
            </div>
        </div>
    </nav>

    {{-- Mobile offcanvas side menu --}}
    <div class="offcanvas {{ app()->getLocale() === 'ar' ? 'offcanvas-start' : 'offcanvas-end' }}" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuLabel"
        style="z-index: 1060;">

        <div class="offcanvas-header border-bottom">
            <a class="navbar-brand p-0" href="{{ locale_url('/') }}">
                <img src="{{ $logoSrc }}" alt="{{ config('app.name', 'Restaurant') }}" class="header-logo" width="150" height="50">
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('messages.close') }}"></button>
        </div>

        <div class="offcanvas-body">
            <ul class="navbar-nav">
                <x-template::header-nav-link :mobile="true" :href="route('menu', ['locale' => app()->getLocale()])">{{ __('messages.menu') }}</x-template::header-nav-link>
                <x-template::header-nav-link :mobile="true">{{ __('messages.catering') }}</x-template::header-nav-link>
                <x-template::header-nav-link :mobile="true">{{ __('messages.locations') }}</x-template::header-nav-link>
                <x-template::header-nav-link :mobile="true">{{ __('messages.about_us') }}</x-template::header-nav-link>
                <x-template::header-nav-link :mobile="true">{{ __('messages.contact') }}</x-template::header-nav-link>
            </ul>

            <hr>

            <x-template::auth-buttons variant="mobile" />

            {{-- Mobile Language Switcher (temporarily hidden)
            <div class="mt-3 d-flex gap-2">
                <a href="{{ switch_locale_url('ar') }}" class="btn btn-sm {{ app()->getLocale() === 'ar' ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill" style="font-size: 0.82rem;">العربية</a>
                <a href="{{ switch_locale_url('en') }}" class="btn btn-sm {{ app()->getLocale() === 'en' ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill" style="font-size: 0.82rem;">English</a>
            </div>
            --}}
        </div>
    </div>
</header>
