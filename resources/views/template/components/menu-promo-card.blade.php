@props(['name', 'title', 'description' => ''])

<div class="menu-promo-card" data-item-name="{{ $name }}">
    <div class="menu-promo-card__body">
        <h3 class="menu-promo-card__title">{{ $title }}</h3>
        @if($description)
            <p class="menu-promo-card__desc">{{ $description }}</p>
        @endif
    </div>
    <button class="menu-promo-card__add" aria-label="Add discount">
        <i class="bi bi-plus-lg"></i>
    </button>
</div>
