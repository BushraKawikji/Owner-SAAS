<header class="menu-header" id="menuHeader">
    <div class="menu-header__inner">
        {{-- Logo --}}
        @php
            $headerBiz = $business ?? (auth()->check() ? \App\Models\Business::where('user_id', auth()->id())->first() : null);
            $logoSrc = ($headerBiz && $headerBiz->logo)
                ? (Str::startsWith($headerBiz->logo, ['http://', 'https://']) ? $headerBiz->logo : asset('storage/' . $headerBiz->logo))
                : asset('images/logo.png');
        @endphp
        <a class="menu-header__logo" href="{{ locale_url('/') }}">
            <img src="{{ $logoSrc }}" alt="{{ config('app.name', 'Restaurant') }}" width="150" height="50" loading="lazy" decoding="async">
        </a>

        {{-- Desktop right side --}}
        <div class="menu-header__actions menu-header__actions--desktop">
            <div class="header-dropdown">
                <button class="menu-header__more-btn header-dropdown__trigger" type="button" aria-expanded="false">
                    {{ __('messages.more') }} <x-icon name="chevron-down" class="icon--sm" />
                </button>
                <ul class="header-dropdown__menu">
                    <li><a class="header-dropdown__item" href="{{ locale_url('/') }}">{{ __('messages.home') }}</a></li>
                    <li><a class="header-dropdown__item" href="#">{{ __('messages.gift_cards') }}</a></li>
                    <li><a class="header-dropdown__item" href="#">{{ __('messages.catering') }}</a></li>
                    <li><a class="header-dropdown__item" href="#">{{ __('messages.locations') }}</a></li>
                    <li><a class="header-dropdown__item" href="#">{{ __('messages.about_us') }}</a></li>
                    <li><a class="header-dropdown__item" href="#">{{ __('messages.contact') }}</a></li>
                </ul>
            </div>

            <x-template::auth-buttons variant="menu" />

            <button class="menu-header__cart-btn" id="cartBtnDesktop" type="button" aria-label="{{ __('messages.cart') }}">
                <x-icon name="cart3" :size="20" />
                <span class="menu-header__cart-count" id="cartCountDesktop" style="display:none;">0</span>
            </button>
        </div>

        {{-- Mobile right side --}}
        <div class="menu-header__actions menu-header__actions--mobile">
            <button class="menu-header__cart-btn" id="cartBtnMobile" type="button" aria-label="{{ __('messages.cart') }}">
                <x-icon name="cart3" :size="20" />
                <span class="menu-header__cart-count" id="cartCountMobile" style="display:none;">0</span>
            </button>
            <x-template::auth-buttons variant="menu" />
        </div>
    </div>
</header>
