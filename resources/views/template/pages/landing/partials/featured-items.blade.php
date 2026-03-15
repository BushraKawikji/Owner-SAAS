@php
    $locale = app()->getLocale();
    $menuUrl = route('menu', ['locale' => $locale]);
    $featuredItems = collect();

    if ($business ?? false) {
        $latestSource = $business->contentSources
            ->sortByDesc('created_at')
            ->first();

        if ($latestSource) {
            $featuredItems = $latestSource->menuCategories
                ->flatMap->items
                ->filter(fn ($i) => $i->picture_url)
                ->take(5)
                ->values()
                ->map(fn ($i) => [
                    'name' => $locale === 'ar' ? ($i->name_ar ?? $i->name_en) : ($i->name_en ?? $i->name_ar),
                    'src'  => $i->picture_url,
                ]);
        }
    }

    if ($featuredItems->isEmpty()) {
        $featuredItems = collect([
            ['name' => '14"Pepperoni',              'src' => asset('images/popular-1.jpg')],
            ['name' => 'Spicy Chicken Angel Hair',  'src' => asset('images/popular-2.jpg')],
            ['name' => 'Chicken Calzone',           'src' => asset('images/popular-3.jpg')],
            ['name' => 'Shrimp Alfredo',            'src' => asset('images/popular-4.jpg')],
            ['name' => 'Lobster Ravioli',           'src' => asset('images/popular-5.jpg')],
        ]);
    }
@endphp

<section class="featured">
    <div class="featured__container">
        <div class="featured__header">
            <h2 class="featured__heading">{{ __('messages.featured') }}</h2>
            <a href="{{ $menuUrl }}" class="featured__view-menu">
                {{ __('messages.view_menu') }} <x-icon name="chevron-right" class="small" />
            </a>
        </div>

        <div class="featured__track">
            @foreach($featuredItems as $item)
                <x-template::featured-card
                    :name="$item['name']"
                    :src="$item['src']"
                    :href="$menuUrl . '?matchItemName=' . urlencode($item['name'])"
                />
            @endforeach
        </div>
    </div>
</section>
