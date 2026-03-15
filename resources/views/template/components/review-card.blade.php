@props(['review'])

@php
    $avatarSrc = $review->reviewer_image_path
        ? (Str::startsWith($review->reviewer_image_path, 'http') ? $review->reviewer_image_path : asset('storage/' . $review->reviewer_image_path))
        : 'https://ui-avatars.com/api/?name=' . urlencode($review->author_name ?? 'C') . '&size=40&background=e9ecef&color=495057&bold=true';
@endphp

<article class="reviews__card">
    <div class="reviews__stars" aria-label="{{ $review->rating ?? 5 }} stars">
        @for($s = 0; $s < ($review->rating ?? 5); $s++)&#9733;@endfor
    </div>

    @if($review->review_text)
        <p class="reviews__text reviews__text--clamped">{{ $review->review_text }}</p>
        <a href="#" class="reviews__more reviews__more--hidden" data-collapsed="true">{{ __('messages.view_more') }}</a>
    @endif

    <div class="reviews__author">
        <img src="{{ $avatarSrc }}" alt="{{ $review->author_name }}" class="reviews__avatar" width="32" height="32" loading="lazy" decoding="async">
        <span class="reviews__name">{{ $review->author_name ?? 'Customer' }}</span>
    </div>
</article>
