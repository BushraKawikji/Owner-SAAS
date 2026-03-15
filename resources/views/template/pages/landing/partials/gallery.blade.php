@php
    $locale = app()->getLocale();
    $galleryItems = collect();

    if ($business ?? false) {
        $latestSource = $business->contentSources
            ->sortByDesc('created_at')
            ->first();

        if ($latestSource) {
            $galleryItems = $latestSource->menuCategories
                ->flatMap->items
                ->filter(fn ($i) => $i->picture_url)
                ->take(6)
                ->values()
                ->map(fn ($i) => [
                    'src' => $i->picture_url,
                    'alt' => $locale === 'ar' ? ($i->name_ar ?? $i->name_en) : ($i->name_en ?? $i->name_ar),
                ]);
        }
    }

    if ($galleryItems->isEmpty()) {
        $galleryItems = collect([
            ['src' => asset('images/popular-1.jpg'), 'alt' => 'Chicken Enchiladas'],
            ['src' => asset('images/popular-2.jpg'), 'alt' => 'Beef Fajitas'],
            ['src' => asset('images/popular-3.jpg'), 'alt' => 'Street Tacos'],
            ['src' => asset('images/popular-4.jpg'), 'alt' => 'Loaded Burrito'],
            ['src' => asset('images/popular-5.jpg'), 'alt' => 'Pozole Rojo'],
            ['src' => asset('images/popular-6.jpg'), 'alt' => 'Churros'],
        ]);
    }
@endphp

<section class="popular-items">
    <div class="popular-items__container">
        <h2 class="popular-items__heading">{{ __('messages.popular_heading') }}</h2>
        <p class="popular-items__subtext">{{ __('messages.popular_subtext') }}</p>

        <div class="popular-items__grid">
            @foreach($galleryItems as $idx => $item)
                <button type="button" class="popular-items__card" data-gallery-index="{{ $idx }}">
                    <img src="{{ $item['src'] }}" alt="{{ $item['alt'] }}" width="400" height="400"
                        sizes="(max-width: 767px) 50vw, 33vw"
                        loading="lazy"
                        decoding="async"
                        class="popular-items__img">
                </button>
            @endforeach
        </div>
    </div>

    <div class="gallery-lightbox" id="galleryLightbox" aria-hidden="true">
        <div class="gallery-lightbox__backdrop"></div>

        <div class="gallery-lightbox__frame">
            <button type="button" class="gallery-lightbox__close" id="galleryClose" aria-label="{{ __('messages.close') }}">
                <x-icon name="x" />
            </button>

            <button type="button" class="gallery-lightbox__nav gallery-lightbox__nav--prev" id="galleryPrev"
                aria-label="{{ __('messages.previous') }}">
                <x-icon name="chevron-left" />
            </button>

            <img src="" alt="" class="gallery-lightbox__img" id="galleryLightboxImg" width="800" height="600" decoding="async">

            <button type="button" class="gallery-lightbox__nav gallery-lightbox__nav--next" id="galleryNext"
                aria-label="{{ __('messages.next') }}">
                <x-icon name="chevron-right" />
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
