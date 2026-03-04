<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="fw-bold mb-0" style="font-size: 1.45rem;">{{ __('messages.featured') }}</h2>
            <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn btn-outline-dark rounded-pill fw-semibold"
                style="font-size: 0.85rem; padding: 0.4rem 1.1rem; border-width: 1.5px;">
                {{ __('messages.view_menu') }} <i class="bi bi-chevron-right small"></i>
            </a>
        </div>

        <div class="featured__track">
            @php
                $featuredItems = [
                    ['name' => '14"Pepperoni', 'img' => 'popular-1.jpg'],
                    ['name' => 'Spicy Chicken Angel Hair', 'img' => 'popular-2.jpg'],
                    ['name' => 'Chicken Calzone', 'img' => 'popular-3.jpg'],
                    ['name' => 'Shrimp Alfredo', 'img' => 'popular-4.jpg'],
                    ['name' => 'Lobster Ravioli', 'img' => 'popular-5.jpg'],
                ];
            @endphp

            @foreach($featuredItems as $item)
                <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}?matchItemName={{ urlencode($item['name']) }}" class="featured__card text-decoration-none">
                    <div class="position-relative rounded-3 overflow-hidden" style="width: 240px; height: 240px;">
                        <img src="{{ asset('images/' . $item['img']) }}" alt="{{ $item['name'] }}"
                            class="w-100 h-100 object-fit-cover d-block">
                        <span class="featured__plus" aria-label="View {{ $item['name'] }}"><i
                                class="bi bi-plus"></i></span>
                    </div>
                    <p class="fw-medium mt-2 mb-0 text-dark" style="font-size: 0.9rem;">{{ $item['name'] }}</p>
                </a>
            @endforeach
        </div>
    </div>
</section>
