<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.dashboard') }} — {{ config('app.name', 'Restaurant') }}</title>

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
        img,svg{display:block;max-width:100%}a{color:inherit;text-decoration:none}button{font-family:inherit}
    </style>

    @include('template.partials.font-preload')
    @include('template.partials.vite-assets', ['cssEntry' => 'resources/css/template-auth.css'])

    <style>
        .dash-nav{background:#fff;border-bottom:1px solid #e5e7eb;box-shadow:0 1px 3px rgba(0,0,0,.04);padding:.75rem 0}
        .dash-nav__inner{max-width:1200px;margin:0 auto;padding:0 1rem;display:flex;align-items:center;justify-content:space-between}
        .dash-nav__brand{display:flex;align-items:center;gap:.5rem;font-weight:700;font-size:1rem}
        .dash-nav__brand img{height:36px;width:auto;border-radius:6px}
        .dash-nav__actions{display:flex;align-items:center;gap:.75rem}
        .dash-btn{display:inline-flex;align-items:center;gap:.25rem;font-weight:600;font-size:.85rem;padding:.4rem .8rem;border-radius:8px;border:1.5px solid var(--color-dark);background:transparent;color:var(--color-dark);cursor:pointer;text-decoration:none}
        .dash-btn:hover{background:var(--color-dark);color:#fff}
        .dash-btn--dark{background:var(--color-dark);color:#fff;border-color:var(--color-dark)}
        .dash-btn--dark:hover{opacity:.85}
        .dash-btn--pill{border-radius:28px;padding:.5rem 1.25rem}
        .dash-btn--sm{font-size:.82rem;padding:.35rem .65rem}
        .dash-btn--block{width:100%;justify-content:center}
        .dash-user{color:var(--color-muted);font-size:.85rem}
        .dash-container{max-width:1200px;margin:0 auto;padding:1.5rem 1rem}
        .dash-card{background:#fff;border-radius:16px;box-shadow:0 1px 4px rgba(0,0,0,.05);padding:1.5rem}
        .dash-hero{border-radius:16px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.05);margin-bottom:1rem;position:relative;height:260px}
        .dash-hero img{width:100%;height:100%;object-fit:cover;display:block}
        .dash-hero__overlay{position:absolute;bottom:0;left:0;right:0;padding:1.25rem;background:linear-gradient(transparent,rgba(0,0,0,.7))}
        .dash-hero__overlay p,.dash-hero__overlay h2{color:#fff;margin:0}
        .dash-stats{display:grid;grid-template-columns:repeat(2,1fr);gap:.75rem;margin-bottom:1rem}
        @media(min-width:992px){.dash-stats{grid-template-columns:repeat(4,1fr)}}
        .dash-stat{padding:1rem 1.25rem}
        .dash-stat__header{display:flex;align-items:center;gap:.5rem;margin-bottom:.5rem}
        .dash-stat__label{color:var(--color-muted);font-size:.78rem}
        .dash-stat__value{font-weight:700;font-size:1.5rem;margin:0}
        .dash-stat__sub{color:var(--color-muted);font-size:.78rem;margin:0}
        .dash-grid{display:grid;gap:.75rem;margin-bottom:1rem}
        @media(min-width:992px){.dash-grid--2{grid-template-columns:7fr 5fr}}
        .dash-section-title{font-weight:700;font-size:1.1rem;margin:0 0 .75rem;display:flex;align-items:center;gap:.5rem}
        .dash-section-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:.75rem}
        .dash-label{display:block;color:var(--color-muted);font-weight:600;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem}
        .dash-badge{display:inline-flex;align-items:center;padding:.15rem .5rem;font-size:.7rem;border-radius:4px;background:#f5f5f5;color:var(--color-dark);border:1px solid #e0e0e0}
        .dash-color-dot{width:24px;height:24px;border-radius:50%;border:1px solid #e0e0e0;flex-shrink:0}
        .dash-color-sq{width:32px;height:32px;border-radius:6px;border:1px solid #e0e0e0;flex-shrink:0}
        .dash-info-row{display:flex;align-items:center;gap:.5rem;font-size:.85rem}
        .dash-info-row svg{color:var(--color-muted);flex-shrink:0}
        .dash-info-row a{color:var(--color-primary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:250px}
        .dash-menu-cats{display:flex;flex-direction:column;gap:1.25rem}
        .dash-menu-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:.5rem}
        @media(min-width:768px){.dash-menu-grid{grid-template-columns:repeat(4,1fr)}}
        .dash-menu-item{border:1px solid #e5e7eb;border-radius:8px;overflow:hidden}
        .dash-menu-item img{width:100%;height:120px;object-fit:cover;display:block}
        .dash-menu-item__placeholder{height:120px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:var(--color-muted)}
        .dash-menu-item__info{padding:.5rem}
        .dash-menu-item__name{font-weight:600;font-size:.8rem;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .dash-reviews-grid{display:grid;gap:.75rem}
        @media(min-width:768px){.dash-reviews-grid{grid-template-columns:repeat(3,1fr)}}
        .dash-review{border:1px solid #e5e7eb;border-radius:8px;padding:.75rem;display:flex;flex-direction:column;gap:.5rem}
        .dash-review__stars{letter-spacing:2px;color:#f5a623}
        .dash-review__text{margin:0;color:#6b7280;font-size:.82rem;line-height:1.6;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
        .dash-review__author{display:flex;align-items:center;gap:.5rem;margin-top:auto;padding-top:.5rem}
        .dash-review__author img{width:28px;height:28px;border-radius:50%}
        .dash-review__name{font-weight:600;font-size:.82rem}
        .dash-empty{max-width:600px;margin:3rem auto;text-align:center}
        .dash-empty__icon{display:inline-flex;align-items:center;justify-content:center;width:64px;height:64px;border-radius:50%;background:#e8f4fd;margin-bottom:.75rem}
        .dash-flex{display:flex}.dash-flex--col{flex-direction:column}.dash-gap-1{gap:.25rem}.dash-gap-2{gap:.5rem}.dash-gap-3{gap:.75rem}
        @media(max-width:575px){.dash-user{display:none}}
    </style>
</head>

@php
    $locale = app()->getLocale();
    $biz = $business ?? null;
    $bizName = $biz ? ($locale === 'ar' ? ($biz->name_ar ?? $biz->name_en) : ($biz->name_en ?? $biz->name_ar)) : null;
    $bizCity = $biz ? ($locale === 'ar' ? ($biz->city_ar ?? $biz->city_en) : ($biz->city_en ?? $biz->city_ar)) : null;
    $bizAddress = $biz ? ($locale === 'ar' ? ($biz->address_ar ?? $biz->address_en) : ($biz->address_en ?? $biz->address_ar)) : null;
    $logoSrc = ($biz && $biz->logo) ? (Str::startsWith($biz->logo, 'http') ? $biz->logo : asset('storage/' . $biz->logo)) : null;
    $heroSrc = ($biz && $biz->hero_img) ? (Str::startsWith($biz->hero_img, 'http') ? $biz->hero_img : asset('storage/' . $biz->hero_img)) : null;
    $headline = $biz ? ($locale === 'ar' ? ($biz->authority_headline_ar ?? $biz->authority_headline_en) : ($biz->authority_headline_en ?? $biz->authority_headline_ar)) : null;
    $emotional = $biz ? ($locale === 'ar' ? ($biz->emotional_sentence_ar ?? $biz->emotional_sentence_en) : ($biz->emotional_sentence_en ?? $biz->emotional_sentence_ar)) : null;
    $brandColors = $biz?->brandColor;
@endphp

<body>
    <nav class="dash-nav">
        <div class="dash-nav__inner">
            <a class="dash-nav__brand" href="{{ url('/') }}">
                @if($logoSrc)
                    <img src="{{ $logoSrc }}" alt="{{ $bizName }}" width="36" height="36">
                @endif
                <span>{{ $bizName ?? config('app.name', 'Restaurant') }}</span>
            </a>
            <div class="dash-nav__actions">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="dash-btn dash-btn--sm">
                    <x-icon name="eye" /> {{ __('messages.view_site') ?? 'View Site' }}
                </a>
                <span class="dash-user">{{ Auth::user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dash-btn dash-btn--sm">
                        <x-icon name="box-arrow-right" /> {{ __('messages.log_out') }}
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <div class="dash-container">
        @if(!$biz)
            <div class="dash-card dash-empty">
                <div class="dash-empty__icon">
                    <x-icon name="shop" style="font-size: 1.7rem; color: #0d6efd;" />
                </div>
                <h2 style="font-weight:700;font-size:1.3rem;margin:0 0 .5rem;">No business set up yet</h2>
                <p style="color:var(--color-muted);font-size:.9rem;margin:0 0 1.25rem;">Find your restaurant on Google and we'll set everything up automatically.</p>
                <a href="{{ route('find-business', ['locale' => $locale]) }}" class="dash-btn dash-btn--dark dash-btn--pill">
                    <x-icon name="search" /> Find Your Business
                </a>
            </div>
        @else
            @if($heroSrc)
                <div class="dash-hero">
                    <img src="{{ $heroSrc }}" alt="{{ $bizName ?? 'Hero' }}" width="1200" height="260" loading="lazy">
                    <div class="dash-hero__overlay">
                        @if($headline)<p style="font-weight:600;font-size:.95rem;opacity:.9;">{{ $headline }}</p>@endif
                        @if($emotional)<h2 style="font-weight:700;font-size:1.3rem;">{{ $emotional }}</h2>@endif
                    </div>
                </div>
            @endif

            <div class="dash-stats">
                <div class="dash-card dash-stat">
                    <div class="dash-stat__header">
                        <x-icon name="star-fill" style="color:#f5a623;" />
                        <span class="dash-stat__label">Rating</span>
                    </div>
                    <h3 class="dash-stat__value">{{ $biz->average_rating ? number_format($biz->average_rating, 1) : '—' }}</h3>
                    <p class="dash-stat__sub">{{ $biz->ratings_count ?? 0 }} reviews</p>
                </div>
                <div class="dash-card dash-stat">
                    <div class="dash-stat__header">
                        <x-icon name="grid-fill" style="color:var(--color-primary);" />
                        <span class="dash-stat__label">Menu Categories</span>
                    </div>
                    <h3 class="dash-stat__value">{{ $menuStats['categories'] ?? 0 }}</h3>
                    <p class="dash-stat__sub">{{ $menuStats['source'] ?? 'none' }}</p>
                </div>
                <div class="dash-card dash-stat">
                    <div class="dash-stat__header">
                        <x-icon name="cup-hot-fill" style="color:#e67e22;" />
                        <span class="dash-stat__label">Menu Items</span>
                    </div>
                    <h3 class="dash-stat__value">{{ $menuStats['items'] ?? 0 }}</h3>
                    <p class="dash-stat__sub">{{ $menuStats['with_images'] ?? 0 }} with images</p>
                </div>
                <div class="dash-card dash-stat">
                    <div class="dash-stat__header">
                        <x-icon name="chat-quote-fill" style="color:#16a34a;" />
                        <span class="dash-stat__label">Reviews</span>
                    </div>
                    <h3 class="dash-stat__value">{{ $biz->reviews->count() }}</h3>
                    <p class="dash-stat__sub">stored</p>
                </div>
            </div>

            <div class="dash-grid dash-grid--2">
                <div class="dash-card">
                    <div class="dash-section-head">
                        <h4 class="dash-section-title"><x-icon name="palette" />Brand Identity</h4>
                        @if($brandColors)
                            <div class="dash-flex dash-gap-1">
                                @foreach(['primary_color','secondary_color','accent_color'] as $cf)
                                    @if($brandColors->$cf)
                                        <span class="dash-color-dot" style="background:{{ $brandColors->$cf }};" title="{{ $cf }}: {{ $brandColors->$cf }}"></span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="dash-flex dash-flex--col dash-gap-3">
                        <div>
                            <span class="dash-label">Authority Headline</span>
                            <div class="dash-flex dash-flex--col dash-gap-1">
                                @if($biz->authority_headline_en)<div class="dash-flex dash-gap-2" style="align-items:center;"><span class="dash-badge">EN</span><span style="font-size:.9rem;">{{ $biz->authority_headline_en }}</span></div>@endif
                                @if($biz->authority_headline_ar)<div class="dash-flex dash-gap-2" style="align-items:center;"><span class="dash-badge">AR</span><span style="font-size:.9rem;" dir="rtl">{{ $biz->authority_headline_ar }}</span></div>@endif
                                @if(!$biz->authority_headline_en && !$biz->authority_headline_ar)<span style="color:var(--color-muted);font-size:.85rem;">Not generated yet</span>@endif
                            </div>
                        </div>
                        <div>
                            <span class="dash-label">Emotional Statement</span>
                            <div class="dash-flex dash-flex--col dash-gap-1">
                                @if($biz->emotional_sentence_en)<div class="dash-flex dash-gap-2" style="align-items:flex-start;"><span class="dash-badge" style="margin-top:2px;">EN</span><span style="font-size:.88rem;line-height:1.5;">{{ $biz->emotional_sentence_en }}</span></div>@endif
                                @if($biz->emotional_sentence_ar)<div class="dash-flex dash-gap-2" style="align-items:flex-start;"><span class="dash-badge" style="margin-top:2px;">AR</span><span style="font-size:.88rem;line-height:1.5;" dir="rtl">{{ $biz->emotional_sentence_ar }}</span></div>@endif
                                @if(!$biz->emotional_sentence_en && !$biz->emotional_sentence_ar)<span style="color:var(--color-muted);font-size:.85rem;">Not generated yet</span>@endif
                            </div>
                        </div>
                        @if($brandColors)
                            <div>
                                <span class="dash-label">Color Palette</span>
                                <div class="dash-flex dash-gap-3">
                                    @foreach(['primary_color' => 'Primary', 'secondary_color' => 'Secondary', 'accent_color' => 'Accent'] as $field => $label)
                                        @if($brandColors->$field)
                                            <div class="dash-flex dash-gap-2" style="align-items:center;">
                                                <span class="dash-color-sq" style="background:{{ $brandColors->$field }};"></span>
                                                <div>
                                                    <span style="display:block;font-size:.78rem;font-weight:600;">{{ $label }}</span>
                                                    <code style="font-size:.72rem;">{{ $brandColors->$field }}</code>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="dash-card">
                    <h4 class="dash-section-title"><x-icon name="building" />Business Info</h4>
                    <div class="dash-flex dash-gap-3" style="align-items:center;margin-bottom:.75rem;">
                        @if($logoSrc)
                            <img src="{{ $logoSrc }}" alt="{{ $bizName }}" width="56" height="56" loading="lazy" style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;">
                        @else
                            <div style="width:56px;height:56px;border-radius:8px;border:1px solid #e5e7eb;background:#f5f5f5;display:flex;align-items:center;justify-content:center;">
                                <x-icon name="shop" style="color:var(--color-muted);font-size:1.4rem;" />
                            </div>
                        @endif
                        <div>
                            <h5 style="font-weight:700;font-size:1rem;margin:0;">{{ $bizName }}</h5>
                            @if($bizCity)<span style="color:var(--color-muted);font-size:.82rem;">{{ $bizCity }}</span>@endif
                        </div>
                    </div>
                    <div class="dash-flex dash-flex--col dash-gap-2" style="font-size:.85rem;">
                        @if($bizAddress)<div class="dash-info-row" style="align-items:flex-start;"><x-icon name="geo-alt" style="margin-top:2px;" /><span>{{ $bizAddress }}</span></div>@endif
                        @if($biz->phone_number)<div class="dash-info-row"><x-icon name="telephone" /><span>{{ $biz->phone_number }}</span></div>@endif
                        @if($biz->website_url)<div class="dash-info-row"><x-icon name="globe" /><a href="{{ $biz->website_url }}" target="_blank">{{ $biz->website_url }}</a></div>@endif
                        @if($biz->hs_link)<div class="dash-info-row"><x-icon name="bag" /><a href="{{ $biz->hs_link }}" target="_blank">HungerStation</a></div>@endif
                    </div>
                    <hr style="border:none;border-top:1px solid #e5e7eb;margin:.75rem 0;">
                    <div class="dash-flex dash-flex--col dash-gap-2">
                        <a href="{{ route('home', ['locale' => $locale]) }}" class="dash-btn dash-btn--dark dash-btn--block" style="border-radius:8px;font-size:.88rem;">
                            <x-icon name="eye" /> View Landing Page
                        </a>
                        <a href="{{ route('menu', ['locale' => $locale]) }}" class="dash-btn dash-btn--block" style="border-radius:8px;font-size:.88rem;">
                            <x-icon name="list-ul" /> View Menu Page
                        </a>
                    </div>
                </div>
            </div>

            @if($contentSource && $contentSource->menuCategories->isNotEmpty())
                <div class="dash-card" style="margin-bottom:1rem;">
                    <div class="dash-section-head">
                        <h4 class="dash-section-title"><x-icon name="list-ul" />Menu Preview</h4>
                        <a href="{{ route('menu', ['locale' => $locale]) }}" class="dash-btn dash-btn--sm" style="border-radius:28px;font-size:.82rem;">
                            Full Menu <x-icon name="chevron-right" />
                        </a>
                    </div>
                    <div class="dash-menu-cats">
                        @foreach($contentSource->menuCategories->take(3) as $category)
                            @php $catName = $locale === 'ar' ? ($category->name_ar ?? $category->name_en) : ($category->name_en ?? $category->name_ar); @endphp
                            <div>
                                <h5 style="font-weight:700;font-size:.95rem;margin:0 0 .5rem;">{{ $catName }}</h5>
                                <div class="dash-menu-grid">
                                    @foreach($category->items->take(4) as $item)
                                        @php
                                            $itemName = $locale === 'ar' ? ($item->name_ar ?? $item->name_en) : ($item->name_en ?? $item->name_ar);
                                            $itemPrice = $item->price ? number_format($item->price, 2) . ' SAR' : '';
                                        @endphp
                                        <div class="dash-menu-item">
                                            @if($item->picture_url)
                                                <img src="{{ $item->picture_url }}" alt="{{ $itemName }}" width="200" height="120" loading="lazy">
                                            @else
                                                <div class="dash-menu-item__placeholder">
                                                    <x-icon name="image" style="font-size:1.5rem;" />
                                                </div>
                                            @endif
                                            <div class="dash-menu-item__info">
                                                <p class="dash-menu-item__name">{{ $itemName }}</p>
                                                @if($itemPrice)<span style="color:var(--color-muted);font-size:.75rem;">{{ $itemPrice }}</span>@endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @php
                $dashReviews = $biz->reviews->where('language', $locale)->sortByDesc('rating')->take(3)->values();
            @endphp
            @if($dashReviews->isNotEmpty())
                <div class="dash-card" style="margin-bottom:1rem;">
                    <h4 class="dash-section-title"><x-icon name="chat-quote" />Top Reviews</h4>
                    <div class="dash-reviews-grid">
                        @foreach($dashReviews as $review)
                            <div class="dash-review">
                                <div class="dash-review__stars">@for($s = 0; $s < ($review->rating ?? 5); $s++)&#9733;@endfor</div>
                                @if($review->review_text)<p class="dash-review__text">{{ $review->review_text }}</p>@endif
                                <div class="dash-review__author">
                                    @php
                                        $dashAvatarSrc = $review->reviewer_image_path
                                            ? (Str::startsWith($review->reviewer_image_path, 'http') ? $review->reviewer_image_path : asset('storage/' . $review->reviewer_image_path))
                                            : 'https://ui-avatars.com/api/?name=' . urlencode($review->author_name ?? 'C') . '&size=32&background=e9ecef&color=495057&bold=true';
                                    @endphp
                                    <img src="{{ $dashAvatarSrc }}" alt="{{ $review->author_name }}" width="28" height="28" loading="lazy">
                                    <span class="dash-review__name">{{ $review->author_name ?? 'Customer' }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    </div>
</body>

</html>
