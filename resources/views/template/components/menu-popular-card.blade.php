@props(['name', 'price', 'img', 'description' => '', 'rawImg' => false])

<div class="menu-popular-card" data-item-name="{{ $name }}" data-item-desc="{{ $description }}">
    <div class="menu-popular-card__img-wrap">
        <img src="{{ $rawImg ? $img : asset('images/' . $img) }}" alt="{{ $name }}" class="menu-popular-card__img" width="280" height="200" loading="lazy" decoding="async">
        <button class="menu-popular-card__add" aria-label="Add {{ $name }}">
            <x-icon name="plus-lg" />
        </button>
    </div>
    <h3 class="menu-popular-card__name">{{ $name }}</h3>
    <p class="menu-popular-card__price">{{ $price }}</p>
</div>
