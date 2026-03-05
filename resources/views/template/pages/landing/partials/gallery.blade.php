@php
    $locale = app()->getLocale();
    $galleryItems = collect();

    if ($business ?? false) {
        $latestSource = $business->contentSources()
            ->with(['menuCategories.items'])
            ->latest()
            ->first();

        if ($latestSource) {
            $galleryItems = $latestSource->menuCategories
                ->flatMap->items
                ->filter(fn ($i) => $i->picture_url)
                ->take(6)
                ->values();
        }
    }

    $fallbackGallery = [
        ['img' => 'popular-1.jpg', 'alt' => 'Chicken Enchiladas'],
        ['img' => 'popular-2.jpg', 'alt' => 'Beef Fajitas'],
        ['img' => 'popular-3.jpg', 'alt' => 'Street Tacos'],
        ['img' => 'popular-4.jpg', 'alt' => 'Loaded Burrito'],
        ['img' => 'popular-5.jpg', 'alt' => 'Pozole Rojo'],
        ['img' => 'popular-6.jpg', 'alt' => 'Churros'],
    ];
@endphp

<section class="py-4 py-lg-5">
    <div class="container">
        <h2 class="fw-bold mb-1" style="font-size: 1.55rem;">{{ __('messages.popular_heading') }}</h2>
        <p class="text-muted mb-4" style="font-size: 0.9rem;">{{ __('messages.popular_subtext') }}</p>

        <div class="row g-2 g-md-3 popular-items__grid">
            @if($galleryItems->isNotEmpty())
                @foreach($galleryItems as $idx => $item)
                    @php
                        $itemName = $locale === 'ar' ? ($item->name_ar ?? $item->name_en) : ($item->name_en ?? $item->name_ar);
                        $imgSrc = Str::startsWith($item->picture_url, 'http') ? $item->picture_url : asset($item->picture_url);
                    @endphp
                    <div class="col-6 col-md-4">
                        <button type="button" class="popular-items__card w-100" data-gallery-index="{{ $idx }}">
                            <img src="{{ $imgSrc }}" alt="{{ $itemName }}"
                                class="img-fluid w-100 rounded-5 object-fit-cover" style="aspect-ratio: 1/1;">
                        </button>
                    </div>
                @endforeach
            @else
                @foreach($fallbackGallery as $idx => $item)
                    <div class="col-6 col-md-4">
                        <button type="button" class="popular-items__card w-100" data-gallery-index="{{ $idx }}">
                            <img src="{{ asset('images/' . $item['img']) }}" alt="{{ $item['alt'] }}"
                                class="img-fluid w-100 rounded-5 object-fit-cover" style="aspect-ratio: 1/1;">
                        </button>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
    <div class="gallery-lightbox" id="galleryLightbox" aria-hidden="true">
        <div class="gallery-lightbox__backdrop"></div>

        <div class="gallery-lightbox__frame">
            <button type="button" class="gallery-lightbox__close" id="galleryClose" aria-label="{{ __('messages.close') }}">
                <i class="bi bi-x"></i>
            </button>

            <button type="button" class="gallery-lightbox__nav gallery-lightbox__nav--prev" id="galleryPrev"
                aria-label="{{ __('messages.previous') }}">
                <i class="bi bi-chevron-left"></i>
            </button>

            <img src="" alt="" class="gallery-lightbox__img" id="galleryLightboxImg">

            <button type="button" class="gallery-lightbox__nav gallery-lightbox__nav--next" id="galleryNext"
                aria-label="{{ __('messages.next') }}">
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>
</section>

@push('scripts')
    <script>
        (function() {
            var lightbox = document.getElementById('galleryLightbox');
            var backdrop = lightbox.querySelector('.gallery-lightbox__backdrop');
            var img = document.getElementById('galleryLightboxImg');
            var closeBtn = document.getElementById('galleryClose');
            var prevBtn = document.getElementById('galleryPrev');
            var nextBtn = document.getElementById('galleryNext');
            var cards = document.querySelectorAll('.popular-items__card');
            var images = [];
            var current = 0;

            cards.forEach(function(card) {
                images.push({
                    src: card.querySelector('img').src,
                    alt: card.querySelector('img').alt
                });
            });

            function open(index) {
                current = index;
                render();
                lightbox.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            }

            function close() {
                lightbox.classList.remove('is-open');
                document.body.style.overflow = '';
            }

            function render() {
                img.src = images[current].src;
                img.alt = images[current].alt;
            }

            function prev() {
                current = (current - 1 + images.length) % images.length;
                render();
            }

            function next() {
                current = (current + 1) % images.length;
                render();
            }

            cards.forEach(function(card) {
                card.addEventListener('click', function() {
                    open(parseInt(this.getAttribute('data-gallery-index')));
                });
            });

            closeBtn.addEventListener('click', close);
            backdrop.addEventListener('click', close);
            prevBtn.addEventListener('click', prev);
            nextBtn.addEventListener('click', next);

            document.addEventListener('keydown', function(e) {
                if (!lightbox.classList.contains('is-open')) return;
                if (e.key === 'Escape') close();
                if (e.key === 'ArrowLeft') prev();
                if (e.key === 'ArrowRight') next();
            });
        })();
    </script>
@endpush
