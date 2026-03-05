@props(['name', 'price', 'img', 'description' => '', 'rawImg' => false])

<div class="menu-popular-card" data-item-name="{{ $name }}" data-item-desc="{{ $description }}">
    <div class="menu-popular-card__img-wrap">
        <img src="{{ $rawImg ? $img : asset('images/' . $img) }}" alt="{{ $name }}" class="menu-popular-card__img">
        <button class="menu-popular-card__add" aria-label="Add {{ $name }}">
            <i class="bi bi-plus-lg"></i>
        </button>
    </div>
    <h3 class="menu-popular-card__name">{{ $name }}</h3>
    <p class="menu-popular-card__price">{{ $price }}</p>
</div>
