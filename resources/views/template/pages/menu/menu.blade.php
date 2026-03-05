@extends('template.layouts.menu')

@section('content')
    @php
        $locale = app()->getLocale();
        $biz = $business ?? null;
        $hasDynamic = $contentSource && $contentSource->menuCategories->isNotEmpty();

        $bizTitle = $biz
            ? ($locale === 'ar' ? ($biz->name_ar ?? $biz->name_en) : ($biz->name_en ?? $biz->name_ar)) . ' ' . __('messages.menu')
            : "Ottavio's Italian Restaurant Menu";
        $bizAddress = $biz
            ? ($locale === 'ar' ? ($biz->address_ar ?? $biz->address_en) : ($biz->address_en ?? $biz->address_ar))
            : '12440 Woodside Ave, Lakeside, CA';
        $currency = 'SAR';
        $openingHours = $biz->opening_hours ?? null;
    @endphp

    {{-- Restaurant info banner --}}
    <div class="menu-info" id="menuInfo">
        <h1 class="menu-info__title">{{ $bizTitle }}</h1>
        <div class="menu-info__meta">
            <span class="menu-info__address">
                <i class="bi bi-geo-alt-fill text-danger"></i>
                {{ $bizAddress }}
            </span>
            <span class="menu-info__status" id="menuOpenStatus">
                <i class="bi bi-clock"></i> <span id="menuStatusLabel" class="fw-semibold">{{ __('messages.closed') }}</span>
            </span>
        </div>
        <div class="menu-info__order-options">
            <button class="menu-info__order-btn menu-info__order-btn--active">{{ __('messages.pickup') }}</button>
            <button class="menu-info__order-btn">{{ __('messages.delivery') }}</button>
            <span class="menu-info__unavailable">
                <i class="bi bi-clock-history"></i> {{ __('messages.ordering_not_available') }}
            </span>
        </div>
    </div>

    @if($hasDynamic)
        @foreach($contentSource->menuCategories as $category)
            @php
                $catName = $locale === 'ar'
                    ? ($category->name_ar ?? $category->name_en ?? 'Menu')
                    : ($category->name_en ?? $category->name_ar ?? 'Menu');
                $sectionId = 'section-' . Str::slug($category->name_en ?? $category->name_ar ?? 'cat-' . $category->id);
            @endphp

            <section class="menu-section" data-category="{{ $catName }}" id="{{ $sectionId }}">
                <h2 class="menu-section__title">{{ $catName }}</h2>
                <div class="menu-section__grid">
                    @foreach($category->items as $item)
                        @php
                            $itemName = $locale === 'ar'
                                ? ($item->name_ar ?? $item->name_en)
                                : ($item->name_en ?? $item->name_ar);
                            $itemDesc = $locale === 'ar'
                                ? ($item->description_ar ?? $item->description_en ?? '')
                                : ($item->description_en ?? $item->description_ar ?? '');
                            $itemPrice = $item->price
                                ? number_format($item->price, 2) . ' ' . ($item->price_currency ?? $currency)
                                : '';
                            $itemImg = $item->picture_url
                                ? (Str::startsWith($item->picture_url, 'http') ? $item->picture_url : asset($item->picture_url))
                                : '';
                        @endphp
                        <x-template::menu-item-card
                            :name="$itemName"
                            :price="$itemPrice"
                            :description="$itemDesc"
                            :img="$itemImg"
                            :rawImg="true"
                        />
                    @endforeach
                </div>
            </section>
        @endforeach
    @else
        @include('template.pages.menu.partials.fallback-menu')
    @endif

    {{-- Item Detail Modal --}}
    <div class="item-modal" id="itemModal" aria-hidden="true">
        <div class="item-modal__backdrop" id="itemModalBackdrop"></div>
        <div class="item-modal__dialog">
            <button type="button" class="item-modal__close" id="itemModalClose" aria-label="{{ __('messages.close') }}">
                <i class="bi bi-x-lg"></i>
            </button>
            <div class="item-modal__img-wrap">
                <img src="" alt="" class="item-modal__img" id="itemModalImg">
            </div>
            <div class="item-modal__body">
                <h2 class="item-modal__name" id="itemModalName"></h2>
                <p class="item-modal__desc" id="itemModalDesc"></p>
                <div class="item-modal__footer">
                    <div class="item-modal__qty">
                        <button type="button" class="item-modal__qty-btn" id="itemModalMinus">&minus;</button>
                        <span class="item-modal__qty-val" id="itemModalQty">1</span>
                        <button type="button" class="item-modal__qty-btn" id="itemModalPlus">+</button>
                    </div>
                    <button type="button" class="btn btn-order-online item-modal__add-btn" id="itemModalAdd">
                        Add item <span id="itemModalPrice"></span> <i class="bi bi-chevron-right small"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var startOrderText = @json(__('messages.start_order'));
            var viewCartText = @json(__('messages.view_cart'));

            (function updateOpenClosedStatus() {
                var openingHours = @json($openingHours);
                var openText = @json(__('messages.open_now'));
                var closedText = @json(__('messages.closed'));
                var label = document.getElementById('menuStatusLabel');
                var wrapper = document.getElementById('menuOpenStatus');
                if (!label || !openingHours || !Array.isArray(openingHours)) return;

                var now = new Date();
                var jsDay = now.getDay();
                var dayMap = {0: 6, 1: 0, 2: 1, 3: 2, 4: 3, 5: 4, 6: 5};
                var hoursString = openingHours[dayMap[jsDay]] || '';
                var parts = hoursString.split(': ');
                var timeRange = parts.length > 1 ? parts.slice(1).join(': ') : hoursString;

                if (!timeRange || /closed/i.test(timeRange) || /مغلق/i.test(timeRange)) {
                    label.textContent = closedText;
                    label.className = 'fw-semibold text-danger';
                    return;
                }

                if (/open\s*24\s*hours/i.test(timeRange) || /24\s*ساعة/i.test(timeRange)) {
                    label.textContent = openText;
                    label.className = 'fw-semibold text-success';
                    return;
                }

                var ranges = timeRange.split(',');
                var isOpen = false;
                var nowMinutes = now.getHours() * 60 + now.getMinutes();

                for (var r = 0; r < ranges.length; r++) {
                    var match = ranges[r].trim().match(/(\d{1,2}):(\d{2})\s*(AM|PM|am|pm)?\s*[\u2013\-–]\s*(\d{1,2}):(\d{2})\s*(AM|PM|am|pm)?/);
                    if (!match) continue;

                    var startH = parseInt(match[1]), startM = parseInt(match[2]), startP = (match[3] || '').toUpperCase();
                    var endH = parseInt(match[4]), endM = parseInt(match[5]), endP = (match[6] || '').toUpperCase();

                    if (startP === 'PM' && startH !== 12) startH += 12;
                    if (startP === 'AM' && startH === 12) startH = 0;
                    if (endP === 'PM' && endH !== 12) endH += 12;
                    if (endP === 'AM' && endH === 12) endH = 0;

                    var startMin = startH * 60 + startM;
                    var endMin = endH * 60 + endM;

                    if (endMin <= startMin) {
                        if (nowMinutes >= startMin || nowMinutes < endMin) { isOpen = true; break; }
                    } else {
                        if (nowMinutes >= startMin && nowMinutes < endMin) { isOpen = true; break; }
                    }
                }

                label.textContent = isOpen ? openText : closedText;
                label.className = isOpen ? 'fw-semibold text-success' : 'fw-semibold text-danger';
            })();
            const sections = document.querySelectorAll('.menu-section[data-category]');
            const sidebarNav = document.getElementById('sidebarNav');
            const mobileCategoryList = document.getElementById('mobileCategoryList');
            const mobileSearchToggle = document.getElementById('mobileSearchToggle');
            const mobileSearchPanel = document.getElementById('mobileSearchPanel');
            const mobileSearchClose = document.getElementById('mobileSearchClose');
            const desktopSearch = document.getElementById('menuSearchDesktop');
            const mobileSearch = document.getElementById('menuSearchMobile');
            const mobileCartBtn = document.getElementById('mobileCartBtn');
            const mobileCartText = document.getElementById('mobileCartText');
            const cartCountDesktop = document.getElementById('cartCountDesktop');

            let cartCount = 0;

            sections.forEach(function(section, index) {
                const cat = section.getAttribute('data-category');
                const id = section.id;

                const link = document.createElement('a');
                link.href = '#' + id;
                link.className = 'menu-sidebar__link' + (index === 0 ? ' menu-sidebar__link--active' : '');
                link.textContent = cat;
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    smoothScrollTo(id);
                });
                sidebarNav.appendChild(link);

                const pill = document.createElement('button');
                pill.className = 'menu-categories-bar__pill' + (index === 0 ?
                    ' menu-categories-bar__pill--active' : '');
                pill.textContent = cat;
                pill.addEventListener('click', function() {
                    smoothScrollTo(id);
                });
                mobileCategoryList.appendChild(pill);
            });

            function smoothScrollTo(id) {
                const el = document.getElementById(id);
                if (!el) return;
                const headerH = document.getElementById('menuHeader').offsetHeight;
                const barH = window.innerWidth < 992 ?
                    (document.getElementById('menuCategoriesBar') ? document.getElementById('menuCategoriesBar')
                        .offsetHeight : 0) :
                    0;
                const top = el.getBoundingClientRect().top + window.pageYOffset - headerH - barH - 12;
                window.scrollTo({
                    top: top,
                    behavior: 'instant'
                });
            }

            let ticking = false;
            window.addEventListener('scroll', function() {
                if (!ticking) {
                    window.requestAnimationFrame(function() {
                        updateActiveCategory();
                        ticking = false;
                    });
                    ticking = true;
                }
            });

            function updateActiveCategory() {
                const headerH = document.getElementById('menuHeader').offsetHeight;
                const barH = window.innerWidth < 992 ?
                    (document.getElementById('menuCategoriesBar') ? document.getElementById('menuCategoriesBar')
                        .offsetHeight : 0) :
                    0;
                const offset = headerH + barH + 40;

                let currentId = '';
                sections.forEach(function(section) {
                    if (section.getBoundingClientRect().top <= offset) {
                        currentId = section.id;
                    }
                });

                if (!currentId && sections.length) currentId = sections[0].id;

                sidebarNav.querySelectorAll('.menu-sidebar__link').forEach(function(link) {
                    link.classList.toggle('menu-sidebar__link--active', link.getAttribute('href') === '#' +
                        currentId);
                });

                const pills = mobileCategoryList.querySelectorAll('.menu-categories-bar__pill');
                let activeIndex = 0;
                pills.forEach(function(pill, i) {
                    const isActive = sections[i] && sections[i].id === currentId;
                    pill.classList.toggle('menu-categories-bar__pill--active', isActive);
                    if (isActive) activeIndex = i;
                });

                if (pills[activeIndex]) {
                    pills[activeIndex].scrollIntoView({
                        behavior: 'smooth',
                        inline: 'center',
                        block: 'nearest'
                    });
                }
            }

            mobileSearchToggle.addEventListener('click', function() {
                mobileSearchPanel.classList.toggle('is-open');
                if (mobileSearchPanel.classList.contains('is-open')) {
                    mobileSearch.focus();
                }
            });

            mobileSearchClose.addEventListener('click', function() {
                mobileSearchPanel.classList.remove('is-open');
                mobileSearch.value = '';
                filterItems('');
            });

            function filterItems(query) {
                const q = query.toLowerCase().trim();
                document.querySelectorAll('.menu-item-card, .menu-promo-card, .menu-popular-card').forEach(function(
                    card) {
                    const name = (card.getAttribute('data-item-name') || '').toLowerCase();
                    card.style.display = (!q || name.includes(q)) ? '' : 'none';
                });
                sections.forEach(function(section) {
                    const vis = section.querySelectorAll(
                        '.menu-item-card:not([style*="display: none"]), .menu-promo-card:not([style*="display: none"]), .menu-popular-card:not([style*="display: none"])'
                    );
                    section.style.display = vis.length ? '' : 'none';
                });
            }

            desktopSearch.addEventListener('input', function() {
                filterItems(this.value);
                mobileSearch.value = this.value;
            });

            mobileSearch.addEventListener('input', function() {
                filterItems(this.value);
                desktopSearch.value = this.value;
            });

            document.addEventListener('click', function(e) {
                const addBtn = e.target.closest(
                    '.menu-item-card__add, .menu-promo-card__add, .menu-popular-card__add');
                if (!addBtn) return;

                cartCount++;
                updateCartUI();

                addBtn.classList.add('menu-item-card__add--added');
                setTimeout(function() {
                    addBtn.classList.remove('menu-item-card__add--added');
                }, 400);
            });

            function updateCartUI() {
                if (cartCount > 0) {
                    cartCountDesktop.style.display = '';
                    cartCountDesktop.textContent = cartCount;
                } else {
                    cartCountDesktop.style.display = 'none';
                }

                if (cartCount > 0) {
                    mobileCartText.innerHTML = viewCartText + ' &middot; ' + cartCount;
                    mobileCartBtn.classList.add('menu-mobile-bottom__btn--has-items');
                } else {
                    mobileCartText.textContent = startOrderText;
                    mobileCartBtn.classList.remove('menu-mobile-bottom__btn--has-items');
                }
            }

            var modal = document.getElementById('itemModal');
            var modalBackdrop = document.getElementById('itemModalBackdrop');
            var modalClose = document.getElementById('itemModalClose');
            var modalImg = document.getElementById('itemModalImg');
            var modalName = document.getElementById('itemModalName');
            var modalDesc = document.getElementById('itemModalDesc');
            var modalPrice = document.getElementById('itemModalPrice');
            var modalQty = document.getElementById('itemModalQty');
            var modalMinus = document.getElementById('itemModalMinus');
            var modalPlus = document.getElementById('itemModalPlus');
            var modalAddBtn = document.getElementById('itemModalAdd');
            var modalQuantity = 1;
            var modalUnitPrice = 0;

            function extractItemData(card) {
                var name = card.getAttribute('data-item-name') || '';
                var price = '';
                var desc = '';
                var imgSrc = '';

                var priceEl = card.querySelector('.menu-item-card__price, .menu-popular-card__price');
                if (priceEl) price = priceEl.textContent.trim();

                var descEl = card.querySelector('.menu-item-card__desc');
                if (descEl) desc = descEl.textContent.trim();
                if (!desc) desc = card.getAttribute('data-item-desc') || '';

                var imgEl = card.querySelector('.menu-item-card__image, .menu-popular-card__img');
                if (imgEl) imgSrc = imgEl.src;

                return { name: name, price: price, desc: desc, imgSrc: imgSrc };
            }

            function openModal(data) {
                modalQuantity = 1;
                modalQty.textContent = '1';
                modalName.textContent = data.name;
                modalDesc.textContent = data.desc || '';
                modalPrice.textContent = data.price;
                modalImg.src = data.imgSrc || '';
                modalImg.alt = data.name;
                modalUnitPrice = parseFloat((data.price || '').replace(/[^0-9.]/g, '')) || 0;

                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';

                var url = new URL(window.location);
                url.searchParams.set('matchItemName', data.name);
                history.replaceState(null, '', url.toString());
            }

            function closeModal() {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';

                var url = new URL(window.location);
                url.searchParams.delete('matchItemName');
                history.replaceState(null, '', url.toString());
            }

            function updateModalPrice() {
                var total = (modalUnitPrice * modalQuantity).toFixed(2);
                modalPrice.textContent = '$' + total;
            }

            modalMinus.addEventListener('click', function() {
                if (modalQuantity > 1) {
                    modalQuantity--;
                    modalQty.textContent = modalQuantity;
                    updateModalPrice();
                }
            });

            modalPlus.addEventListener('click', function() {
                modalQuantity++;
                modalQty.textContent = modalQuantity;
                updateModalPrice();
            });

            modalAddBtn.addEventListener('click', function() {
                cartCount += modalQuantity;
                updateCartUI();
                closeModal();
            });

            modalClose.addEventListener('click', closeModal);
            modalBackdrop.addEventListener('click', closeModal);

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
            });

            document.addEventListener('click', function(e) {
                var card = e.target.closest('.menu-item-card, .menu-popular-card');
                if (!card) return;
                if (e.target.closest('.menu-item-card__add, .menu-popular-card__add')) return;

                var data = extractItemData(card);
                if (data.name) openModal(data);
            });

            var params = new URLSearchParams(window.location.search);
            var matchItem = params.get('matchItemName');
            if (matchItem) {
                var targetCard = document.querySelector(
                    '.menu-item-card[data-item-name="' + CSS.escape(matchItem) + '"], ' +
                    '.menu-popular-card[data-item-name="' + CSS.escape(matchItem) + '"]'
                );
                if (targetCard) {
                    var section = targetCard.closest('.menu-section');
                    if (section) smoothScrollTo(section.id);
                    setTimeout(function() {
                        openModal(extractItemData(targetCard));
                    }, 300);
                }
            }
        });
    </script>
@endpush
