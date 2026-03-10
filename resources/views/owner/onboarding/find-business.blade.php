<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.find_business_heading') }} — {{ config('app.name', 'Restaurant') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if (app()->getLocale() === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-light">
<section class="d-flex align-items-center justify-content-center" style="min-height: 100vh; padding: 2rem 1rem;">
    {{-- Search panel --}}
<div class="find-biz bg-white rounded-4 shadow-sm p-4 p-sm-5 w-100" style="max-width: 600px;" id="searchPanel">

    <h1 class="text-center fw-bold mb-1" style="font-family: var(--font-display); font-size: 1.85rem;">
        {{ __('messages.find_business_heading') }}</h1>
    <p class="text-center text-muted mb-4" style="font-size: 0.92rem;">{{ __('messages.find_business_subtitle') }}</p>

    <div class="find-biz__input-wrap mb-3">
        <div class="input-group">
            <span class="input-group-text text-muted">
                <i class="bi bi-search"></i>
            </span>
            <input id="bizSearch" type="text" class="form-control"
                placeholder="{{ __('messages.search_placeholder') }}" autocomplete="off">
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
    <div class="find-biz__dialog bg-white rounded-4 shadow-lg p-4 p-sm-5" style="max-width: 440px; width: 100%;">
        <div class="text-center">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                style="width: 64px; height: 64px; background: #fff3cd;">
                <i class="bi bi-building-exclamation" style="font-size: 1.7rem; color: #997404;"></i>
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
                <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }} ms-1"></i>
            </a>
        </div>
    </div>
</div>

