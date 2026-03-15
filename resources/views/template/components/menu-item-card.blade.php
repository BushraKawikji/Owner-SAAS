@props(['name', 'price', 'description' => '', 'img' => '', 'rawImg' => false])

<div class="menu-item-card" data-item-name="{{ $name }}">
    <div class="menu-item-card__info">
        <h3 class="menu-item-card__name">{{ $name }}</h3>
        <p class="menu-item-card__price">{{ $price }}</p>
        @if($description)
            <p class="menu-item-card__desc">{{ $description }}</p>
        @endif
    </div>
    @if($img)
        <div class="menu-item-card__image-wrap">
            <img src="{{ $rawImg ? $img : asset('images/' . $img) }}" alt="{{ $name }}" class="menu-item-card__image" width="120" height="120" loading="lazy" decoding="async">
            <button class="menu-item-card__add" aria-label="Add {{ $name }}">
                <x-icon name="plus-lg" />
            </button>
        </div>
    @endif
</div>
