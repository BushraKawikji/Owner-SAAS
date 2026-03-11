@props(['name', 'img', 'href' => '#', 'rawImg' => false])

<a href="{{ $href }}" class="featured__card text-decoration-none">
    <div class="position-relative rounded-3 overflow-hidden" style="width: 240px; height: 240px;">
        <img src="{{ $rawImg ? $img : asset('images/' . $img) }}" alt="{{ $name }}" width="240" height="240" loading="lazy"
            class="w-100 h-100 object-fit-cover d-block">
        <span class="featured__plus" aria-label="View {{ $name }}"><x-icon name="plus" /></span>
    </div>
    <p class="fw-medium mt-2 mb-0 text-dark" style="font-size: 0.9rem;">{{ $name }}</p>
</a>
