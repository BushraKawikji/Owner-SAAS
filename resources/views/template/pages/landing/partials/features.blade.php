@php
    $attrs = ($business ?? null)?->attributes;
    $features = \App\Helpers\RestaurantFeatures::fromAttributes(is_array($attrs) ? $attrs : null);
@endphp
@if(count($features) > 0)
<section class="features-section py-4 py-lg-5" aria-labelledby="features-heading">
    <div class="container">
        <h2 id="features-heading" class="features-section__title fw-bold text-center mb-4" style="font-size: 1.5rem;">
            {{ __('messages.features_heading') }}
        </h2>
        <div class="features-section__list d-flex flex-wrap justify-content-center gap-3 gap-lg-4">
            @foreach($features as $feature)
                <div class="features-section__item d-flex flex-column align-items-center text-center">
                    <span class="features-section__icon d-flex align-items-center justify-content-center rounded-circle mb-2" aria-hidden="true">
                        <x-icon name="{{ $feature['icon'] }}" size="24" />
                    </span>
                    <span class="features-section__label fw-medium text-dark" style="font-size: 0.9rem;">
                        {{ __('messages.' . $feature['label']) }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
