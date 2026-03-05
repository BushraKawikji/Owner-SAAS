@php
    $locale = app()->getLocale();
    $featuredMenuItems = collect();

    if ($business ?? false) {
        $latestSource = $business->contentSources()
            ->with(['menuCategories.items'])
            ->latest()
            ->first();

        if ($latestSource) {
            $featuredMenuItems = $latestSource->menuCategories
                ->flatMap->items
                ->filter(fn ($i) => $i->picture_url)
                ->take(5)
                ->values();
        }
    }

    $fallbackItems = [
        ['name' => '14"Pepperoni', 'img' => 'popular-1.jpg'],
        ['name' => 'Spicy Chicken Angel Hair', 'img' => 'popular-2.jpg'],
        ['name' => 'Chicken Calzone', 'img' => 'popular-3.jpg'],
        ['name' => 'Shrimp Alfredo', 'img' => 'popular-4.jpg'],
        ['name' => 'Lobster Ravioli', 'img' => 'popular-5.jpg'],
    ];
@endphp

<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="fw-bold mb-0" style="font-size: 1.45rem;">{{ __('messages.featured') }}</h2>
            <a href="{{ route('menu', ['locale' => $locale]) }}" class="btn btn-outline-dark rounded-pill fw-semibold"
                style="font-size: 0.85rem; padding: 0.4rem 1.1rem; border-width: 1.5px;">
                {{ __('messages.view_menu') }} <i class="bi bi-chevron-right small"></i>
            </a>
        </div>

        <div class="featured__track">
            @if($featuredMenuItems->isNotEmpty())
                @foreach($featuredMenuItems as $item)
                    @php
                        $itemName = $locale === 'ar' ? ($item->name_ar ?? $item->name_en) : ($item->name_en ?? $item->name_ar);
                        $imgSrc = Str::startsWith($item->picture_url, 'http') ? $item->picture_url : asset($item->picture_url);
                    @endphp
                    <x-template::featured-card
                        :name="$itemName"
                        :img="$imgSrc"
                        :href="route('menu', ['locale' => $locale]) . '?matchItemName=' . urlencode($itemName)"
                        :rawImg="true"
                    />
                @endforeach
            @else
                @foreach($fallbackItems as $item)
                    <x-template::featured-card
                        :name="$item['name']"
                        :img="$item['img']"
                        :href="route('menu', ['locale' => $locale]) . '?matchItemName=' . urlencode($item['name'])"
                    />
                @endforeach
            @endif
        </div>
    </div>
</section>
