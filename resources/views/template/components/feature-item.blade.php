@props(['icon', 'label'])

<div class="features__item">
    <span class="features__icon" aria-hidden="true">
        <x-icon name="{{ $icon }}" size="28" />
    </span>
    <span class="features__label">{{ $label }}</span>
</div>
