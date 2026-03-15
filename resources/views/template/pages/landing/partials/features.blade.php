@php
    $attrs = ($business ?? null)?->attributes;
    $features = \App\Helpers\RestaurantFeatures::fromAttributes(is_array($attrs) ? $attrs : null);
@endphp
@if(count($features) > 0)
<section class="features" aria-labelledby="features-heading">
    <div class="features__container">
        <h2 id="features-heading" class="features__heading">{{ __('messages.features_heading') }}</h2>

        <div class="features__grid">
            @foreach($features as $feature)
                <x-template::feature-item
                    :icon="$feature['icon']"
                    :label="__('messages.' . $feature['label'])"
                />
            @endforeach
        </div>
    </div>
</section>
@endif
