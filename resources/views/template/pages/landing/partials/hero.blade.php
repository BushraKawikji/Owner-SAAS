@php
    $locale = app()->getLocale();
    $heroImg = null;
    $heroWebP = null;
    $heroWebPMobile = null;

    if (($business ?? null) && $business->hero_img) {
        if (Str::startsWith($business->hero_img, 'http')) {
            $heroImg = $business->hero_img;
        } else {
            $heroImg = asset('storage/' . $business->hero_img);
            $basePath = preg_replace('/\.(jpe?g|png)$/i', '', $business->hero_img);

            $webpFull = $basePath . '.webp';
            $webpMobile = $basePath . '-mobile.webp';

            if (file_exists(public_path('storage/' . $webpFull))) {
                $heroWebP = asset('storage/' . $webpFull);
            }
            if (file_exists(public_path('storage/' . $webpMobile))) {
                $heroWebPMobile = asset('storage/' . $webpMobile);
            }
        }
    }
    $heroImg = $heroImg ?? (file_exists(public_path('images/hero.webp')) ? asset('images/hero.webp') : asset('images/hero.jpg'));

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

<section class="hero">
    <picture>
        @if($heroWebPMobile && $heroWebP)
            <source
                srcset="{{ $heroWebPMobile }} 828w, {{ $heroWebP }} 1792w"
                sizes="100vw"
                type="image/webp"
            >
        @elseif($heroWebP)
            <source srcset="{{ $heroWebP }}" type="image/webp">
        @endif
        <img
            src="{{ $heroImg }}"
            alt="{{ $headline }}"
            class="hero__img"
            width="1792"
            height="1024"
            fetchpriority="high"
            loading="eager"
            decoding="async"
        >
    </picture>

    <div class="hero__overlay"></div>

    <div class="container position-relative hero__content">
        <p class="fw-semibold text-white mb-2" style="font-size: 1.05rem; letter-spacing: 0.02em;">{{ $headline }}</p>
        <h1 class="hero__headline">{{ $subtitle }}</h1>
        <a href="{{ route('menu', ['locale' => $locale]) }}" class="btn btn-order-online d-none d-lg-inline-block"
            style="font-size: 0.95rem; padding: 0.6rem 1.5rem;">
            {{ __('messages.order_online') }} <x-icon name="chevron-right" class="small" />
        </a>
    </div>
</section>
