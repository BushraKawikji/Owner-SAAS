<footer class="site-footer">
    <div class="container">
        {{-- Top area: logo, nav links, order button --}}
        <div class="row align-items-start gy-3">
            <div class="col-12 col-lg-auto">
                @php
                    $footerBiz = $business ?? (auth()->check() ? \App\Models\Business::where('user_id', auth()->id())->first() : null);
                $footerLogo = ($footerBiz && $footerBiz->logo)
                    ? (Str::startsWith($footerBiz->logo, ['http://', 'https://']) ? $footerBiz->logo : asset('storage/' . $footerBiz->logo))
                    : asset('images/logo.png');
                @endphp
                <a href="{{ locale_url('/') }}">
                    <img src="{{ $footerLogo }}" alt="{{ config('app.name', 'Restaurant') }}" width="138" height="55" style="height: 55px; width: auto;">
                </a>
            </div>

            <div class="col-12 col-lg">
                {{-- Desktop: horizontal wrap --}}
                <nav class="d-none d-lg-flex flex-wrap gap-2 column-gap-4 pt-1" style="font-size: 0.88rem;">
                    <a href="#" class="text-dark text-decoration-none">{{ __('messages.home') }}</a>
                    <a href="#" class="text-dark text-decoration-none">{{ __('messages.menu') }}</a>
                    <a href="#" class="text-dark text-decoration-none">{{ __('messages.catering') }}</a>
                    <a href="#" class="text-dark text-decoration-none">{{ __('messages.gift_cards') }}</a>
                    <a href="#" class="text-dark text-decoration-none">{{ __('messages.catering') }}</a>
                </nav>

                {{-- Mobile: vertical stack --}}
                <nav class="d-lg-none d-flex flex-column gap-2 mt-3" style="font-size: 0.95rem;">
                    <a href="#" class="text-dark text-decoration-none fw-semibold">{{ __('messages.home') }}</a>
                    <a href="#" class="text-dark text-decoration-none fw-semibold">{{ __('messages.menu') }}</a>
                    <a href="#" class="text-dark text-decoration-none fw-semibold">{{ __('messages.catering') }}</a>
                    <a href="#" class="text-dark text-decoration-none fw-semibold">{{ __('messages.gift_cards') }}</a>
                    <a href="#" class="text-dark text-decoration-none fw-semibold">{{ __('messages.catering') }}</a>
                </nav>
            </div>

            <div class="col-12 col-lg-auto mt-2 mt-lg-0">
                <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn btn-order-online d-block d-lg-inline-block text-center">
                    {{ __('messages.order_online') }} <x-icon name="chevron-right" class="small" />
                </a>
            </div>
        </div>

        {{-- Secondary links --}}
        <div class="d-flex gap-3 mt-4 pt-3 border-top">
            <a href="#" class="text-secondary text-decoration-none" style="font-size: 0.82rem;">{{ __('messages.terms_of_service') }}</a>
            <a href="#" class="text-secondary text-decoration-none" style="font-size: 0.82rem;">{{ __('messages.accessibility') }}</a>
        </div>

        {{-- Divider --}}
        <hr class="my-3" style="border-color: #e0e0e0;">

        {{-- Bottom bar: social, copyright, attribution --}}
        <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center justify-content-between gap-2">
            <a href="#" class="text-dark" style="font-size: 1.1rem;" aria-label="Facebook">
                <x-icon name="facebook" />
            </a>

            <p class="mb-0 text-muted" style="font-size: 0.78rem;">&copy; {{ date('Y') }} {{ __('messages.all_rights_reserved') }}</p>

            <div class="d-flex align-items-center gap-1 text-muted" style="font-size: 0.78rem;">
                {{ __('messages.made_with') }} <x-icon name="circle-fill" style="font-size: 0.9rem; color: var(--color-dark);" />
            </div>
        </div>
    </div>
</footer>
