<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.find_business_heading') }} — {{ config('app.name', 'Restaurant') }}</title>

    <style>
        @if(app()->getLocale() === 'ar')
        @font-face{font-family:'Tajawal';font-style:normal;font-weight:400;font-display:swap;src:url('/fonts/tajawal/tajawal-400-arabic.woff2') format('woff2')}
        @font-face{font-family:'Tajawal';font-style:normal;font-weight:700;font-display:swap;src:url('/fonts/tajawal/tajawal-700-arabic.woff2') format('woff2')}
        @else
        @font-face{font-family:'Inter';font-style:normal;font-weight:400;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @font-face{font-family:'Inter';font-style:normal;font-weight:600;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @font-face{font-family:'Inter';font-style:normal;font-weight:700;font-display:swap;src:url('/fonts/inter/inter-latin.woff2') format('woff2')}
        @endif
        :root,html[lang="en"]{--font-body:'Inter',system-ui,sans-serif}html[lang="ar"]{--font-body:'Tajawal',system-ui,sans-serif}
        :root{--color-primary:{{ $brandColors['primary'] }};--color-primary-hover:{{ $brandColors['primaryHover'] }};--color-primary-rgb:{{ $brandColors['primaryRgb'] }};--color-dark:#1a1a1a;--color-muted:#595f66}
        *,::after,::before{box-sizing:border-box}body{margin:0;font-family:var(--font-body);color:var(--color-dark);background:#f5f5f5;line-height:1.5}
        img,svg{display:block;max-width:100%}a{color:inherit}button{font-family:inherit}
        .u-hidden{display:none!important}.u-flex{display:flex}
    </style>

    @include('template.partials.font-preload')
    @include('template.partials.vite-assets', ['cssEntry' => 'resources/css/template-auth.css'])
</head>

<body>
    <section class="auth-page">
        <div class="find-biz" style="max-width: 600px;" id="searchPanel">

            <h1 class="auth-card__title" style="font-size: 1.85rem;">
                {{ __('messages.find_business_heading') }}</h1>
            <p class="auth-card__subtitle">
                {{ __('messages.find_business_subtitle') }}</p>

            <div class="find-biz__input-wrap" style="margin-bottom: 0.75rem;">
                <div class="auth-input-group">
                    <span class="auth-input-group__icon">
                        <x-icon name="search" />
                    </span>
                    <input id="bizSearch" type="text" class="auth-input-group__input"
                        placeholder="{{ __('messages.search_placeholder') }}" aria-label="{{ __('messages.search_placeholder') }}" autocomplete="off">
                </div>
            </div>

            <div id="bizLoading" class="u-hidden">
                <div class="find-biz__spinner">
                    <div class="find-biz__dot"></div>
                    <div class="find-biz__dot"></div>
                    <div class="find-biz__dot"></div>
                </div>
            </div>

            <div id="bizResults" class="u-hidden"></div>

            <div id="bizFooter" class="u-hidden" style="justify-content:space-between;align-items:center;padding-top:0.75rem;margin-top:0.5rem;border-top:1px solid #eee;">
                <span style="color:var(--color-muted);font-size:0.8rem;">{{ __('messages.powered_by') }} <strong>Google
                        Places</strong></span>
                <span style="color:var(--color-muted);font-size:0.8rem;" id="bizCount"></span>
            </div>
        </div>

        <div class="find-biz__overlay u-hidden" id="bizExistsOverlay">
            <div class="find-biz__dialog" style="max-width: 440px; width: 100%; background:#fff;border-radius:16px;padding:2rem 1.5rem;box-shadow:0 8px 30px rgba(0,0,0,.15);">
                <div style="text-align:center;">
                    <div style="display:inline-flex;align-items:center;justify-content:center;border-radius:50%;margin-bottom:0.75rem;width:64px;height:64px;background:#fff3cd;">
                        <x-icon name="building-exclamation" style="font-size: 1.7rem; color: #997404;" />
                    </div>
                    <h3 style="font-weight:700;font-size:1.3rem;margin-bottom:0.5rem;">
                        {{ __('messages.business_exists_title') }}
                    </h3>
                    <p style="color:var(--color-muted);font-size:0.9rem;line-height:1.6;margin-bottom:1.25rem;">
                        {{ __('messages.business_exists_message') }}
                    </p>
                    <a href="{{ route('home', ['locale' => app()->getLocale()]) }}"
                        class="btn-order-online" style="display:flex;justify-content:center;width:100%;font-weight:600;font-size:0.92rem;padding:0.65rem 1.25rem;border-radius:28px;">
                        {{ __('messages.go_to_business') }}
                        <x-icon name="arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}" style="margin-inline-start:0.25rem;" />
                    </a>
                </div>
            </div>
        </div>

        <div class="find-biz u-hidden" style="max-width: 600px;" id="processingPanel">
            <div style="text-align:center;margin-bottom:1rem;">
                <div class="find-biz__proc-spinner" id="processingSpinner" role="status"
                    style="width:3rem;height:3rem;border:3px solid #e5e7eb;border-top-color:var(--color-primary);border-radius:50%;animation:procSpin .7s linear infinite;display:inline-block;margin-bottom:0.75rem;"></div>
                <h2 style="font-weight:700;font-size:1.5rem;margin-bottom:0.25rem;" id="processingTitle">
                    Setting up your restaurant</h2>
                <p style="color:var(--color-muted);font-size:0.88rem;" id="processingSubtitle">This may take a few
                    minutes. Please don't close this page.</p>
            </div>

            <div style="display:flex;flex-direction:column;gap:0.75rem;" id="processingSteps">
                <div class="find-biz__step" data-step="saving">
                    <div class="step-icon"><x-icon name="circle" /></div>
                    <div style="flex:1;">
                        <span style="font-weight:600;font-size:0.9rem;">Extracting business information</span>
                        <div class="step-detail u-hidden" style="color:var(--color-muted);font-size:0.78rem;"></div>
                    </div>
                </div>
                <div class="find-biz__step" data-step="scraping">
                    <div class="step-icon"><x-icon name="circle" /></div>
                    <div style="flex:1;">
                        <span style="font-weight:600;font-size:0.9rem;">Scraping menu & delivery platforms</span>
                        <div class="step-detail u-hidden" style="color:var(--color-muted);font-size:0.78rem;"></div>
                    </div>
                </div>
                <div class="find-biz__step" data-step="brand">
                    <div class="step-icon"><x-icon name="circle" /></div>
                    <div style="flex:1;">
                        <span style="font-weight:600;font-size:0.9rem;">Generating brand identity</span>
                        <div class="step-detail u-hidden" style="color:var(--color-muted);font-size:0.78rem;"></div>
                    </div>
                </div>
            </div>

            <div class="u-hidden" style="margin-top:1rem;" id="pipelineError">
                <div style="display:flex;align-items:flex-start;gap:0.5rem;padding:0.75rem 1rem;border-radius:8px;background:#fee2e2;color:#991b1b;margin-bottom:0.75rem;" role="alert">
                    <x-icon name="exclamation-triangle-fill" style="margin-top:2px;" />
                    <div>
                        <strong>Something went wrong</strong>
                        <p style="margin:0.25rem 0 0;font-size:0.85rem;" id="pipelineErrorMessage"></p>
                    </div>
                </div>
                <button class="btn-order-online" style="display:flex;justify-content:center;width:100%;font-weight:600;font-size:0.92rem;padding:0.65rem 1.25rem;border-radius:28px;background:var(--color-dark);color:#fff;"
                    id="retryBtn">
                    <x-icon name="arrow-clockwise" style="margin-inline-end:0.25rem;" /> Try again
                </button>
            </div>
        </div>
    </section>

    <style>
        @keyframes procSpin { to { transform: rotate(360deg); } }
        .find-biz__step {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            border-radius: 8px;
            background: #f8f9fa;
        }
        .find-biz__step .step-icon { color: var(--color-muted); }
        .find-biz__step .step-icon svg { width: 16px; height: 16px; }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var noResultsText = @json(__('messages.no_results'));
            var resultsFoundText = @json(__('messages.results_found'));
            var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            var input = document.getElementById('bizSearch');
            var resultsEl = document.getElementById('bizResults');
            var loadingEl = document.getElementById('bizLoading');
            var footerEl = document.getElementById('bizFooter');
            var countEl = document.getElementById('bizCount');
            var debounceTimer;
            var currentController = null;

            function hdrs() {
                return { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken };
            }

            var svgIcons = {
                'star-fill': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" style="color:#f59e0b;"><path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/></svg>',
                'star-half': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" style="color:#f59e0b;"><path d="M5.354 5.119 7.538.792A.52.52 0 0 1 8 .5c.183 0 .366.097.465.292l2.184 4.327 4.898.696A.54.54 0 0 1 16 6.32a.55.55 0 0 1-.17.445l-3.523 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256a.5.5 0 0 1-.146.05c-.342.06-.668-.254-.6-.642l.83-4.73L.173 6.765a.55.55 0 0 1-.172-.403.6.6 0 0 1 .085-.302.51.51 0 0 1 .37-.245zM8 12.027a.5.5 0 0 1 .232.056l3.686 1.894-.694-3.957a.56.56 0 0 1 .162-.505l2.907-2.77-4.052-.576a.53.53 0 0 1-.393-.288L8.001 2.223 8 2.226z"/></svg>',
                'star': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" style="color:#f59e0b;"><path d="M2.866 14.85c-.078.444.36.791.746.593l4.39-2.256 4.389 2.256c.386.198.824-.149.746-.592l-.83-4.73 3.522-3.356c.33-.314.16-.888-.282-.95l-4.898-.696L8.465.792a.513.513 0 0 0-.927 0L5.354 5.12l-4.898.696c-.441.062-.612.636-.283.95l3.523 3.356-.83 4.73zm4.905-2.767-3.686 1.894.694-3.957a.56.56 0 0 0-.163-.505L1.71 6.745l4.052-.576a.53.53 0 0 0 .393-.288L8 2.223l1.847 3.658a.53.53 0 0 0 .393.288l4.052.575-2.906 2.77a.56.56 0 0 0-.163.506l.694 3.957-3.686-1.894a.5.5 0 0 0-.461 0z"/></svg>',
                'shop': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" style="color:var(--color-muted);font-size:1.4rem;"><path d="M2.97 1.35A1 1 0 0 1 3.73 1h8.54a1 1 0 0 1 .76.35l2.609 3.044A1.5 1.5 0 0 1 16 5.37v.255a2.375 2.375 0 0 1-4.25 1.458A2.37 2.37 0 0 1 9.875 8 2.37 2.37 0 0 1 8 7.083 2.37 2.37 0 0 1 6.125 8a2.37 2.37 0 0 1-1.875-.917A2.375 2.375 0 0 1 0 5.625V5.37a1.5 1.5 0 0 1 .361-.976zm1.78 4.275a1.375 1.375 0 0 0 2.75 0 .5.5 0 0 1 1 0 1.375 1.375 0 0 0 2.75 0 .5.5 0 0 1 1 0 1.375 1.375 0 1 0 2.75 0V5.37a.5.5 0 0 0-.12-.325L12.27 2H3.73L1.12 5.045A.5.5 0 0 0 1 5.37v.255a1.375 1.375 0 0 0 2.75 0 .5.5 0 0 1 1 0M1.5 8.5A.5.5 0 0 1 2 9v6h1v-5a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v5h6V9a.5.5 0 0 1 1 0v6h.5a.5.5 0 0 1 0 1H.5a.5.5 0 0 1 0-1H1V9a.5.5 0 0 1 .5-.5M4 15h3v-5H4zm5-5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1zm3 0h-2v3h2z"/></svg>',
                'check-circle-fill': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#16a34a" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg>',
                'x-circle-fill': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#dc2626" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 4.646a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z"/></svg>',
                'dash-circle': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#f59e0b" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="M4 8a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7A.5.5 0 0 1 4 8"/></svg>',
                'circle': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/></svg>'
            };

            function renderStars(rating) {
                if (!rating) return '';
                var full = Math.floor(rating), half = (rating - full) >= 0.3, html = '';
                for (var i = 0; i < 5; i++) {
                    html += i < full ? svgIcons['star-fill'] : (i === full && half ? svgIcons['star-half'] : svgIcons['star']);
                }
                return html;
            }

            function show(el) { el.classList.remove('u-hidden'); }
            function hide(el) { el.classList.add('u-hidden'); }

            function renderResults(places) {
                hide(loadingEl);
                if (!places.length) {
                    resultsEl.innerHTML = '<p style="text-align:center;color:var(--color-muted);padding:0.75rem 0;font-size:0.88rem;">' + noResultsText + '</p>';
                    show(resultsEl);
                    hide(footerEl);
                    return;
                }
                var html = '';
                places.forEach(function(place) {
                    var photoHtml = place.photo
                        ? '<img src="' + place.photo + '" alt="' + (place.name || '') + '" class="find-biz__thumb" style="border-radius:6px;">'
                        : '<div class="find-biz__thumb" style="border-radius:6px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;">' + svgIcons['shop'] + '</div>';
                    var ratingHtml = place.rating
                        ? '<div style="display:flex;align-items:center;gap:2px;margin-top:4px;font-size:0.75rem;">' + renderStars(place.rating) + '<span style="color:var(--color-muted);margin-inline-start:4px;font-size:0.8rem;">' + place.rating + '</span></div>'
                        : '';
                    html += '<div class="find-biz__result" style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 0.25rem;" data-place-id="' + (place.place_id || '') + '">'
                        + photoHtml
                        + '<div style="flex:1;min-width:0;">'
                        + '<h6 style="margin:0;font-weight:700;font-size:0.92rem;">' + (place.name || '') + '</h6>'
                        + '<p style="margin:0;color:var(--color-muted);font-size:0.8rem;">' + (place.address || '') + '</p>'
                        + ratingHtml + '</div></div>';
                });
                resultsEl.innerHTML = html;
                show(resultsEl);
                footerEl.style.display = 'flex';
                footerEl.classList.remove('u-hidden');
                countEl.textContent = places.length + ' ' + resultsFoundText;
                resultsEl.querySelectorAll('[data-place-id]').forEach(function(el) {
                    el.addEventListener('click', function() { selectPlace(el.getAttribute('data-place-id')); });
                });
            }

            function updateStep(stepName, status, detail) {
                var stepEl = document.querySelector('[data-step="' + stepName + '"]');
                if (!stepEl) return;
                var iconEl = stepEl.querySelector('.step-icon');
                var detailEl = stepEl.querySelector('.step-detail');
                var bgs = { done: '#f0fdf4', active: '#eff6ff', error: '#fef2f2', skipped: '#fffbeb' };
                var icons = { done: 'check-circle-fill', active: null, error: 'x-circle-fill', skipped: 'dash-circle' };
                stepEl.style.background = bgs[status] || '#f8f9fa';
                if (status === 'active') {
                    iconEl.innerHTML = '<div style="width:16px;height:16px;border:2px solid #e5e7eb;border-top-color:var(--color-primary);border-radius:50%;animation:procSpin .7s linear infinite;"></div>';
                } else {
                    iconEl.innerHTML = svgIcons[icons[status] || 'circle'] || svgIcons['circle'];
                }
                if (detail && detailEl) { detailEl.textContent = detail; show(detailEl); }
                else if (detailEl) { hide(detailEl); }
            }

            function showError(message) {
                hide(document.getElementById('processingSpinner'));
                document.getElementById('processingTitle').textContent = 'Setup encountered an issue';
                document.getElementById('processingSubtitle').textContent = '';
                show(document.getElementById('pipelineError'));
                document.getElementById('pipelineErrorMessage').textContent = message;
            }

            function showSuccess() {
                hide(document.getElementById('processingSpinner'));
                document.getElementById('processingTitle').textContent = 'Your restaurant is ready!';
                document.getElementById('processingSubtitle').innerHTML =
                    '<a href="{{ route("dashboard", ["locale" => app()->getLocale()]) }}" class="btn-order-online" style="display:inline-flex;font-weight:600;padding:0.65rem 1.25rem;border-radius:28px;margin-top:0.75rem;">Go to Dashboard</a>';
            }

            function resetProcessingPanel() {
                show(document.getElementById('processingSpinner'));
                document.getElementById('processingTitle').textContent = 'Setting up your restaurant';
                document.getElementById('processingSubtitle').textContent = "This may take a few minutes. Please don't close this page.";
                hide(document.getElementById('pipelineError'));
                ['saving', 'scraping', 'brand'].forEach(function(step) { updateStep(step, 'pending'); });
            }

            async function runPipeline(placeId) {
                var businessId = null;
                updateStep('saving', 'active', 'Fetching details from Google Places...');
                try {
                    var res = await fetch('/api/pipeline/extract-info', { method: 'POST', headers: hdrs(), body: JSON.stringify({ place_id: placeId }) });
                    var data = await res.json();
                    if (res.status === 409) { hide(document.getElementById('processingPanel')); show(document.getElementById('bizExistsOverlay')); return; }
                    if (!res.ok) throw new Error(data.message || data.error || 'Failed to extract business info.');
                    businessId = data.business_id;
                    updateStep('saving', 'done', 'Business details saved successfully.');
                } catch (err) { updateStep('saving', 'error', err.message); showError(err.message); return; }

                updateStep('scraping', 'active', 'Searching delivery platforms & scraping menu...');
                try {
                    var res = await fetch('/api/pipeline/scrape-menu', { method: 'POST', headers: hdrs(), body: JSON.stringify({ business_id: businessId }) });
                    var data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Failed to scrape menu.');
                    var menuInfo = data.menu || {};
                    updateStep('scraping', menuInfo.scraped ? 'done' : 'skipped', menuInfo.message || (menuInfo.scraped ? 'Menu scraped successfully.' : 'No menu source found. Continuing...'));
                } catch (err) { updateStep('scraping', 'skipped', 'Menu scraping skipped: ' + err.message); }

                updateStep('brand', 'active', 'Generating headlines, hero image & brand colors...');
                try {
                    var res = await fetch('/api/pipeline/generate-brand', { method: 'POST', headers: hdrs(), body: JSON.stringify({ business_id: businessId }) });
                    var data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Failed to generate brand.');
                    var brandInfo = data.brand || {};
                    var details = [];
                    if (brandInfo.authority_headline_en) details.push('Authority headline');
                    if (brandInfo.emotional_sentence_en) details.push('Emotional statement');
                    if (brandInfo.hero_img) details.push('Hero image');
                    if (brandInfo.brand_colors) details.push('Color palette');
                    updateStep('brand', 'done', details.length ? details.join(' \u2022 ') : 'Brand generated.');
                } catch (err) { updateStep('brand', 'error', err.message); showError('Brand generation failed: ' + err.message); return; }
                showSuccess();
            }

            var lastPlaceId = null;
            function selectPlace(placeId) {
                if (!placeId) return;
                lastPlaceId = placeId;
                hide(document.getElementById('searchPanel'));
                show(document.getElementById('processingPanel'));
                resetProcessingPanel();
                runPipeline(placeId);
            }

            document.getElementById('retryBtn').addEventListener('click', function() {
                if (!lastPlaceId) { hide(document.getElementById('processingPanel')); show(document.getElementById('searchPanel')); return; }
                resetProcessingPanel();
                runPipeline(lastPlaceId);
            });

            function handleSearch() {
                var query = input.value.trim();
                if (query.length < 2) { hide(resultsEl); resultsEl.innerHTML = ''; hide(loadingEl); hide(footerEl); return; }
                if (currentController) currentController.abort();
                currentController = new AbortController();
                hide(resultsEl); hide(footerEl); show(loadingEl);
                fetch('/api/places/autocomplete?query=' + encodeURIComponent(query), { signal: currentController.signal, headers: { 'Accept': 'application/json' } })
                    .then(function(r) { return r.json(); })
                    .then(renderResults)
                    .catch(function(err) { if (err.name !== 'AbortError') hide(loadingEl); });
            }

            input.addEventListener('input', function() { clearTimeout(debounceTimer); debounceTimer = setTimeout(handleSearch, 100); });
        });
    </script>
</body>

</html>
