@props(['name', 'src', 'href' => '#'])

<a href="{{ $href }}" class="featured__card">
    <div class="featured__card-image">
        <img src="{{ $src }}" alt="{{ $name }}" width="240" height="240" loading="lazy" decoding="async">
        <span class="featured__plus" aria-label="View {{ $name }}"><x-icon name="plus" /></span>
    </div>
    <p class="featured__card-name">{{ $name }}</p>
</a>
