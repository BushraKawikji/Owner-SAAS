@php
    $heroImg =
        $business->hero_img ?? false
            ? (Str::startsWith($business->hero_img, 'http')
                ? $business->hero_img
                : asset($business->hero_img))
            : asset('images/hero.jpg');

    $locale = app()->getLocale();
    $headline =
        $locale === 'ar'
            ? $business->authority_headline_ar ?? __('messages.hero_headline_1')
            : $business->authority_headline_en ?? __('messages.hero_headline_1');
    $subtitle =
        $locale === 'ar'
            ? $business->emotional_sentence_ar ?? __('messages.hero_subtitle')
            : $business->emotional_sentence_en ?? __('messages.hero_subtitle');
@endphp

<section class="hero" style="background-image: url('{{ $heroImg }}');">
    <div class="hero__overlay"></div>

    <div class="container position-relative z-2 hero__content">
        <p class="fw-semibold text-white mb-2" style="font-size: 1.05rem; letter-spacing: 0.02em;">{{ $headline }}</p>
        <h1 class="hero__headline">{{ $subtitle }}</h1>
        <a href="{{ route('menu', ['locale' => $locale]) }}" class="btn btn-order-online d-none d-lg-inline-block"
            style="font-size: 0.95rem; padding: 0.6rem 1.5rem;">
            {{ __('messages.order_online') }} <i class="bi bi-chevron-right small"></i>
        </a>
    </div>
</section>
