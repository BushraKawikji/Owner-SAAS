<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.find_business_heading') }} — {{ config('app.name', 'Restaurant') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if(app()->getLocale() === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-light">
<section class="d-flex align-items-center justify-content-center" style="min-height: 100vh; padding: 2rem 1rem;">
    <div class="find-biz bg-white rounded-4 shadow-sm p-4 p-sm-5 w-100" style="max-width: 600px;">

        <h1 class="text-center fw-bold mb-1" style="font-family: var(--font-display); font-size: 1.85rem;">{{ __('messages.find_business_heading') }}</h1>
        <p class="text-center text-muted mb-4" style="font-size: 0.92rem;">{{ __('messages.find_business_subtitle') }}</p>

        <div class="find-biz__input-wrap mb-3">
            <div class="input-group">
                <span class="input-group-text text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input
                    id="bizSearch"
                    type="text"
                    class="form-control"
                    placeholder="{{ __('messages.search_placeholder') }}"
                    autocomplete="off"
                >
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
            <span class="text-muted" style="font-size: 0.8rem;">{{ __('messages.powered_by') }} <strong>Google Places</strong></span>
            <span class="text-muted" style="font-size: 0.8rem;" id="bizCount"></span>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var noResultsText = @json(__('messages.no_results'));
    var resultsFoundText = @json(__('messages.results_found'));
    var input = document.getElementById('bizSearch');
    var resultsEl = document.getElementById('bizResults');
    var loadingEl = document.getElementById('bizLoading');
    var footerEl = document.getElementById('bizFooter');
    var countEl = document.getElementById('bizCount');
    var debounceTimer;
    var currentController = null;

    function renderStars(rating) {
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

    function renderResults(data) {
        loadingEl.classList.add('d-none');

        if (!data.length) {
            resultsEl.innerHTML = '<p class="text-center text-muted py-3" style="font-size:0.88rem;">' + noResultsText + '</p>';
            resultsEl.classList.remove('d-none');
            footerEl.classList.add('d-none');
            footerEl.classList.remove('d-flex');
            return;
        }

        var html = '';
        data.forEach(function (place) {
            var photoHtml = place.photo
                ? '<img src="' + place.photo + '" alt="' + (place.name || '') + '" class="find-biz__thumb rounded">'
                : '<div class="find-biz__thumb rounded bg-light d-flex align-items-center justify-content-center"><i class="bi bi-shop text-muted" style="font-size:1.4rem;"></i></div>';
            var ratingHtml = place.rating
                ? '<div class="d-flex align-items-center gap-1 mt-1" style="font-size:0.75rem;">' + renderStars(place.rating) + '<span class="text-muted ms-1" style="font-size:0.8rem;">' + place.rating + '</span></div>'
                : '';

            html +=
                '<div class="find-biz__result d-flex align-items-center gap-3 py-3" data-place-id="' + (place.place_id || '') + '" style="cursor:pointer;">' +
                    photoHtml +
                    '<div class="flex-grow-1" style="min-width:0;">' +
                        '<h6 class="mb-0 fw-bold" style="font-size:0.92rem;">' + (place.name || '') + '</h6>' +
                        '<p class="mb-0 text-muted" style="font-size:0.8rem;">' + (place.address || '') + '</p>' +
                        ratingHtml +
                    '</div>' +
                '</div>';
        });

        resultsEl.innerHTML = html;
        resultsEl.classList.remove('d-none');
        footerEl.classList.remove('d-none');
        footerEl.classList.add('d-flex');
        countEl.textContent = data.length + ' ' + resultsFoundText;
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
            signal: currentController.signal,
            headers: { 'Accept': 'application/json' }
        })
        .then(function (r) { return r.json(); })
        .then(function (data) { renderResults(data); })
        .catch(function (err) {
            if (err.name !== 'AbortError') {
                loadingEl.classList.add('d-none');
            }
        });
    }

    input.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(handleSearch, 100);
    });
});
</script>
</body>

</html>
