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
            <img src="{{ $logoSrc }}" alt="{{ config('app.name', 'Restaurant') }}" width="150" height="50">
        </a>

        {{-- Desktop right side --}}
        <div class="menu-header__actions d-none d-lg-flex">
            <div class="dropdown">
                <button class="menu-header__more-btn dropdown-toggle" type="button" data-bs-toggle="dropdown"
                    aria-expanded="false">
                    {{ __('messages.more') }} <x-icon name="chevron-down" class="small ms-1" />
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

            <x-template::auth-buttons variant="menu" />

            <button class="menu-header__cart-btn" id="cartBtnDesktop" aria-label="{{ __('messages.cart') }}">
                <x-icon name="cart3" />
                <span class="menu-header__cart-count" id="cartCountDesktop" style="display:none;">0</span>
            </button>
        </div>

        {{-- Mobile right side --}}
        <div class="menu-header__actions d-flex d-lg-none">
            <x-template::auth-buttons variant="menu" />
        </div>
    </div>
</header>
