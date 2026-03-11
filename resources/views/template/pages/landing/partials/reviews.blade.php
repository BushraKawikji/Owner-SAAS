@php
    $reviews = ($business ?? false)
        ? $business->reviews
            ->where('language', app()->getLocale())
            ->sortByDesc('rating')
            ->take(3)
            ->values()
        : collect();
@endphp

<section class="py-4 py-lg-5" style="background-color: #f0f0f0;">
    <div class="container">
        <h2 class="fw-bold text-center mb-4" style="font-size: 1.5rem;">{{ __('messages.reviews_heading') }}</h2>

        <div class="row g-3 g-lg-4 align-items-start">
            @forelse($reviews as $idx => $review)
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="bg-white rounded-4 p-4 d-flex flex-column gap-2 h-100">
                        <div style="letter-spacing: 2px;">
                            @for($s = 0; $s < ($review->rating ?? 5); $s++)&#9733;@endfor
                        </div>
                        @if($review->review_text)
                            <p class="reviews__text reviews__text--clamped mb-0"
                                style="font-size: 0.88rem; line-height: 1.65; color: #333;">{{ $review->review_text }}</p>
                            <a href="#" class="reviews__more text-muted small d-none"
                                style="text-decoration: underline; text-underline-offset: 2px; width: fit-content;"
                                data-collapsed="true">{{ __('messages.view_more') }}</a>
                        @endif
                        <div class="d-flex align-items-center gap-2 mt-auto pt-2">
                            @php
                                $avatarSrc = $review->reviewer_image_path
                                    ? (Str::startsWith($review->reviewer_image_path, 'http') ? $review->reviewer_image_path : asset('storage/' . $review->reviewer_image_path))
                                    : 'https://ui-avatars.com/api/?name=' . urlencode($review->author_name ?? 'C') . '&size=40&background=e9ecef&color=495057&bold=true';
                            @endphp
                            <img src="{{ $avatarSrc }}" alt="{{ $review->author_name }}" class="rounded-circle" width="32" height="32" loading="lazy">
                            <span class="fw-semibold" style="font-size: 0.88rem;">{{ $review->author_name ?? 'Customer' }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <p class="text-center text-muted">{{ __('messages.reviews_heading') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</section>

@push('scripts')
    <script>
        var viewMoreText = @json(__('messages.view_more'));
        var viewLessText = @json(__('messages.view_less'));

        document.querySelectorAll('.reviews__text--clamped').forEach(function(textEl) {
            if (textEl.scrollHeight > textEl.clientHeight) {
                var moreLink = textEl.parentElement.querySelector('.reviews__more');
                if (moreLink) moreLink.classList.remove('d-none');
            }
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
    </script>
@endpush
