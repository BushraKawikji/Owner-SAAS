@php
    $locale = app()->getLocale();
    $heroImg = null;
    if (($business ?? null) && $business->hero_img) {
        $heroImg = Str::startsWith($business->hero_img, 'http')
            ? $business->hero_img
            : asset('storage/' . $business->hero_img);
    }
    $heroImg = $heroImg ?? asset('images/hero.jpg');

    $headline = ($business ?? null)
        ? ($locale === 'ar'
            ? ($business->authority_headline_ar ?? $business->authority_headline_en ?? __('messages.hero_headline_1'))
            : ($business->authority_headline_en ?? __('messages.hero_headline_1')))
        : __('messages.hero_headline_1');

    $subtitle = ($business ?? null)
        ? ($locale === 'ar'
            ? ($business->emotional_sentence_ar ?? $business->emotional_sentence_en ?? __('messages.hero_subtitle'))
            : ($business->emotional_sentence_en ?? __('messages.hero_subtitle')))
        : __('messages.hero_subtitle');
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
