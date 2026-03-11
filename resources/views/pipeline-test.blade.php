<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pipeline Test</title>
    <link rel="preload" href="/fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #f4f5f7; color: #1a1a1a; min-height: 100vh; }

        .pipeline { max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        .pipeline h1 { font-size: 1.5rem; font-weight: 700; margin-bottom: 0.25rem; }
        .pipeline .subtitle { color: #6b7280; font-size: 0.88rem; margin-bottom: 2rem; }

        .step { background: #fff; border-radius: 12px; padding: 1.5rem; margin-bottom: 1rem; border: 1px solid #e5e7eb; position: relative; }
        .step.locked { opacity: 0.45; pointer-events: none; }
        .step.done { border-color: #22c55e; }
        .step-header { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem; }
        .step-num { width: 32px; height: 32px; border-radius: 50%; background: #e5e7eb; color: #6b7280; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem; flex-shrink: 0; }
        .step.done .step-num { background: #22c55e; color: #fff; }
        .step.active .step-num { background: #3b82f6; color: #fff; }
        .step-title { font-weight: 600; font-size: 1rem; }
        .step-desc { color: #6b7280; font-size: 0.82rem; }

        .form-row { display: flex; gap: 0.5rem; margin-bottom: 0.75rem; }
        .form-row input { flex: 1; padding: 0.6rem 0.85rem; border: 1px solid #d1d5db; border-radius: 8px; font-size: 0.88rem; outline: none; transition: border-color 0.15s; }
        .form-row input:focus { border-color: #3b82f6; }

        .btn { padding: 0.6rem 1.25rem; border: none; border-radius: 8px; font-size: 0.88rem; font-weight: 600; cursor: pointer; transition: all 0.15s; display: inline-flex; align-items: center; gap: 0.4rem; }
        .btn-primary { background: #3b82f6; color: #fff; }
        .btn-primary:hover { background: #2563eb; }
        .btn-green { background: #22c55e; color: #fff; }
        .btn-green:hover { background: #16a34a; }
        .btn-orange { background: #f59e0b; color: #fff; }
        .btn-orange:hover { background: #d97706; }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }

        .msg { padding: 0.6rem 0.85rem; border-radius: 8px; font-size: 0.82rem; margin-top: 0.75rem; }
        .msg-ok { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
        .msg-err { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .msg-info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }

        .search-results { max-height: 320px; overflow-y: auto; }
        .search-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem; border-radius: 8px; cursor: pointer; transition: background 0.1s; }
        .search-item:hover { background: #f9fafb; }
        .search-item.selected { background: #eff6ff; border: 1px solid #bfdbfe; }
        .search-thumb { width: 48px; height: 48px; border-radius: 8px; object-fit: cover; background: #f3f4f6; flex-shrink: 0; }
        .search-thumb-placeholder { width: 48px; height: 48px; border-radius: 8px; background: #f3f4f6; display: flex; align-items: center; justify-content: center; color: #9ca3af; flex-shrink: 0; }
        .search-name { font-weight: 600; font-size: 0.88rem; }
        .search-addr { color: #6b7280; font-size: 0.78rem; }
        .search-rating { color: #f59e0b; font-size: 0.78rem; }

        .biz-card { background: #f9fafb; border-radius: 8px; padding: 1rem; margin-top: 0.75rem; }
        .biz-card h4 { font-size: 0.95rem; font-weight: 600; margin-bottom: 0.25rem; }
        .biz-card p { font-size: 0.82rem; color: #6b7280; margin: 0; }

        .menu-preview { margin-top: 1rem; }
        .menu-cat { font-weight: 600; font-size: 0.9rem; margin: 1rem 0 0.5rem; padding-bottom: 0.25rem; border-bottom: 1px solid #e5e7eb; }
        .menu-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0; }
        .menu-item-img { width: 56px; height: 56px; border-radius: 8px; object-fit: cover; background: #f3f4f6; flex-shrink: 0; }
        .menu-item-name { font-weight: 500; font-size: 0.85rem; }
        .menu-item-price { color: #22c55e; font-weight: 600; font-size: 0.82rem; }
        .menu-item-desc { color: #6b7280; font-size: 0.75rem; }

        .spinner { display: inline-block; width: 16px; height: 16px; border: 2px solid rgba(255,255,255,0.3); border-top-color: #fff; border-radius: 50%; animation: spin 0.6s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .user-bar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; padding: 0.75rem 1rem; background: #fff; border-radius: 10px; border: 1px solid #e5e7eb; }
        .user-bar .user-info { font-size: 0.85rem; color: #374151; }
        .user-bar .user-info strong { color: #1a1a1a; }
        .btn-logout { background: none; border: 1px solid #d1d5db; color: #6b7280; padding: 0.4rem 0.85rem; border-radius: 6px; font-size: 0.8rem; cursor: pointer; }
        .btn-logout:hover { background: #f9fafb; }
    </style>
</head>
<body>
<div class="pipeline">
    <h1>Pipeline Test</h1>
    <p class="subtitle">Sign in, search a restaurant, find its HungerStation link, scrape the menu.</p>

    {{-- User bar (shown when logged in) --}}
    <div class="user-bar" id="userBar" style="display:none;">
        <span class="user-info">Signed in as <strong id="userName"></strong></span>
        <button class="btn-logout" onclick="doLogout()">Sign out</button>
    </div>

    {{-- Step 1: Sign In --}}
    <div class="step active" id="step1">
        <div class="step-header">
            <div class="step-num">1</div>
            <div>
                <div class="step-title">Sign In</div>
                <div class="step-desc">Authenticate to access the pipeline</div>
            </div>
        </div>
        <div class="form-row">
            <input type="email" id="loginEmail" placeholder="Email" value="test@owner.com">
        </div>
        <div class="form-row">
            <input type="password" id="loginPassword" placeholder="Password" value="password">
        </div>
        <button class="btn btn-primary" id="loginBtn" onclick="doLogin()">
            <x-icon name="box-arrow-in-right" /> Sign In
        </button>
        <div id="loginMsg"></div>
    </div>

    {{-- Step 2: Search Restaurant --}}
    <div class="step locked" id="step2">
        <div class="step-header">
            <div class="step-num">2</div>
            <div>
                <div class="step-title">Search Restaurant</div>
                <div class="step-desc">Find your restaurant via Google Places and store it</div>
            </div>
        </div>
        <div class="form-row">
            <input type="text" id="searchInput" placeholder="Type restaurant name (min 2 chars)..." autocomplete="off">
        </div>
        <div class="search-results" id="searchResults"></div>
        <div id="selectedBiz" style="display:none;"></div>
        <button class="btn btn-green" id="storeBizBtn" style="display:none;" onclick="storeBusiness()">
            <x-icon name="check-circle" /> Store this business
        </button>
        <div id="searchMsg"></div>
    </div>

    {{-- Step 3: Find HungerStation Link --}}
    <div class="step locked" id="step3">
        <div class="step-header">
            <div class="step-num">3</div>
            <div>
                <div class="step-title">Find HungerStation Link</div>
                <div class="step-desc">AI searches for the restaurant's HungerStation menu page</div>
            </div>
        </div>
        <div class="biz-card" id="step3Biz"></div>
        <button class="btn btn-orange" id="hsSearchBtn" onclick="findHsLink()" style="margin-top:0.75rem;">
            <x-icon name="search" /> Find HungerStation Link
        </button>
        <div id="hsMsg"></div>
    </div>

    {{-- Step 4: Scrape Menu --}}
    <div class="step locked" id="step4">
        <div class="step-header">
            <div class="step-num">4</div>
            <div>
                <div class="step-title">Scrape Menu & Store</div>
                <div class="step-desc">Extract the full menu, download images, and persist everything</div>
            </div>
        </div>
        <div class="biz-card" id="step4Biz"></div>
        <button class="btn btn-primary" id="scrapeBtn" onclick="scrapeMenu()" style="margin-top:0.75rem;">
            <x-icon name="cloud-download" /> Scrape & Store Menu
        </button>
        <div id="scrapeMsg"></div>
        <div class="menu-preview" id="menuPreview" style="display:none;"></div>
    </div>
</div>

<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var state = { user: null, businessId: null, businessName: null, hsLink: null, placeId: null };
    var searchTimer = null;
    var searchController = null;

    function headers(extra) {
        var h = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf };
        if (extra) { for (var k in extra) h[k] = extra[k]; }
        return h;
    }

    function msg(elId, text, type) {
        var el = document.getElementById(elId);
        el.innerHTML = '<div class="msg msg-' + type + '">' + text + '</div>';
    }

    function clearMsg(elId) { document.getElementById(elId).innerHTML = ''; }

    function setLoading(btn, loading) {
        if (loading) {
            btn.disabled = true;
            btn._origHtml = btn.innerHTML;
            btn.innerHTML = '<span class="spinner"></span> Working...';
        } else {
            btn.disabled = false;
            btn.innerHTML = btn._origHtml || btn.innerHTML;
        }
    }

    function activateStep(num) {
        for (var i = 1; i <= 4; i++) {
            var el = document.getElementById('step' + i);
            el.classList.remove('active', 'locked', 'done');
            if (i < num) el.classList.add('done');
            else if (i === num) el.classList.add('active');
            else el.classList.add('locked');
        }
    }

    // Step 1: Login
    window.doLogin = function () {
        var btn = document.getElementById('loginBtn');
        var email = document.getElementById('loginEmail').value.trim();
        var password = document.getElementById('loginPassword').value;
        clearMsg('loginMsg');

        if (!email || !password) { msg('loginMsg', 'Email and password are required.', 'err'); return; }

        setLoading(btn, true);
        fetch('/login', { method: 'POST', headers: headers(), body: JSON.stringify({ email: email, password: password }), credentials: 'same-origin' })
            .then(function (r) {
                if (r.ok || r.status === 302 || r.redirected) {
                    return fetch('/pipeline-test', { credentials: 'same-origin' })
                        .then(function (pageRes) { return pageRes.text(); })
                        .then(function (html) {
                            var match = html.match(/meta name="csrf-token" content="([^"]+)"/);
                            if (match) csrf = match[1];
                            state.user = email;
                            document.getElementById('userName').textContent = email;
                            document.getElementById('userBar').style.display = 'flex';
                            msg('loginMsg', 'Signed in successfully.', 'ok');
                            activateStep(2);
                            document.getElementById('searchInput').focus();
                        });
                } else {
                    return r.json().then(function (d) { throw new Error(d.message || 'Invalid credentials.'); });
                }
            })
            .catch(function (e) { msg('loginMsg', e.message, 'err'); })
            .finally(function () { setLoading(btn, false); });
    };

    window.doLogout = function () {
        fetch('/logout', { method: 'POST', headers: headers(), credentials: 'same-origin' })
            .then(function () { location.reload(); });
    };

    // Step 2: Search
    document.getElementById('searchInput').addEventListener('input', function () {
        clearTimeout(searchTimer);
        var q = this.value.trim();
        if (q.length < 2) { document.getElementById('searchResults').innerHTML = ''; return; }
        searchTimer = setTimeout(function () { doSearch(q); }, 100);
    });

    function doSearch(query) {
        if (searchController) searchController.abort();
        searchController = new AbortController();

        document.getElementById('searchResults').innerHTML = '<div style="text-align:center;padding:1rem;color:#6b7280;font-size:0.82rem;">Searching...</div>';

        fetch('/api/places/autocomplete?query=' + encodeURIComponent(query), { signal: searchController.signal, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) { renderSearchResults(data); })
            .catch(function (e) { if (e.name !== 'AbortError') document.getElementById('searchResults').innerHTML = ''; });
    }

    function renderSearchResults(places) {
        var el = document.getElementById('searchResults');
        if (!places || !places.length) { el.innerHTML = '<div style="text-align:center;padding:1rem;color:#6b7280;font-size:0.82rem;">No results found.</div>'; return; }

        var html = '';
        places.forEach(function (p) {
            var thumb = p.photo
                ? '<img class="search-thumb" src="' + p.photo + '" alt="">'
                : '<div class="search-thumb-placeholder"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M2.97 1.35A1 1 0 0 1 3.73 1h8.54a1 1 0 0 1 .76.35l2.609 3.044A1.5 1.5 0 0 1 16 5.37v.255a2.375 2.375 0 0 1-4.25 1.458A2.37 2.37 0 0 1 9.875 8 2.37 2.37 0 0 1 8 7.083 2.37 2.37 0 0 1 6.125 8a2.37 2.37 0 0 1-1.875-.917A2.375 2.375 0 0 1 0 5.625V5.37a1.5 1.5 0 0 1 .361-.976zm1.78 4.275a1.375 1.375 0 0 0 2.75 0 .5.5 0 0 1 1 0 1.375 1.375 0 0 0 2.75 0 .5.5 0 0 1 1 0 1.375 1.375 0 1 0 2.75 0V5.37a.5.5 0 0 0-.12-.325L12.27 2H3.73L1.12 5.045A.5.5 0 0 0 1 5.37v.255a1.375 1.375 0 0 0 2.75 0 .5.5 0 0 1 1 0M1.5 8.5A.5.5 0 0 1 2 9v6h1v-5a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v5h6V9a.5.5 0 0 1 1 0v6h.5a.5.5 0 0 1 0 1H.5a.5.5 0 0 1 0-1H1V9a.5.5 0 0 1 .5-.5M4 15h3v-5H4zm5-5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1zm3 0h-2v3h2z"/></svg></div>';
            var rating = p.rating ? '<span class="search-rating"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/></svg> ' + p.rating + '</span>' : '';
            html += '<div class="search-item" data-place-id="' + (p.place_id || '') + '" data-name="' + (p.name || '').replace(/"/g, '&quot;') + '">'
                + thumb
                + '<div style="min-width:0;flex:1;">'
                + '<div class="search-name">' + (p.name || '') + '</div>'
                + '<div class="search-addr">' + (p.address || '') + '</div>'
                + rating
                + '</div></div>';
        });
        el.innerHTML = html;

        el.querySelectorAll('.search-item').forEach(function (item) {
            item.addEventListener('click', function () {
                el.querySelectorAll('.search-item').forEach(function (i) { i.classList.remove('selected'); });
                item.classList.add('selected');
                state.placeId = item.dataset.placeId;
                state.businessName = item.dataset.name;
                document.getElementById('selectedBiz').style.display = 'block';
                document.getElementById('selectedBiz').innerHTML = '<div class="biz-card"><h4>' + item.dataset.name + '</h4><p>Place ID: ' + item.dataset.placeId + '</p></div>';
                document.getElementById('storeBizBtn').style.display = 'inline-flex';
            });
        });
    }

    // Step 2: Store business
    window.storeBusiness = function () {
        if (!state.placeId) return;
        var btn = document.getElementById('storeBizBtn');
        clearMsg('searchMsg');
        setLoading(btn, true);

        fetch('/api/places/store', { method: 'POST', headers: headers(), body: JSON.stringify({ place_id: state.placeId }), credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
            .then(function (res) {
                if (res.ok && res.data.success) {
                    var biz = res.data.business;
                    state.businessId = biz.id;
                    state.businessName = biz.name_en || biz.name_ar || state.businessName;
                    msg('searchMsg', 'Business stored (ID: ' + biz.id + ').', 'ok');

                    var bizInfo = '<div class="biz-card"><h4>' + (biz.name_en || '') + ' / ' + (biz.name_ar || '') + '</h4>'
                        + '<p>' + (biz.address_en || '') + '</p>'
                        + '<p>HS Link: ' + (biz.hs_link || 'Not found yet') + '</p></div>';
                    document.getElementById('step3Biz').innerHTML = bizInfo;
                    document.getElementById('step4Biz').innerHTML = bizInfo;

                    activateStep(3);
                } else {
                    msg('searchMsg', res.data.error || res.data.message || 'Failed to store business.', 'err');
                }
            })
            .catch(function (e) { msg('searchMsg', e.message, 'err'); })
            .finally(function () { setLoading(btn, false); });
    };

    // Step 3: Find HS link
    window.findHsLink = function () {
        if (!state.businessId) return;
        var btn = document.getElementById('hsSearchBtn');
        clearMsg('hsMsg');
        setLoading(btn, true);
        msg('hsMsg', 'Searching HungerStation via AI... this may take 15-30 seconds.', 'info');

        fetch('/api/pipeline/hs-search', { method: 'POST', headers: headers(), body: JSON.stringify({ business_id: state.businessId }), credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
            .then(function (res) {
                if (res.ok && res.data.hs_link) {
                    state.hsLink = res.data.hs_link;
                    msg('hsMsg', 'Found: <a href="' + res.data.hs_link + '" target="_blank" style="color:inherit;text-decoration:underline;">' + res.data.hs_link + '</a>', 'ok');

                    var bizInfo = '<div class="biz-card"><h4>' + state.businessName + '</h4><p>HS Link: <a href="' + state.hsLink + '" target="_blank" style="color:#3b82f6;">' + state.hsLink + '</a></p></div>';
                    document.getElementById('step4Biz').innerHTML = bizInfo;

                    activateStep(4);
                } else {
                    msg('hsMsg', res.data.message || 'No HungerStation link found.', 'err');
                }
            })
            .catch(function (e) { msg('hsMsg', e.message, 'err'); })
            .finally(function () { setLoading(btn, false); });
    };

    // Step 4: Scrape menu
    window.scrapeMenu = function () {
        if (!state.businessId || !state.hsLink) return;
        var btn = document.getElementById('scrapeBtn');
        clearMsg('scrapeMsg');
        setLoading(btn, true);
        msg('scrapeMsg', 'Scraping menu and downloading images... this may take 1-3 minutes.', 'info');

        fetch('/api/pipeline/scrape-menu', { method: 'POST', headers: headers(), body: JSON.stringify({ business_id: state.businessId, url: state.hsLink, source_type: 'hungerstation' }), credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
            .then(function (res) {
                if (res.data.success) {
                    msg('scrapeMsg', res.data.message, 'ok');
                    renderMenuPreview(res.data.data);
                } else {
                    msg('scrapeMsg', res.data.message || 'Scraping failed.', 'err');
                }
            })
            .catch(function (e) { msg('scrapeMsg', e.message, 'err'); })
            .finally(function () { setLoading(btn, false); });
    };

    function renderMenuPreview(contentSource) {
        if (!contentSource || !contentSource.menu_categories) return;
        var el = document.getElementById('menuPreview');
        el.style.display = 'block';

        var html = '<h3 style="font-size:1rem;font-weight:700;margin-bottom:0.5rem;">Stored Menu Preview</h3>';
        contentSource.menu_categories.forEach(function (cat) {
            html += '<div class="menu-cat">' + (cat.name_en || '') + ' <span style="color:#6b7280;font-weight:400;">/ ' + (cat.name_ar || '') + '</span></div>';
            (cat.items || []).forEach(function (item) {
                var imgSrc = item.image ? '/storage/' + item.image : '';
                var imgHtml = imgSrc
                    ? '<img class="menu-item-img" src="' + imgSrc + '" alt="">'
                    : '<div class="menu-item-img" style="display:flex;align-items:center;justify-content:center;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" style="color:#d1d5db;"><path d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/><path d="M2.002 1a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2zm12 1a1 1 0 0 1 1 1v6.5l-3.777-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1.002 12V3a1 1 0 0 1 1-1z"/></svg></div>';
                html += '<div class="menu-item">'
                    + imgHtml
                    + '<div style="min-width:0;flex:1;">'
                    + '<div class="menu-item-name">' + (item.name_en || '') + '</div>'
                    + '<div class="menu-item-desc">' + (item.description_en || '').substring(0, 80) + '</div>'
                    + '<div class="menu-item-price">' + (item.price ? item.price + ' SAR' : '') + '</div>'
                    + '</div></div>';
            });
        });
        el.innerHTML = html;
    }

    // Auto-detect if already logged in
    @auth
        state.user = @json(auth()->user()->email);
        document.getElementById('userName').textContent = state.user;
        document.getElementById('userBar').style.display = 'flex';
        activateStep(2);
    @endauth
})();
</script>
</body>
</html>
