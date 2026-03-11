<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.find_business_heading') }} — {{ config('app.name', 'Restaurant') }}</title>

    @if(app()->getLocale() === 'ar')
        <link rel="preload" href="/fonts/tajawal/tajawal-400-arabic.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/tajawal/tajawal-800-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @else
        <link rel="preload" href="/fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    @endif

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
</head>

<body class="bg-light">
    <section class="d-flex align-items-center justify-content-center" style="min-height: 100vh; padding: 2rem 1rem;">
        {{-- Search panel --}}
        <div class="find-biz bg-white rounded-4 shadow-sm p-4 p-sm-5 w-100" style="max-width: 600px;" id="searchPanel">

            <h1 class="text-center fw-bold mb-1" style="font-family: var(--font-display); font-size: 1.85rem;">
                {{ __('messages.find_business_heading') }}</h1>
            <p class="text-center text-muted mb-4" style="font-size: 0.92rem;">
                {{ __('messages.find_business_subtitle') }}</p>

            <div class="find-biz__input-wrap mb-3">
                <div class="input-group">
                    <span class="input-group-text text-muted">
                        <x-icon name="search" />
                    </span>
                    <input id="bizSearch" type="text" class="form-control"
                        placeholder="{{ __('messages.search_placeholder') }}" aria-label="{{ __('messages.search_placeholder') }}" autocomplete="off">
                </div>
            </div>

            <div id="bizLoading" class="d-none">
                <div class="find-biz__spinner">
                    <div class="find-biz__dot"></div>
                    <div class="find-biz__dot"></div>
                    <div class="find-biz__dot"></div>
                </div>
            </div>

            <div id="bizResults" class="d-none"></div>

            <div id="bizFooter" class="d-none justify-content-between align-items-center pt-3 mt-2 border-top">
                <span class="text-muted" style="font-size: 0.8rem;">{{ __('messages.powered_by') }} <strong>Google
                        Places</strong></span>
                <span class="text-muted" style="font-size: 0.8rem;" id="bizCount"></span>
            </div>
        </div>

        {{-- Business exists dialog (hidden by default) --}}
        <div class="find-biz__overlay d-none" id="bizExistsOverlay">
            <div class="find-biz__dialog bg-white rounded-4 shadow-lg p-4 p-sm-5"
                style="max-width: 440px; width: 100%;">
                <div class="text-center">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                        style="width: 64px; height: 64px; background: #fff3cd;">
                        <x-icon name="building-exclamation" style="font-size: 1.7rem; color: #997404;" />
                    </div>
                    <h3 class="fw-bold mb-2" style="font-family: var(--font-display); font-size: 1.3rem;">
                        {{ __('messages.business_exists_title') }}
                    </h3>
                    <p class="text-muted mb-4" style="font-size: 0.9rem; line-height: 1.6;">
                        {{ __('messages.business_exists_message') }}
                    </p>
                    <a href="{{ route('home', ['locale' => app()->getLocale()]) }}"
                        class="btn btn-dark rounded-pill fw-semibold px-4 py-2 w-100" style="font-size: 0.92rem;">
                        {{ __('messages.go_to_business') }}
                        <x-icon name="arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}" class="ms-1" />
                    </a>
                </div>
            </div>
        </div>

        {{-- Processing panel (hidden by default) --}}
        <div class="find-biz bg-white rounded-4 shadow-sm p-4 p-sm-5 w-100 d-none" style="max-width: 600px;"
            id="processingPanel">
            <div class="text-center mb-4">
                <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;"
                    id="processingSpinner"></div>
                <h2 class="fw-bold mb-1" style="font-family: var(--font-display); font-size: 1.5rem;"
                    id="processingTitle">
                    Setting up your restaurant</h2>
                <p class="text-muted mb-0" style="font-size: 0.88rem;" id="processingSubtitle">This may take a few
                    minutes. Please don't close this page.</p>
            </div>

            <div class="d-flex flex-column gap-3" id="processingSteps">
                <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background: #f8f9fa;"
                    data-step="saving">
                    <div class="step-icon"><x-icon name="circle" class="text-muted" /></div>
                    <div class="flex-grow-1">
                        <span class="fw-semibold" style="font-size: 0.9rem;">Extracting business information</span>
                        <div class="step-detail text-muted d-none" style="font-size: 0.78rem;"></div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background: #f8f9fa;"
                    data-step="scraping">
                    <div class="step-icon"><x-icon name="circle" class="text-muted" /></div>
                    <div class="flex-grow-1">
                        <span class="fw-semibold" style="font-size: 0.9rem;">Scraping menu & delivery platforms</span>
                        <div class="step-detail text-muted d-none" style="font-size: 0.78rem;"></div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background: #f8f9fa;"
                    data-step="brand">
                    <div class="step-icon"><x-icon name="circle" class="text-muted" /></div>
                    <div class="flex-grow-1">
                        <span class="fw-semibold" style="font-size: 0.9rem;">Generating brand identity</span>
                        <div class="step-detail text-muted d-none" style="font-size: 0.78rem;"></div>
                    </div>
                </div>
            </div>

            {{-- Error display --}}
            <div class="d-none mt-4" id="pipelineError">
                <div class="alert alert-danger d-flex align-items-start gap-2 mb-3" role="alert">
                    <x-icon name="exclamation-triangle-fill" class="mt-1" />
                    <div>
                        <strong>Something went wrong</strong>
                        <p class="mb-0 mt-1" style="font-size: 0.85rem;" id="pipelineErrorMessage"></p>
                    </div>
                </div>
                <button class="btn btn-outline-dark rounded-pill fw-semibold px-4 py-2 w-100"
                    style="font-size: 0.92rem;" id="retryBtn">
                    <x-icon name="arrow-clockwise" class="me-1" /> Try again
                </button>
            </div>
        </div>
    </section>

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

            function headers() {
                return {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                };
            }

            var svgIcons = {
                'star-fill': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" class="text-warning"><path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/></svg>',
                'star-half': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" class="text-warning"><path d="M5.354 5.119 7.538.792A.52.52 0 0 1 8 .5c.183 0 .366.097.465.292l2.184 4.327 4.898.696A.54.54 0 0 1 16 6.32a.55.55 0 0 1-.17.445l-3.523 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256a.5.5 0 0 1-.146.05c-.342.06-.668-.254-.6-.642l.83-4.73L.173 6.765a.55.55 0 0 1-.172-.403.6.6 0 0 1 .085-.302.51.51 0 0 1 .37-.245zM8 12.027a.5.5 0 0 1 .232.056l3.686 1.894-.694-3.957a.56.56 0 0 1 .162-.505l2.907-2.77-4.052-.576a.53.53 0 0 1-.393-.288L8.001 2.223 8 2.226z"/></svg>',
                'star': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" class="text-warning"><path d="M2.866 14.85c-.078.444.36.791.746.593l4.39-2.256 4.389 2.256c.386.198.824-.149.746-.592l-.83-4.73 3.522-3.356c.33-.314.16-.888-.282-.95l-4.898-.696L8.465.792a.513.513 0 0 0-.927 0L5.354 5.12l-4.898.696c-.441.062-.612.636-.283.95l3.523 3.356-.83 4.73zm4.905-2.767-3.686 1.894.694-3.957a.56.56 0 0 0-.163-.505L1.71 6.745l4.052-.576a.53.53 0 0 0 .393-.288L8 2.223l1.847 3.658a.53.53 0 0 0 .393.288l4.052.575-2.906 2.77a.56.56 0 0 0-.163.506l.694 3.957-3.686-1.894a.5.5 0 0 0-.461 0z"/></svg>',
                'shop': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" class="text-muted" style="font-size:1.4rem;"><path d="M2.97 1.35A1 1 0 0 1 3.73 1h8.54a1 1 0 0 1 .76.35l2.609 3.044A1.5 1.5 0 0 1 16 5.37v.255a2.375 2.375 0 0 1-4.25 1.458A2.37 2.37 0 0 1 9.875 8 2.37 2.37 0 0 1 8 7.083 2.37 2.37 0 0 1 6.125 8a2.37 2.37 0 0 1-1.875-.917A2.375 2.375 0 0 1 0 5.625V5.37a1.5 1.5 0 0 1 .361-.976zm1.78 4.275a1.375 1.375 0 0 0 2.75 0 .5.5 0 0 1 1 0 1.375 1.375 0 0 0 2.75 0 .5.5 0 0 1 1 0 1.375 1.375 0 1 0 2.75 0V5.37a.5.5 0 0 0-.12-.325L12.27 2H3.73L1.12 5.045A.5.5 0 0 0 1 5.37v.255a1.375 1.375 0 0 0 2.75 0 .5.5 0 0 1 1 0M1.5 8.5A.5.5 0 0 1 2 9v6h1v-5a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v5h6V9a.5.5 0 0 1 1 0v6h.5a.5.5 0 0 1 0 1H.5a.5.5 0 0 1 0-1H1V9a.5.5 0 0 1 .5-.5M4 15h3v-5H4zm5-5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1zm3 0h-2v3h2z"/></svg>',
                'check-circle-fill': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" class="text-success"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg>',
                'x-circle-fill': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" class="text-danger"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 4.646a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z"/></svg>',
                'dash-circle': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" class="text-warning"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="M4 8a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7A.5.5 0 0 1 4 8"/></svg>',
                'circle': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" class="text-muted"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/></svg>'
            };

            function renderStars(rating) {
                if (!rating) return '';
                var full = Math.floor(rating);
                var half = (rating - full) >= 0.3;
                var html = '';
                for (var i = 0; i < 5; i++) {
                    if (i < full) {
                        html += svgIcons['star-fill'];
                    } else if (i === full && half) {
                        html += svgIcons['star-half'];
                    } else {
                        html += svgIcons['star'];
                    }
                }
                return html;
            }

            function renderResults(places) {
                loadingEl.classList.add('d-none');

                if (!places.length) {
                    resultsEl.innerHTML = '<p class="text-center text-muted py-3" style="font-size:0.88rem;">' +
                        noResultsText + '</p>';
                    resultsEl.classList.remove('d-none');
                    footerEl.classList.add('d-none');
                    footerEl.classList.remove('d-flex');
                    return;
                }

                var html = '';
                places.forEach(function(place) {
                    var photoHtml = place.photo ?
                        '<img src="' + place.photo + '" alt="' + (place.name || '') +
                        '" class="find-biz__thumb rounded">' :
                        '<div class="find-biz__thumb rounded bg-light d-flex align-items-center justify-content-center">' + svgIcons['shop'] + '</div>';
                    var ratingHtml = place.rating ?
                        '<div class="d-flex align-items-center gap-1 mt-1" style="font-size:0.75rem;">' +
                        renderStars(place.rating) +
                        '<span class="text-muted ms-1" style="font-size:0.8rem;">' + place.rating +
                        '</span></div>' :
                        '';

                    html +=
                        '<div class="find-biz__result d-flex align-items-center gap-3 py-3" data-place-id="' +
                        (place.place_id || '') + '" style="cursor:pointer;">' +
                        photoHtml +
                        '<div class="flex-grow-1" style="min-width:0;">' +
                        '<h6 class="mb-0 fw-bold" style="font-size:0.92rem;">' + (place.name || '') +
                        '</h6>' +
                        '<p class="mb-0 text-muted" style="font-size:0.8rem;">' + (place.address || '') +
                        '</p>' +
                        ratingHtml +
                        '</div>' +
                        '</div>';
                });

                resultsEl.innerHTML = html;
                resultsEl.classList.remove('d-none');
                footerEl.classList.remove('d-none');
                footerEl.classList.add('d-flex');
                countEl.textContent = places.length + ' ' + resultsFoundText;

                resultsEl.querySelectorAll('[data-place-id]').forEach(function(el) {
                    el.addEventListener('click', function() {
                        selectPlace(el.getAttribute('data-place-id'));
                    });
                });
            }

            function updateStep(stepName, status, detail) {
                var stepEl = document.querySelector('[data-step="' + stepName + '"]');
                if (!stepEl) return;
                var iconEl = stepEl.querySelector('.step-icon');
                var detailEl = stepEl.querySelector('.step-detail');

                if (status === 'done') {
                    iconEl.innerHTML = svgIcons['check-circle-fill'];
                    stepEl.style.background = '#f0fdf4';
                } else if (status === 'active') {
                    iconEl.innerHTML =
                        '<div class="spinner-border spinner-border-sm text-primary" role="status"></div>';
                    stepEl.style.background = '#eff6ff';
                } else if (status === 'error') {
                    iconEl.innerHTML = svgIcons['x-circle-fill'];
                    stepEl.style.background = '#fef2f2';
                } else if (status === 'skipped') {
                    iconEl.innerHTML = svgIcons['dash-circle'];
                    stepEl.style.background = '#fffbeb';
                } else {
                    iconEl.innerHTML = svgIcons['circle'];
                    stepEl.style.background = '#f8f9fa';
                }

                if (detail && detailEl) {
                    detailEl.textContent = detail;
                    detailEl.classList.remove('d-none');
                } else if (detailEl) {
                    detailEl.classList.add('d-none');
                }
            }

            function showError(message) {
                document.getElementById('processingSpinner').classList.add('d-none');
                document.getElementById('processingTitle').textContent = 'Setup encountered an issue';
                document.getElementById('processingSubtitle').textContent = '';
                document.getElementById('pipelineError').classList.remove('d-none');
                document.getElementById('pipelineErrorMessage').textContent = message;
            }

            function showSuccess() {
                document.getElementById('processingSpinner').classList.add('d-none');
                document.getElementById('processingTitle').textContent = 'Your restaurant is ready!';
                document.getElementById('processingSubtitle').innerHTML =
                    '<a href="{{ route("dashboard", ["locale" => app()->getLocale()]) }}" class="btn btn-dark rounded-pill fw-semibold px-4 py-2 mt-3">Go to Dashboard</a>';
            }

            function resetProcessingPanel() {
                document.getElementById('processingSpinner').classList.remove('d-none');
                document.getElementById('processingTitle').textContent = 'Setting up your restaurant';
                document.getElementById('processingSubtitle').textContent =
                    'This may take a few minutes. Please don\'t close this page.';
                document.getElementById('pipelineError').classList.add('d-none');
                ['saving', 'scraping', 'brand'].forEach(function(step) {
                    updateStep(step, 'pending');
                });
            }

            async function runPipeline(placeId) {
                var businessId = null;

                // Step 1: Extract business info
                updateStep('saving', 'active', 'Fetching details from Google Places...');
                try {
                    var res = await fetch('/api/pipeline/extract-info', {
                        method: 'POST',
                        headers: headers(),
                        body: JSON.stringify({ place_id: placeId })
                    });
                    var data = await res.json();

                    if (res.status === 409) {
                        document.getElementById('processingPanel').classList.add('d-none');
                        document.getElementById('bizExistsOverlay').classList.remove('d-none');
                        return;
                    }

                    if (!res.ok) {
                        throw new Error(data.message || data.error || 'Failed to extract business info.');
                    }

                    businessId = data.business_id;
                    updateStep('saving', 'done', 'Business details saved successfully.');
                } catch (err) {
                    updateStep('saving', 'error', err.message);
                    showError(err.message);
                    return;
                }

                // Step 2: Scrape menu from microservice
                updateStep('scraping', 'active', 'Searching delivery platforms & scraping menu...');
                try {
                    var res = await fetch('/api/pipeline/scrape-menu', {
                        method: 'POST',
                        headers: headers(),
                        body: JSON.stringify({ business_id: businessId })
                    });
                    var data = await res.json();

                    if (!res.ok) {
                        throw new Error(data.message || 'Failed to scrape menu.');
                    }

                    var menuInfo = data.menu || {};
                    if (menuInfo.scraped) {
                        updateStep('scraping', 'done', menuInfo.message || 'Menu scraped successfully.');
                    } else {
                        updateStep('scraping', 'skipped', menuInfo.message || 'No menu source found. Continuing...');
                    }
                } catch (err) {
                    updateStep('scraping', 'skipped', 'Menu scraping skipped: ' + err.message);
                }

                // Step 3: Generate brand identity
                updateStep('brand', 'active', 'Generating headlines, hero image & brand colors...');
                try {
                    var res = await fetch('/api/pipeline/generate-brand', {
                        method: 'POST',
                        headers: headers(),
                        body: JSON.stringify({ business_id: businessId })
                    });
                    var data = await res.json();

                    if (!res.ok) {
                        throw new Error(data.message || 'Failed to generate brand.');
                    }

                    var brandInfo = data.brand || {};
                    var details = [];
                    if (brandInfo.authority_headline_en) details.push('Authority headline');
                    if (brandInfo.emotional_sentence_en) details.push('Emotional statement');
                    if (brandInfo.hero_img) details.push('Hero image');
                    if (brandInfo.brand_colors) details.push('Color palette');

                    updateStep('brand', 'done', details.length ? details.join(' \u2022 ') : 'Brand generated.');
                } catch (err) {
                    updateStep('brand', 'error', err.message);
                    showError('Brand generation failed: ' + err.message);
                    return;
                }

                showSuccess();
            }

            var lastPlaceId = null;

            function selectPlace(placeId) {
                if (!placeId) return;
                lastPlaceId = placeId;

                document.getElementById('searchPanel').classList.add('d-none');
                document.getElementById('processingPanel').classList.remove('d-none');
                resetProcessingPanel();

                runPipeline(placeId);
            }

            document.getElementById('retryBtn').addEventListener('click', function() {
                if (!lastPlaceId) {
                    document.getElementById('processingPanel').classList.add('d-none');
                    document.getElementById('searchPanel').classList.remove('d-none');
                    return;
                }
                resetProcessingPanel();
                runPipeline(lastPlaceId);
            });

            function handleSearch() {
                var query = input.value.trim();

                if (query.length < 2) {
                    resultsEl.classList.add('d-none');
                    resultsEl.innerHTML = '';
                    loadingEl.classList.add('d-none');
                    footerEl.classList.add('d-none');
                    footerEl.classList.remove('d-flex');
                    return;
                }

                if (currentController) {
                    currentController.abort();
                }
                currentController = new AbortController();

                resultsEl.classList.add('d-none');
                footerEl.classList.add('d-none');
                footerEl.classList.remove('d-flex');
                loadingEl.classList.remove('d-none');

                fetch('/api/places/autocomplete?query=' + encodeURIComponent(query), {
                        signal: currentController.signal,
                        headers: {
                            'Accept': 'application/json'
                        }
                    })
                    .then(function(r) {
                        return r.json();
                    })
                    .then(function(data) {
                        renderResults(data);
                    })
                    .catch(function(err) {
                        if (err.name !== 'AbortError') {
                            loadingEl.classList.add('d-none');
                        }
                    });
            }

            input.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(handleSearch, 100);
            });
        });
    </script>
</body>

</html>
