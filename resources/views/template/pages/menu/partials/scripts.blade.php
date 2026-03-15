@php
    $openingHours = ($business ?? null)?->opening_hours;
@endphp

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var orderOnlineText = @json(__('messages.order_online'));
    var viewCartText    = @json(__('messages.view_cart'));

    /* ------------------------------------------------------------------ */
    /* Dropdown toggle (replaces Bootstrap dropdown)                        */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('.header-dropdown__trigger').forEach(function(trigger) {
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            var dropdown = this.closest('.header-dropdown');
            var isOpen = dropdown.classList.contains('is-open');
            document.querySelectorAll('.header-dropdown.is-open').forEach(function(d) {
                d.classList.remove('is-open');
                var btn = d.querySelector('.header-dropdown__trigger');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            });
            if (!isOpen) {
                dropdown.classList.add('is-open');
                this.setAttribute('aria-expanded', 'true');
            }
        });
    });

    document.addEventListener('click', function() {
        document.querySelectorAll('.header-dropdown.is-open').forEach(function(d) {
            d.classList.remove('is-open');
            var btn = d.querySelector('.header-dropdown__trigger');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        });
    });

    /* ------------------------------------------------------------------ */
    /* Open / Closed status                                                */
    /* ------------------------------------------------------------------ */
    (function updateOpenClosedStatus() {
        var openingHours = @json($openingHours);
        var openText     = @json(__('messages.open_now'));
        var closedText   = @json(__('messages.closed'));
        var label   = document.getElementById('menuStatusLabel');
        var wrapper = document.getElementById('menuOpenStatus');
        if (!label || !openingHours || !Array.isArray(openingHours)) return;

        var now    = new Date();
        var jsDay  = now.getDay();
        var dayMap = {0:6, 1:0, 2:1, 3:2, 4:3, 5:4, 6:5};
        var hoursString = openingHours[dayMap[jsDay]] || '';
        var parts     = hoursString.split(': ');
        var timeRange = parts.length > 1 ? parts.slice(1).join(': ') : hoursString;

        if (!timeRange || /closed/i.test(timeRange) || /مغلق/i.test(timeRange)) {
            label.textContent = closedText;
            label.className = 'menu-info__status-label menu-info__status-label--closed';
            return;
        }

        if (/open\s*24\s*hours/i.test(timeRange) || /24\s*ساعة/i.test(timeRange)) {
            label.textContent = openText;
            label.className = 'menu-info__status-label menu-info__status-label--open';
            return;
        }

        var ranges = timeRange.split(',');
        var isOpen = false;
        var nowMinutes = now.getHours() * 60 + now.getMinutes();

        for (var r = 0; r < ranges.length; r++) {
            var match = ranges[r].trim().match(/(\d{1,2}):(\d{2})\s*(AM|PM|am|pm)?\s*[\u2013\-–]\s*(\d{1,2}):(\d{2})\s*(AM|PM|am|pm)?/);
            if (!match) continue;

            var startH = parseInt(match[1]), startM = parseInt(match[2]), startP = (match[3] || '').toUpperCase();
            var endH   = parseInt(match[4]), endM   = parseInt(match[5]), endP   = (match[6] || '').toUpperCase();

            if (startP === 'PM' && startH !== 12) startH += 12;
            if (startP === 'AM' && startH === 12) startH = 0;
            if (endP === 'PM' && endH !== 12) endH += 12;
            if (endP === 'AM' && endH === 12) endH = 0;

            var startMin = startH * 60 + startM;
            var endMin   = endH * 60 + endM;

            if (endMin <= startMin) {
                if (nowMinutes >= startMin || nowMinutes < endMin) { isOpen = true; break; }
            } else {
                if (nowMinutes >= startMin && nowMinutes < endMin) { isOpen = true; break; }
            }
        }

        label.textContent = isOpen ? openText : closedText;
        label.className = isOpen
            ? 'menu-info__status-label menu-info__status-label--open'
            : 'menu-info__status-label menu-info__status-label--closed';
    })();

    /* ------------------------------------------------------------------ */
    /* Sidebar + mobile category navigation                                */
    /* ------------------------------------------------------------------ */
    var sections           = document.querySelectorAll('.menu-section[data-category]');
    var sidebarNav         = document.getElementById('sidebarNav');
    var mobileCategoryList = document.getElementById('mobileCategoryList');
    var mobileSearchToggle = document.getElementById('mobileSearchToggle');
    var mobileSearchPanel  = document.getElementById('mobileSearchPanel');
    var mobileSearchClose  = document.getElementById('mobileSearchClose');
    var desktopSearch      = document.getElementById('menuSearchDesktop');
    var mobileSearch       = document.getElementById('menuSearchMobile');
    var mobileCartBtn      = document.getElementById('mobileCartBtn');
    var mobileCartText     = document.getElementById('mobileCartText');
    var cartCountBadges    = document.querySelectorAll('.menu-header__cart-count');

    var cartCount = 0;

    sections.forEach(function(section, index) {
        var cat = section.getAttribute('data-category');
        var id  = section.id;

        var link = document.createElement('a');
        link.href = '#' + id;
        link.className = 'menu-sidebar__link' + (index === 0 ? ' menu-sidebar__link--active' : '');
        link.textContent = cat;
        link.addEventListener('click', function(e) {
            e.preventDefault();
            smoothScrollTo(id);
        });
        sidebarNav.appendChild(link);

        var pill = document.createElement('button');
        pill.className = 'menu-categories-bar__pill' + (index === 0 ? ' menu-categories-bar__pill--active' : '');
        pill.textContent = cat;
        pill.addEventListener('click', function() {
            smoothScrollTo(id);
        });
        mobileCategoryList.appendChild(pill);
    });

    function smoothScrollTo(id) {
        var el = document.getElementById(id);
        if (!el) return;
        var headerH = document.getElementById('menuHeader').offsetHeight;
        var barH = window.innerWidth < 992
            ? (document.getElementById('menuCategoriesBar') ? document.getElementById('menuCategoriesBar').offsetHeight : 0)
            : 0;
        var top = el.getBoundingClientRect().top + window.pageYOffset - headerH - barH - 12;
        window.scrollTo({ top: top, behavior: 'instant' });
    }

    /* ------------------------------------------------------------------ */
    /* Scroll spy                                                          */
    /* ------------------------------------------------------------------ */
    var ticking = false;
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
        var headerH = document.getElementById('menuHeader').offsetHeight;
        var barH = window.innerWidth < 992
            ? (document.getElementById('menuCategoriesBar') ? document.getElementById('menuCategoriesBar').offsetHeight : 0)
            : 0;
        var offset = headerH + barH + 40;

        var currentId = '';
        sections.forEach(function(section) {
            if (section.getBoundingClientRect().top <= offset) {
                currentId = section.id;
            }
        });

        if (!currentId && sections.length) currentId = sections[0].id;

        sidebarNav.querySelectorAll('.menu-sidebar__link').forEach(function(link) {
            link.classList.toggle('menu-sidebar__link--active', link.getAttribute('href') === '#' + currentId);
        });

        var pills = mobileCategoryList.querySelectorAll('.menu-categories-bar__pill');
        var activeIndex = 0;
        pills.forEach(function(pill, i) {
            var isActive = sections[i] && sections[i].id === currentId;
            pill.classList.toggle('menu-categories-bar__pill--active', isActive);
            if (isActive) activeIndex = i;
        });

        if (pills[activeIndex]) {
            pills[activeIndex].scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        }
    }

    /* ------------------------------------------------------------------ */
    /* Mobile search                                                       */
    /* ------------------------------------------------------------------ */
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

    /* ------------------------------------------------------------------ */
    /* Search filtering                                                    */
    /* ------------------------------------------------------------------ */
    function filterItems(query) {
        var q = query.toLowerCase().trim();
        document.querySelectorAll('.menu-item-card, .menu-promo-card, .menu-popular-card').forEach(function(card) {
            var name = (card.getAttribute('data-item-name') || '').toLowerCase();
            card.style.display = (!q || name.includes(q)) ? '' : 'none';
        });
        sections.forEach(function(section) {
            var vis = section.querySelectorAll(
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

    /* ------------------------------------------------------------------ */
    /* Cart                                                                */
    /* ------------------------------------------------------------------ */
    document.addEventListener('click', function(e) {
        var addBtn = e.target.closest('.menu-item-card__add, .menu-promo-card__add, .menu-popular-card__add');
        if (!addBtn) return;

        cartCount++;
        updateCartUI();

        addBtn.classList.add('menu-item-card__add--added');
        setTimeout(function() { addBtn.classList.remove('menu-item-card__add--added'); }, 400);
    });

    function updateCartUI() {
        cartCountBadges.forEach(function(badge) {
            if (cartCount > 0) {
                badge.style.display = '';
                badge.textContent = cartCount;
            } else {
                badge.style.display = 'none';
            }
        });

        if (cartCount > 0) {
            mobileCartText.innerHTML = viewCartText + ' &middot; ' + cartCount;
            mobileCartBtn.classList.add('menu-mobile-bottom__btn--has-items');
        } else {
            mobileCartText.textContent = orderOnlineText;
            mobileCartBtn.classList.remove('menu-mobile-bottom__btn--has-items');
        }
    }

    /* ------------------------------------------------------------------ */
    /* Item detail modal                                                   */
    /* ------------------------------------------------------------------ */
    var modal         = document.getElementById('itemModal');
    var modalBackdrop = document.getElementById('itemModalBackdrop');
    var modalClose    = document.getElementById('itemModalClose');
    var modalImg      = document.getElementById('itemModalImg');
    var modalName     = document.getElementById('itemModalName');
    var modalDesc     = document.getElementById('itemModalDesc');
    var modalPrice    = document.getElementById('itemModalPrice');
    var modalQty      = document.getElementById('itemModalQty');
    var modalMinus    = document.getElementById('itemModalMinus');
    var modalPlus     = document.getElementById('itemModalPlus');
    var modalAddBtn   = document.getElementById('itemModalAdd');
    var modalQuantity = 1;
    var modalUnitPrice = 0;
    var modalCurrency = '';

    function extractItemData(card) {
        var name   = card.getAttribute('data-item-name') || '';
        var price  = '';
        var desc   = '';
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
        var priceMatch = (data.price || '').match(/[\d.]+([\s\S]*)/);
        modalCurrency = priceMatch ? priceMatch[1].trim() : '';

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
        modalPrice.textContent = total + (modalCurrency ? ' ' + modalCurrency : '');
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

    /* ------------------------------------------------------------------ */
    /* Deep link: open modal from URL param                                */
    /* ------------------------------------------------------------------ */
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
            setTimeout(function() { openModal(extractItemData(targetCard)); }, 300);
        }
    }
});
</script>
@endpush
