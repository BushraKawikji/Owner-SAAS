<footer class="site-footer">
    <div class="site-footer__container">
        {{-- Top area: logo, nav links, order button --}}
        <div class="site-footer__top">
            <div class="site-footer__logo-wrap">
                @php
                    $footerBiz = $business ?? (auth()->check() ? \App\Models\Business::where('user_id', auth()->id())->first() : null);
                    $footerLogo = ($footerBiz && $footerBiz->logo)
                        ? (Str::startsWith($footerBiz->logo, ['http://', 'https://']) ? $footerBiz->logo : asset('storage/' . $footerBiz->logo))
                        : asset('images/logo.png');
                @endphp
                <a href="{{ locale_url('/') }}" class="site-footer__logo">
                    <img src="{{ $footerLogo }}" alt="{{ config('app.name', 'Restaurant') }}" width="138" height="55" loading="lazy" decoding="async">
                </a>
            </div>

            <nav class="site-footer__nav" aria-label="Footer">
                <a href="{{ locale_url('/') }}" class="site-footer__nav-link">{{ __('messages.home') }}</a>
                <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="site-footer__nav-link">{{ __('messages.menu') }}</a>
                <a href="#" class="site-footer__nav-link">{{ __('messages.catering') }}</a>
                <a href="#" class="site-footer__nav-link">{{ __('messages.gift_cards') }}</a>
            </nav>

            <div class="site-footer__cta-wrap">
                <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn-order-online site-footer__cta">
                    {{ __('messages.order_online') }} <x-icon name="chevron-right" class="icon--sm" />
                </a>
            </div>
        </div>

        {{-- Secondary links --}}
        <div class="site-footer__secondary">
            <a href="#" class="site-footer__secondary-link">{{ __('messages.terms_of_service') }}</a>
            <a href="#" class="site-footer__secondary-link">{{ __('messages.accessibility') }}</a>
        </div>

        <hr class="site-footer__divider">

        {{-- Bottom bar: social, copyright, attribution --}}
        <div class="site-footer__bottom">
            <a href="#" class="site-footer__social" aria-label="Facebook">
                <x-icon name="facebook" />
            </a>
            <p class="site-footer__copyright">&copy; {{ date('Y') }} {{ __('messages.all_rights_reserved') }}</p>
            <div class="site-footer__attribution">
                {{ __('messages.made_with') }} <x-icon name="circle-fill" class="site-footer__attribution-icon" />
            </div>
        </div>
    </div>
</footer>
