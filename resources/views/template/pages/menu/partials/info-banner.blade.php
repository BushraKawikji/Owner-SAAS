@php
    $locale = app()->getLocale();
    $biz = $business ?? null;

    $bizTitle = $biz
        ? ($locale === 'ar' ? ($biz->name_ar ?? $biz->name_en) : ($biz->name_en ?? $biz->name_ar)) . ' ' . __('messages.menu')
        : "Ottavio's Italian Restaurant Menu";
    $bizAddress = $biz
        ? ($locale === 'ar' ? ($biz->address_ar ?? $biz->address_en) : ($biz->address_en ?? $biz->address_ar))
        : '12440 Woodside Ave, Lakeside, CA';
    $openingHours = $biz?->opening_hours;
@endphp

<div class="menu-info" id="menuInfo">
    <h1 class="menu-info__title">{{ $bizTitle }}</h1>
    <div class="menu-info__meta">
        <span class="menu-info__address">
            <x-icon name="geo-alt-fill" class="menu-info__address-icon" />
            {{ $bizAddress }}
        </span>
        <span class="menu-info__status" id="menuOpenStatus">
            <x-icon name="clock" /> <span id="menuStatusLabel" class="menu-info__status-label">{{ __('messages.closed') }}</span>
        </span>
    </div>
    <div class="menu-info__order-options">
        <button class="menu-info__order-btn menu-info__order-btn--active">{{ __('messages.pickup') }}</button>
        <button class="menu-info__order-btn">{{ __('messages.delivery') }}</button>
        <span class="menu-info__unavailable">
            <x-icon name="clock-history" /> {{ __('messages.ordering_not_available') }}
        </span>
    </div>
</div>
