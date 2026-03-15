@php
    $ctaImg = null;
    if ($business ?? false) {
        $ctaSource = $business->contentSources
            ->sortByDesc('created_at')
            ->first();

        if ($ctaSource) {
            $ctaItem = $ctaSource->menuCategories
                ->flatMap->items
                ->filter(fn ($i) => $i->picture_url)
                ->first();
            if ($ctaItem) {
                $ctaImg = $ctaItem->picture_url;
            }
        }
    }
    $ctaImg = $ctaImg ?? asset('images/popular-1.jpg');
@endphp

<section class="order-cta">
    <div class="order-cta__container">
        <div class="order-cta__layout">
            <div class="order-cta__img-wrap">
                <img src="{{ $ctaImg }}" alt="{{ __('messages.order_cta_heading') }}" width="554" height="554" loading="lazy" decoding="async"
                    class="order-cta__img">
            </div>
            <div class="order-cta__body">
                <h2 class="order-cta__heading">{{ __('messages.order_cta_heading') }}</h2>
                <p class="order-cta__desc">{{ __('messages.order_cta_desc') }}</p>
                <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn-order-online order-cta__btn">
                    {{ __('messages.order_now') }} <x-icon name="chevron-right" class="small" />
                </a>
            </div>
        </div>
    </div>
</section>