{{-- Processing panel (hidden by default) --}}
<div class="find-biz bg-white rounded-4 shadow-sm p-4 p-sm-5 w-100 d-none" style="max-width: 600px;"
    id="processingPanel">
    <div class="text-center mb-4">
        <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;"></div>
        <h2 class="fw-bold mb-1" style="font-family: var(--font-display); font-size: 1.5rem;" id="processingTitle">
            Setting up your restaurant</h2>
        <p class="text-muted mb-0" style="font-size: 0.88rem;" id="processingSubtitle">This may take a few minutes.
            Please don't close this page.</p>
    </div>

    <div class="d-flex flex-column gap-3" id="processingSteps">
        <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background: #f8f9fa;" data-step="saving">
            <div class="step-icon"><i class="bi bi-check-circle-fill text-success"></i></div>
            <div class="flex-grow-1"><span class="fw-semibold" style="font-size: 0.9rem;">Saving business details</span>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background: #f8f9fa;" data-step="brand">
            <div class="step-icon">
                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
            </div>
            <div class="flex-grow-1"><span class="fw-semibold" style="font-size: 0.9rem;">Generating brand
                    identity</span></div>
        </div>
        <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background: #f8f9fa;" data-step="hs">
            <div class="step-icon"><i class="bi bi-circle text-muted"></i></div>
            <div class="flex-grow-1"><span class="fw-semibold" style="font-size: 0.9rem;">Searching delivery
                    platforms</span></div>
        </div>
        <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background: #f8f9fa;" data-step="menu">
            <div class="step-icon"><i class="bi bi-circle text-muted"></i></div>
            <div class="flex-grow-1"><span class="fw-semibold" style="font-size: 0.9rem;">Extracting menu data</span>
            </div>
        </div>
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
        var currentController = null;

        var defaultPhoto = 'data:image/svg+xml,' + encodeURIComponent(
            '<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" fill="%23ccc" viewBox="0 0 16 16">' +
            '<rect width="16" height="16" fill="%23f0f0f0"/>' +
            '<path d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z"/>' +
            '<path d="M2.002 1a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2h-12zm12 1a1 1 0 0 1 1 1v6.5l-3.777-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1.002 12V3a1 1 0 0 1 1-1h12z"/>' +
            '</svg>'
        );

        function escapeHtml(text) {
            var div = document.createElement('div');
            div.appendChild(document.createTextNode(text || ''));
            return div.innerHTML;
        }

        function renderStars(rating) {
            if (!rating) return '';
            var full = Math.floor(rating);
            var half = (rating - full) >= 0.3;
            var html = '';
            for (var i = 0; i < 5; i++) {
                if (i < full) {
                    html += '<i class="bi bi-star-fill text-warning"></i>';
                } else if (i === full && half) {
                    html += '<i class="bi bi-star-half text-warning"></i>';
                } else {
                    html += '<i class="bi bi-star text-warning"></i>';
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
                var name = escapeHtml(place.name);
                var address = escapeHtml(place.address);
                var photo = place.photo || defaultPhoto;
                var ratingNum = place.rating ? parseFloat(place.rating).toFixed(1) : '';
                var stars = place.rating ? renderStars(place.rating) : '';
                var ratingHtml = ratingNum ?
                    '<div class="d-flex align-items-center gap-1 mt-1" style="font-size:0.75rem;">' +
                    stars +
                    '<span class="text-muted ms-1" style="font-size:0.8rem;">' + ratingNum + '</span>' +
                    '</div>' :
                    '';

                html +=
                    '<div class="find-biz__result d-flex align-items-center gap-3 py-3" ' +
                    'role="button" data-place-id="' + escapeHtml(place.place_id) +
                    '" style="cursor:pointer;">' +
                    '<img src="' + photo + '" alt="' + name +
                    '" class="find-biz__thumb rounded" onerror="this.src=\'' + defaultPhoto + '\'">' +
                    '<div class="flex-grow-1" style="min-width:0;">' +
                    '<h6 class="mb-0 fw-bold" style="font-size:0.92rem;">' + name + '</h6>' +
                    '<p class="mb-0 text-muted" style="font-size:0.8rem;">' + address + '</p>' +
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
                    signal: currentController.signal
                })
                .then(function(r) {
                    return r.json();
                })
                .then(function(placeIds) {
                    if (!placeIds.length) {
                        renderResults([]);
                        return;
                    }

                    var detailPromises = placeIds.map(function(item) {
                        return fetch('/api/places/' + encodeURIComponent(item.place_id) +
                                '/details')
                            .then(function(r) {
                                return r.json();
                            })
                            .catch(function() {
                                return null;
                            });
                    });

                    return Promise.all(detailPromises).then(function(details) {
                        var places = details.filter(function(d) {
                            return d && d.name;
                        });
                        renderResults(places);
                    });
                })
                .catch(function(err) {
                    if (err.name !== 'AbortError') {
                        loadingEl.classList.add('d-none');
                        resultsEl.innerHTML =
                            '<p class="text-center text-danger py-3" style="font-size:0.88rem;">Something went wrong. Please try again.</p>';
                        resultsEl.classList.remove('d-none');
                    }
                });
        }

        var searchPanel = document.getElementById('searchPanel');
        var processingPanel = document.getElementById('processingPanel');

        var stepTimers = [{
                step: 'brand',
                delay: 0
            },
            {
                step: 'hs',
                delay: 15000
            },
            {
                step: 'menu',
                delay: 45000
            },
        ];
        var stepTimeoutIds = [];

        function setStepState(stepName, state) {
            var el = document.querySelector('[data-step="' + stepName + '"] .step-icon');
            if (!el) return;
            if (state === 'active') {
                el.innerHTML =
                    '<div class="spinner-border spinner-border-sm text-primary" role="status"></div>';
            } else if (state === 'done') {
                el.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>';
            } else if (state === 'error') {
                el.innerHTML = '<i class="bi bi-exclamation-circle-fill text-warning"></i>';
            }
        }

        function showProcessingPanel() {
            searchPanel.classList.add('d-none');
            processingPanel.classList.remove('d-none');

            var prevStep = null;
            stepTimers.forEach(function(t) {
                var capturedPrev = prevStep;
                var id = setTimeout(function() {
                    if (capturedPrev) setStepState(capturedPrev, 'done');
                    setStepState(t.step, 'active');
                }, t.delay);
                stepTimeoutIds.push(id);
                prevStep = t.step;
            });
        }

        function finishProcessingSteps() {
            stepTimeoutIds.forEach(clearTimeout);
            ['brand', 'hs', 'menu'].forEach(function(s) {
                setStepState(s, 'done');
            });
        }

        function selectPlace(placeId) {
            showProcessingPanel();

            fetch('/api/places/store', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        place_id: placeId
                    })
                })
                .then(function(r) {
                    if (r.status === 409) {
                        return r.json().then(function(data) {
                            throw new Error(data.error || 'Business already registered.');
                        });
                    }
                    if (!r.ok) {
                        throw new Error('Failed to save business.');
                    }
                    return r.json();
                })
                .then(function() {
                    finishProcessingSteps();
                    setTimeout(function() {
                        window.location.href = @json(route('home', ['locale' => app()->getLocale()]));
                    }, 800);
                })
                .catch(function(err) {
                    stepTimeoutIds.forEach(clearTimeout);
                    processingPanel.classList.add('d-none');

                    if (err.message && err.message.indexOf('already') !== -1) {
                        document.getElementById('bizExistsOverlay').classList.remove('d-none');
                    } else {
                        searchPanel.classList.remove('d-none');
                        alert(err.message);
                    }
                });
        }

        input.addEventListener('input', handleSearch);

        if (@json($hasExistingBusiness ?? false)) {
            searchPanel.classList.add('d-none');
            document.getElementById('bizExistsOverlay').classList.remove('d-none');
        }
    });
</script>
</body>

</html>
