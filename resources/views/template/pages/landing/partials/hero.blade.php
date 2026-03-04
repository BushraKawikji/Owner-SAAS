<section class="hero" style="background-image: url('{{ asset('images/hero.jpg') }}');">
    <div class="hero__overlay"></div>

    <div class="container position-relative z-2 hero__content">
        <p class="fw-semibold text-white mb-2" style="font-size: 1.05rem; letter-spacing: 0.02em;">{{ __('messages.hero_subtitle') }}</p>
        <h1 class="hero__headline">{{ __('messages.hero_headline_1') }}<br>{{ __('messages.hero_headline_2') }}</h1>
        <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn btn-order-online d-none d-lg-inline-block"
            style="font-size: 0.95rem; padding: 0.6rem 1.5rem;">
            {{ __('messages.order_online') }} <i class="bi bi-chevron-right small"></i>
        </a>
    </div>
</section>
