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
            <img src="{{ $rawImg ? $img : asset('images/' . $img) }}" alt="{{ $name }}" class="menu-item-card__image">
            <button class="menu-item-card__add" aria-label="Add {{ $name }}">
                <i class="bi bi-plus-lg"></i>
            </button>
        </div>
    @endif
</div>
