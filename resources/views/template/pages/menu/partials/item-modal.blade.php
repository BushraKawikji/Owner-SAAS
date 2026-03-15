<div class="item-modal" id="itemModal" aria-hidden="true">
    <div class="item-modal__backdrop" id="itemModalBackdrop"></div>
    <div class="item-modal__dialog">
        <button type="button" class="item-modal__close" id="itemModalClose" aria-label="{{ __('messages.close') }}">
            <x-icon name="x-lg" />
        </button>
        <div class="item-modal__img-wrap">
            <img src="" alt="" class="item-modal__img" id="itemModalImg" width="560" height="420" decoding="async">
        </div>
        <div class="item-modal__body">
            <h2 class="item-modal__name" id="itemModalName"></h2>
            <p class="item-modal__desc" id="itemModalDesc"></p>
            <div class="item-modal__footer">
                <div class="item-modal__qty">
                    <button type="button" class="item-modal__qty-btn" id="itemModalMinus" aria-label="{{ __('messages.decrease_quantity') }}">&minus;</button>
                    <span class="item-modal__qty-val" id="itemModalQty">1</span>
                    <button type="button" class="item-modal__qty-btn" id="itemModalPlus" aria-label="{{ __('messages.increase_quantity') }}">+</button>
                </div>
                <button type="button" class="btn-order-online item-modal__add-btn" id="itemModalAdd">
                    <span class="item-modal__add-text">{{ __('messages.add_to_cart') }} — <span id="itemModalPrice"></span></span>
                    <x-icon name="chevron-right" class="icon--sm" />
                </button>
            </div>
        </div>
    </div>
</div>
