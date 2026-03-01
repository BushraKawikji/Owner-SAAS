<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Find Your Business') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <label for="business_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Business Name
                    </label>

                    <div class="relative">
                        <input
                            type="text"
                            id="business_name"
                            placeholder="Start typing a restaurant, cafe, bar..."
                            autocomplete="off"
                            class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 pr-10"
                        />

                        <div id="loader" class="absolute right-3 top-1/2 -translate-y-1/2 hidden">
                            <svg class="animate-spin h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                        </div>

                        <div
                            id="dropdown"
                            class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-700 rounded-md shadow-lg border border-gray-200 dark:border-gray-600 hidden max-h-[520px] overflow-y-auto"
                        ></div>
                    </div>

                    <div id="selected-card" class="mt-6 hidden">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Selected Business</p>
                        <div class="rounded-lg border border-indigo-300 dark:border-indigo-600 bg-indigo-50 dark:bg-indigo-900/20 overflow-hidden">
                            <div class="flex items-start gap-4 p-4">
                                <div id="sel-photo-wrap" class="flex-shrink-0 w-20 h-20 rounded-lg overflow-hidden bg-gray-200 dark:bg-gray-600 hidden">
                                    <img id="sel-photo" class="w-full h-full object-cover" src="" alt="" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-start justify-between">
                                        <p id="sel-name" class="font-semibold text-gray-900 dark:text-gray-100"></p>
                                        <button type="button" id="clear-btn" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-xl leading-none ml-2">&times;</button>
                                    </div>
                                    <p id="sel-address" class="text-sm text-gray-500 dark:text-gray-400 mt-0.5"></p>
                                    <div class="flex items-center gap-2 mt-1.5">
                                        <span id="sel-rating" class="text-sm text-yellow-600 dark:text-yellow-400 hidden"></span>
                                        <span id="sel-status" class="text-xs px-2 py-0.5 rounded-full hidden"></span>
                                    </div>
                                    <div id="sel-categories" class="flex flex-wrap gap-1 mt-2"></div>
                                </div>
                            </div>
                            <input type="hidden" id="sel-place-id" name="place_id" value="" />
                        </div>

                        <button
                            type="button"
                            id="store-btn"
                            class="mt-3 w-full inline-flex items-center justify-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 disabled:cursor-not-allowed text-white text-sm font-medium rounded-lg transition-colors"
                        >
                            <span id="store-btn-text">Store This Business</span>
                            <svg id="store-btn-spinner" class="hidden animate-spin ml-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                        </button>

                        <div id="store-feedback" class="mt-2 text-sm hidden"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const input    = document.getElementById('business_name');
        const dropdown = document.getElementById('dropdown');
        const loader   = document.getElementById('loader');
        const card     = document.getElementById('selected-card');
        const clearBtn = document.getElementById('clear-btn');

        const GENERIC_TYPES = ['point_of_interest', 'establishment', 'food', 'store'];
        let timer = null;
        let abortCtrl = null;

        input.addEventListener('input', function () {
            const q = this.value.trim();
            clearTimeout(timer);
            abort();

            if (q.length < 2) {
                hide(dropdown);
                hide(loader);
                dropdown.innerHTML = '';
                return;
            }

            timer = setTimeout(() => search(q),0);
        });

        async function search(query) {
            abortCtrl = new AbortController();
            show(loader);
            dropdown.innerHTML = '<div class="p-4 text-sm text-gray-400 text-center">Searching...</div>';
            show(dropdown);

            try {
                const res = await fetch(`/api/places/autocomplete?query=${enc(query)}`, { signal: abortCtrl.signal });
                const data = await res.json();

                if (!res.ok) {
                    dropdown.innerHTML = `<div class="p-4 text-sm text-red-500">${esc(data.error || 'Search failed.')}</div>`;
                    hide(loader);
                    return;
                }

                if (!data.length) {
                    dropdown.innerHTML = '<div class="p-4 text-sm text-gray-400 text-center">No results found.</div>';
                    hide(loader);
                    return;
                }

                dropdown.innerHTML = data.map((_, i) => skeletonHtml(i)).join('');

                const detailPromises = data.map(item =>
                    fetch(`/api/places/${item.place_id}/details`, { signal: abortCtrl.signal })
                        .then(r => r.json())
                        .then(detail => ({ ok: true, detail }))
                        .catch(() => ({ ok: false }))
                );

                const results = await Promise.all(detailPromises);
                hide(loader);

                let html = '';
                results.forEach(r => {
                    if (r.ok && r.detail && !r.detail.error) {
                        html += suggestionHtml(r.detail);
                    }
                });

                dropdown.innerHTML = html || '<div class="p-4 text-sm text-gray-400 text-center">No details available.</div>';
            } catch (err) {
                hide(loader);
                if (err.name === 'AbortError') return;
                dropdown.innerHTML = '<div class="p-4 text-sm text-red-500">Network error. Check console.</div>';
                console.error('[PlaceSearch]', err);
            }
        }

        function suggestionHtml(p) {
            const cats = (p.categories || []).filter(c => !GENERIC_TYPES.includes(c));
            const statusLabel = formatStatus(p.business_status);
            const statusClass = statusColor(p.business_status);

            return `
            <button type="button"
                class="suggestion w-full text-left flex items-start gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-600 border-b border-gray-100 dark:border-gray-600 last:border-b-0 transition-colors"
                data-json="${escAttr(JSON.stringify(p))}">
                ${p.photo
                    ? `<img src="${escAttr(p.photo)}" class="flex-shrink-0 w-14 h-14 rounded-lg object-cover bg-gray-200" alt="" />`
                    : `<div class="flex-shrink-0 w-14 h-14 rounded-lg bg-gray-200 dark:bg-gray-500 flex items-center justify-center text-gray-400 dark:text-gray-300 text-xs">No img</div>`
                }
                <div class="flex-1 min-w-0">
                    <p class="font-medium text-sm text-gray-900 dark:text-gray-100 truncate">${esc(p.name || 'Unknown')}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5">${esc(p.address || '')}</p>
                    <div class="flex items-center gap-2 mt-1">
                        ${p.rating ? `<span class="text-xs text-yellow-600 dark:text-yellow-400 font-medium">★ ${p.rating}</span>` : ''}
                        ${statusLabel ? `<span class="text-xs px-1.5 py-0.5 rounded ${statusClass}">${statusLabel}</span>` : ''}
                    </div>
                    ${cats.length ? `<div class="flex flex-wrap gap-1 mt-1">${cats.slice(0, 4).map(c => `<span class="text-[10px] bg-gray-100 dark:bg-gray-600 text-gray-600 dark:text-gray-300 px-1.5 py-0.5 rounded">${esc(formatType(c))}</span>`).join('')}</div>` : ''}
                </div>
            </button>`;
        }

        function skeletonHtml(i) {
            return `
            <div class="flex items-start gap-3 px-4 py-3 border-b border-gray-100 dark:border-gray-600 animate-pulse">
                <div class="flex-shrink-0 w-14 h-14 rounded-lg bg-gray-200 dark:bg-gray-500"></div>
                <div class="flex-1 space-y-2 py-1">
                    <div class="h-3 bg-gray-200 dark:bg-gray-500 rounded w-3/4"></div>
                    <div class="h-2.5 bg-gray-200 dark:bg-gray-500 rounded w-full"></div>
                    <div class="h-2.5 bg-gray-200 dark:bg-gray-500 rounded w-1/3"></div>
                </div>
            </div>`;
        }

        dropdown.addEventListener('click', function (e) {
            const btn = e.target.closest('.suggestion');
            if (!btn) return;

            const p = JSON.parse(btn.dataset.json);
            selectPlace(p);
        });

        function selectPlace(p) {
            document.getElementById('sel-place-id').value = p.place_id;
            document.getElementById('sel-name').textContent = p.name || '';
            document.getElementById('sel-address').textContent = p.address || '';
            input.value = p.name || '';

            const photoWrap = document.getElementById('sel-photo-wrap');
            const photoImg  = document.getElementById('sel-photo');
            if (p.photo) {
                photoImg.src = p.photo;
                show(photoWrap);
            } else {
                hide(photoWrap);
            }

            const ratingEl = document.getElementById('sel-rating');
            if (p.rating) {
                ratingEl.textContent = '★ ' + p.rating;
                show(ratingEl);
            } else {
                hide(ratingEl);
            }

            const statusEl = document.getElementById('sel-status');
            const label = formatStatus(p.business_status);
            if (label) {
                statusEl.textContent = label;
                statusEl.className = 'text-xs px-2 py-0.5 rounded-full ' + statusColor(p.business_status);
                show(statusEl);
            } else {
                hide(statusEl);
            }

            const catsEl = document.getElementById('sel-categories');
            const cats = (p.categories || []).filter(c => !GENERIC_TYPES.includes(c));
            catsEl.innerHTML = cats.slice(0, 5).map(c =>
                `<span class="text-xs bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300 px-2 py-0.5 rounded">${esc(formatType(c))}</span>`
            ).join('');

            show(card);
            hide(dropdown);
        }

        const storeBtn     = document.getElementById('store-btn');
        const storeBtnText = document.getElementById('store-btn-text');
        const storeSpinner = document.getElementById('store-btn-spinner');
        const storeFeedback = document.getElementById('store-feedback');
        const csrfToken    = document.querySelector('meta[name="csrf-token"]').content;

        storeBtn.addEventListener('click', async function () {
            const placeId = document.getElementById('sel-place-id').value;
            if (!placeId) return;

            storeBtn.disabled = true;
            storeBtnText.textContent = 'Storing...';
            show(storeSpinner);
            hide(storeFeedback);

            try {
                const res = await fetch('/api/places/store', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ place_id: placeId }),
                });

                const data = await res.json();

                if (res.ok) {
                    storeFeedback.textContent = 'Business stored successfully!';
                    storeFeedback.className = 'mt-2 text-sm text-green-600 dark:text-green-400';
                    storeBtn.disabled = true;
                    storeBtnText.textContent = 'Stored';
                } else {
                    storeFeedback.textContent = data.error || data.message || 'Failed to store business.';
                    storeFeedback.className = 'mt-2 text-sm text-red-500';
                    storeBtn.disabled = false;
                    storeBtnText.textContent = 'Store This Business';
                }

                show(storeFeedback);
            } catch (err) {
                storeFeedback.textContent = 'Network error. Check console.';
                storeFeedback.className = 'mt-2 text-sm text-red-500';
                show(storeFeedback);
                storeBtn.disabled = false;
                storeBtnText.textContent = 'Store This Business';
                console.error('[Store]', err);
            }

            hide(storeSpinner);
        });

        clearBtn.addEventListener('click', function () {
            hide(card);
            hide(storeFeedback);
            storeBtn.disabled = false;
            storeBtnText.textContent = 'Store This Business';
            input.value = '';
            input.focus();
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('#business_name') && !e.target.closest('#dropdown')) {
                hide(dropdown);
            }
        });

        function formatStatus(s) {
            if (!s) return '';
            const map = { OPERATIONAL: 'Open', CLOSED_TEMPORARILY: 'Temporarily Closed', CLOSED_PERMANENTLY: 'Permanently Closed' };
            return map[s] || s;
        }

        function statusColor(s) {
            const map = {
                OPERATIONAL: 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400',
                CLOSED_TEMPORARILY: 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/40 dark:text-yellow-400',
                CLOSED_PERMANENTLY: 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400',
            };
            return map[s] || 'bg-gray-100 text-gray-600';
        }

        function formatType(t) {
            return t.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
        }

        function abort() { if (abortCtrl) { abortCtrl.abort(); abortCtrl = null; } }
        function show(el) { el.classList.remove('hidden'); }
        function hide(el) { el.classList.add('hidden'); }
        function enc(s) { return encodeURIComponent(s); }

        function esc(text) {
            const d = document.createElement('div');
            d.textContent = text;
            return d.innerHTML;
        }

        function escAttr(text) {
            return String(text ?? '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        }
    });
    </script>
    @endpush
</x-app-layout>
