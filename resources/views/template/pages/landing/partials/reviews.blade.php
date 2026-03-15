@php
    $reviews = ($business ?? false)
        ? $business->reviews
            ->where('language', app()->getLocale())
            ->sortByDesc('rating')
            ->take(3)
            ->values()
        : collect();
@endphp

<section class="reviews">
    <div class="reviews__container">
        <h2 class="reviews__heading">{{ __('messages.reviews_heading') }}</h2>

        <div class="reviews__grid">
            @forelse($reviews as $review)
                <x-template::review-card :review="$review" />
            @empty
                <p class="reviews__empty">{{ __('messages.reviews_heading') }}</p>
            @endforelse
        </div>
    </div>
</section>

@push('scripts')
    <script>
        (function() {
            var viewMoreText = @json(__('messages.view_more'));
            var viewLessText = @json(__('messages.view_less'));

            requestAnimationFrame(function() {
                var clampedEls = document.querySelectorAll('.reviews__text--clamped');
                var overflows = [];
                clampedEls.forEach(function(textEl) {
                    overflows.push({ el: textEl, overflows: textEl.scrollHeight > textEl.clientHeight });
                });
                overflows.forEach(function(item) {
                    if (item.overflows) {
                        var moreLink = item.el.parentElement.querySelector('.reviews__more');
                        if (moreLink) moreLink.classList.remove('reviews__more--hidden');
                    }
                });
            });

            document.querySelectorAll('.reviews__more').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    var textEl = this.parentElement.querySelector('.reviews__text');
                    var isCollapsed = this.getAttribute('data-collapsed') === 'true';

                    if (isCollapsed) {
                        textEl.classList.remove('reviews__text--clamped');
                        this.textContent = viewLessText;
                        this.setAttribute('data-collapsed', 'false');
                    } else {
                        textEl.classList.add('reviews__text--clamped');
                        this.textContent = viewMoreText;
                        this.setAttribute('data-collapsed', 'true');
                    }
                });
            });
        })();
    </script>
@endpush
