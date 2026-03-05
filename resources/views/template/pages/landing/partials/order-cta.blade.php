@php
    $ctaImg = null;
    if ($business ?? false) {
        $ctaSource = $business->contentSources()
            ->with(['menuCategories.items'])
            ->latest()
            ->first();
        if ($ctaSource) {
            $ctaItem = $ctaSource->menuCategories
                ->flatMap->items
                ->filter(fn ($i) => $i->picture_url)
                ->first();
            if ($ctaItem) {
                $ctaImg = Str::startsWith($ctaItem->picture_url, 'http')
                    ? $ctaItem->picture_url
                    : asset($ctaItem->picture_url);
            }
        }
    }
    $ctaImg = $ctaImg ?? asset('images/popular-1.jpg');
@endphp

<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row align-items-center gap-4 gap-lg-5">
            <div class="order-cta__img-wrap rounded-4 overflow-hidden flex-shrink-0">
                <img src="{{ $ctaImg }}" alt="{{ __('messages.order_cta_heading') }}"
                    class="w-100 h-100 object-fit-cover d-block">
            </div>
            <div class="d-flex flex-column gap-3 order-cta__body">
                <h2 class="fw-bold mb-0" style="font-size: 1.6rem;">{{ __('messages.order_cta_heading') }}</h2>
                <p class="text-secondary mb-0" style="font-size: 0.95rem; line-height: 1.7;">{{ __('messages.order_cta_desc') }}</p>
                <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn btn-order-online mt-1 order-cta__btn">
                    {{ __('messages.order_now') }} <i class="bi bi-chevron-right small"></i>
                </a>
            </div>
        </div>
    </div>
</section>
