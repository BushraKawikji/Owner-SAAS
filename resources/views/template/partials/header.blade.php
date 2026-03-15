<header>
    <nav class="site-header">
        <div class="site-header__container">

            {{-- Logo --}}
            @php
                $headerBiz = $business ?? (auth()->check() ? \App\Models\Business::where('user_id', auth()->id())->first() : null);
                $logoSrc = ($headerBiz && $headerBiz->logo)
                    ? (Str::startsWith($headerBiz->logo, ['http://', 'https://']) ? $headerBiz->logo : asset('storage/' . $headerBiz->logo))
                    : asset('images/logo.png');
            @endphp
            <a class="site-header__logo" href="{{ locale_url('/') }}">
                <img src="{{ $logoSrc }}" alt="{{ config('app.name', 'Restaurant') }}" class="header-logo" width="150" height="50" loading="lazy" decoding="async">
            </a>

            {{-- Desktop nav (lg+) --}}
            <div class="site-header__nav">
                <x-template::header-nav-link :href="route('menu', ['locale' => app()->getLocale()])">{{ __('messages.menu') }}</x-template::header-nav-link>
                <x-template::header-nav-link>{{ __('messages.catering') }}</x-template::header-nav-link>
                <x-template::header-nav-link>{{ __('messages.locations') }}</x-template::header-nav-link>
                <x-template::header-nav-link>{{ __('messages.about_us') }}</x-template::header-nav-link>
                <x-template::header-nav-link>{{ __('messages.contact') }}</x-template::header-nav-link>

                <x-template::auth-buttons variant="landing" />

                <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn-order-online">
                    {{ __('messages.order_online') }} <x-icon name="chevron-right" class="small" />
                </a>
            </div>

            {{-- Mobile: Menu button + hamburger (visible below lg) --}}
            <div class="site-header__mobile-controls">
                <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="site-header__mobile-cta">{{ __('messages.menu') }}</a>
                <button class="site-header__hamburger" type="button"
                    aria-label="{{ __('messages.open_menu') }}" aria-controls="mobileMenu">
                    <x-icon name="list" />
                </button>
            </div>
        </div>
    </nav>

    {{-- Mobile slide-out menu --}}
    <div class="mobile-menu {{ app()->getLocale() === 'ar' ? 'mobile-menu--start' : 'mobile-menu--end' }}" id="mobileMenu"
        aria-labelledby="mobileMenuLabel" aria-hidden="true">
        <div class="mobile-menu__backdrop"></div>

        <div class="mobile-menu__panel">
            <div class="mobile-menu__header">
                <a class="site-header__logo" href="{{ locale_url('/') }}">
                    <img src="{{ $logoSrc }}" alt="{{ config('app.name', 'Restaurant') }}" class="header-logo" width="150" height="50" loading="lazy" decoding="async">
                </a>
                <button type="button" class="mobile-menu__close" aria-label="{{ __('messages.close') }}"><x-icon name="x-lg" :size="24" /></button>
            </div>

            <div class="mobile-menu__body">
                <ul class="mobile-menu__nav">
                    <x-template::header-nav-link :mobile="true" :href="route('menu', ['locale' => app()->getLocale()])">{{ __('messages.menu') }}</x-template::header-nav-link>
                    <x-template::header-nav-link :mobile="true">{{ __('messages.catering') }}</x-template::header-nav-link>
                    <x-template::header-nav-link :mobile="true">{{ __('messages.locations') }}</x-template::header-nav-link>
                    <x-template::header-nav-link :mobile="true">{{ __('messages.about_us') }}</x-template::header-nav-link>
                    <x-template::header-nav-link :mobile="true">{{ __('messages.contact') }}</x-template::header-nav-link>
                </ul>

                <hr class="mobile-menu__divider">

                <x-template::auth-buttons variant="mobile" />
            </div>
        </div>
    </div>
</header>

@push('scripts')
<script>
(function() {
    var menu = document.getElementById('mobileMenu');
    if (!menu) return;

    var backdrop = menu.querySelector('.mobile-menu__backdrop');
    var closeBtn = menu.querySelector('.mobile-menu__close');
    var openBtns = document.querySelectorAll('.site-header__hamburger');

    function openMenu() {
        menu.classList.add('is-open');
        menu.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeMenu() {
        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    openBtns.forEach(function(btn) { btn.addEventListener('click', openMenu); });
    if (closeBtn) closeBtn.addEventListener('click', closeMenu);
    if (backdrop) backdrop.addEventListener('click', closeMenu);

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && menu.classList.contains('is-open')) closeMenu();
    });

    document.querySelectorAll('.header-dropdown__trigger').forEach(function(trigger) {
        var dropdown = trigger.closest('.header-dropdown');
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            var isOpen = dropdown.classList.contains('is-open');
            document.querySelectorAll('.header-dropdown.is-open').forEach(function(d) { d.classList.remove('is-open'); });
            if (!isOpen) dropdown.classList.add('is-open');
        });
    });

    document.addEventListener('click', function() {
        document.querySelectorAll('.header-dropdown.is-open').forEach(function(d) { d.classList.remove('is-open'); });
    });
})();
</script>
@endpush
