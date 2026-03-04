<header class="menu-header" id="menuHeader">
    <div class="menu-header__inner">
        {{-- Logo --}}
        <a class="menu-header__logo" href="{{ locale_url('/') }}">
            <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'Restaurant') }}">
        </a>

        {{-- Desktop right side --}}
        <div class="menu-header__actions d-none d-lg-flex">
            <div class="dropdown">
                <button class="menu-header__more-btn dropdown-toggle" type="button" data-bs-toggle="dropdown"
                    aria-expanded="false">
                    {{ __('messages.more') }} <i class="bi bi-chevron-down small ms-1"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ locale_url('/') }}">{{ __('messages.home') }}</a></li>
                    <li><a class="dropdown-item" href="#">{{ __('messages.gift_cards') }}</a></li>
                    <li><a class="dropdown-item" href="#">{{ __('messages.catering') }}</a></li>
                    <li><a class="dropdown-item" href="#">{{ __('messages.locations') }}</a></li>
                    <li><a class="dropdown-item" href="#">{{ __('messages.about_us') }}</a></li>
                    <li><a class="dropdown-item" href="#">{{ __('messages.contact') }}</a></li>
                </ul>
            </div>

            <a href="#" class="menu-header__signin-btn">{{ __('messages.sign_in') }}</a>

            <button class="menu-header__cart-btn" id="cartBtnDesktop" aria-label="{{ __('messages.cart') }}">
                <i class="bi bi-cart3"></i>
                <span class="menu-header__cart-count" id="cartCountDesktop" style="display:none;">0</span>
            </button>
        </div>

        {{-- Mobile right side --}}
        <div class="menu-header__actions d-flex d-lg-none">
            <a href="#" class="menu-header__signin-btn">{{ __('messages.sign_in') }}</a>
        </div>
    </div>
</header>
