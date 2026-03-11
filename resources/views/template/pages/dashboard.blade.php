<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('messages.dashboard') }} — {{ config('app.name', 'Restaurant') }}</title>

    @if(app()->getLocale() === 'ar')
        <link rel="preload" href="/fonts/tajawal/tajawal-400-arabic.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/tajawal/tajawal-800-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @else
        <link rel="preload" href="/fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    @endif

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
</head>

@php
    $locale = app()->getLocale();
    $biz = $business ?? null;
    $bizName = $biz ? ($locale === 'ar' ? ($biz->name_ar ?? $biz->name_en) : ($biz->name_en ?? $biz->name_ar)) : null;
    $bizCity = $biz ? ($locale === 'ar' ? ($biz->city_ar ?? $biz->city_en) : ($biz->city_en ?? $biz->city_ar)) : null;
    $bizAddress = $biz ? ($locale === 'ar' ? ($biz->address_ar ?? $biz->address_en) : ($biz->address_en ?? $biz->address_ar)) : null;

    $logoSrc = ($biz && $biz->logo)
        ? (Str::startsWith($biz->logo, 'http') ? $biz->logo : asset('storage/' . $biz->logo))
        : null;

    $heroSrc = ($biz && $biz->hero_img)
        ? (Str::startsWith($biz->hero_img, 'http') ? $biz->hero_img : asset('storage/' . $biz->hero_img))
        : null;

    $headline = $biz
        ? ($locale === 'ar' ? ($biz->authority_headline_ar ?? $biz->authority_headline_en) : ($biz->authority_headline_en ?? $biz->authority_headline_ar))
        : null;

    $emotional = $biz
        ? ($locale === 'ar' ? ($biz->emotional_sentence_ar ?? $biz->emotional_sentence_en) : ($biz->emotional_sentence_en ?? $biz->emotional_sentence_ar))
        : null;

    $brandColors = $biz?->brandColor;
@endphp

<body class="bg-light">
    {{-- Top nav --}}
<nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm">
    <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ url('/') }}">
                @if($logoSrc)
                    <img src="{{ $logoSrc }}" alt="{{ $bizName }}" width="36" height="36" style="height: 36px; width: auto; border-radius: 6px;">
                @endif
                <span>{{ $bizName ?? config('app.name', 'Restaurant') }}</span>
            </a>

        <div class="d-flex align-items-center gap-3">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="btn btn-outline-dark btn-sm fw-semibold" style="border-radius: 8px;">
                    <x-icon name="eye" class="me-1" /> {{ __('messages.view_site') ?? 'View Site' }}
                </a>
                <span class="text-muted d-none d-sm-inline" style="font-size: 0.85rem;">{{ Auth::user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm fw-semibold" style="border-radius: 8px;">
                        <x-icon name="box-arrow-right" class="me-1" /> {{ __('messages.log_out') }}
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        @if(!$biz)
            {{-- No business yet --}}
            <div class="bg-white rounded-4 shadow-sm p-5 text-center" style="max-width: 600px; margin: 3rem auto;">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 64px; height: 64px; background: #e8f4fd;">
                    <x-icon name="shop" style="font-size: 1.7rem; color: #0d6efd;" />
                </div>
                <h2 class="fw-bold mb-2" style="font-size: 1.3rem;">No business set up yet</h2>
                <p class="text-muted mb-4" style="font-size: 0.9rem;">Find your restaurant on Google and we'll set everything up automatically.</p>
                <a href="{{ route('find-business', ['locale' => $locale]) }}" class="btn btn-dark rounded-pill fw-semibold px-4 py-2">
                    <x-icon name="search" class="me-1" /> Find Your Business
                </a>
            </div>
        @else
            {{-- Hero preview --}}
            @if($heroSrc)
                <div class="rounded-4 overflow-hidden shadow-sm mb-4 position-relative" style="height: 260px;">
                    <img src="{{ $heroSrc }}" alt="{{ $bizName ?? 'Hero' }}" width="1200" height="260" loading="lazy" class="w-100 h-100 object-fit-cover d-block">
                    <div class="position-absolute bottom-0 start-0 end-0 p-4" style="background: linear-gradient(transparent, rgba(0,0,0,0.7));">
                        @if($headline)
                            <p class="text-white fw-semibold mb-1" style="font-size: 0.95rem; opacity: 0.9;">{{ $headline }}</p>
                        @endif
                        @if($emotional)
                            <h2 class="text-white fw-bold mb-0" style="font-size: 1.3rem;">{{ $emotional }}</h2>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Stats row --}}
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="bg-white rounded-4 shadow-sm p-3 p-lg-4 h-100">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <x-icon name="star-fill" class="text-warning" />
                            <span class="text-muted" style="font-size: 0.78rem;">Rating</span>
                        </div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.5rem;">{{ $biz->average_rating ? number_format($biz->average_rating, 1) : '—' }}</h3>
                        <p class="text-muted mb-0" style="font-size: 0.78rem;">{{ $biz->ratings_count ?? 0 }} reviews</p>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="bg-white rounded-4 shadow-sm p-3 p-lg-4 h-100">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <x-icon name="grid-fill" class="text-primary" />
                            <span class="text-muted" style="font-size: 0.78rem;">Menu Categories</span>
                        </div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.5rem;">{{ $menuStats['categories'] ?? 0 }}</h3>
                        <p class="text-muted mb-0" style="font-size: 0.78rem;">{{ $menuStats['source'] ?? 'none' }}</p>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="bg-white rounded-4 shadow-sm p-3 p-lg-4 h-100">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <x-icon name="cup-hot-fill" style="color: #e67e22;" />
                            <span class="text-muted" style="font-size: 0.78rem;">Menu Items</span>
                        </div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.5rem;">{{ $menuStats['items'] ?? 0 }}</h3>
                        <p class="text-muted mb-0" style="font-size: 0.78rem;">{{ $menuStats['with_images'] ?? 0 }} with images</p>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="bg-white rounded-4 shadow-sm p-3 p-lg-4 h-100">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <x-icon name="chat-quote-fill" class="text-success" />
                            <span class="text-muted" style="font-size: 0.78rem;">Reviews</span>
                        </div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.5rem;">{{ $biz->reviews->count() }}</h3>
                        <p class="text-muted mb-0" style="font-size: 0.78rem;">stored</p>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                {{-- Brand identity card --}}
                <div class="col-12 col-lg-7">
                    <div class="bg-white rounded-4 shadow-sm p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h4 class="fw-bold mb-0" style="font-size: 1.1rem;"><x-icon name="palette" class="me-2" />Brand Identity</h4>
                            @if($brandColors)
                                <div class="d-flex gap-1">
                                    @if($brandColors->primary_color)
                                        <span class="rounded-circle border" style="width: 24px; height: 24px; background: {{ $brandColors->primary_color }};" title="Primary: {{ $brandColors->primary_color }}"></span>
                                    @endif
                                    @if($brandColors->secondary_color)
                                        <span class="rounded-circle border" style="width: 24px; height: 24px; background: {{ $brandColors->secondary_color }};" title="Secondary: {{ $brandColors->secondary_color }}"></span>
                                    @endif
                                    @if($brandColors->accent_color)
                                        <span class="rounded-circle border" style="width: 24px; height: 24px; background: {{ $brandColors->accent_color }};" title="Accent: {{ $brandColors->accent_color }}"></span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="d-flex flex-column gap-3">
                            {{-- Authority headlines --}}
                            <div>
                                <span class="d-block text-muted fw-semibold mb-1" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Authority Headline</span>
                                <div class="d-flex flex-column gap-1">
                                    @if($biz->authority_headline_en)
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">EN</span>
                                            <span style="font-size: 0.9rem;">{{ $biz->authority_headline_en }}</span>
                                        </div>
                                    @endif
                                    @if($biz->authority_headline_ar)
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">AR</span>
                                            <span style="font-size: 0.9rem;" dir="rtl">{{ $biz->authority_headline_ar }}</span>
                                        </div>
                                    @endif
                                    @if(!$biz->authority_headline_en && !$biz->authority_headline_ar)
                                        <span class="text-muted" style="font-size: 0.85rem;">Not generated yet</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Emotional sentences --}}
                            <div>
                                <span class="d-block text-muted fw-semibold mb-1" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Emotional Statement</span>
                                <div class="d-flex flex-column gap-1">
                                    @if($biz->emotional_sentence_en)
                                        <div class="d-flex align-items-start gap-2">
                                            <span class="badge bg-light text-dark border mt-1" style="font-size: 0.7rem;">EN</span>
                                            <span style="font-size: 0.88rem; line-height: 1.5;">{{ $biz->emotional_sentence_en }}</span>
                                        </div>
                                    @endif
                                    @if($biz->emotional_sentence_ar)
                                        <div class="d-flex align-items-start gap-2">
                                            <span class="badge bg-light text-dark border mt-1" style="font-size: 0.7rem;">AR</span>
                                            <span style="font-size: 0.88rem; line-height: 1.5;" dir="rtl">{{ $biz->emotional_sentence_ar }}</span>
                                        </div>
                                    @endif
                                    @if(!$biz->emotional_sentence_en && !$biz->emotional_sentence_ar)
                                        <span class="text-muted" style="font-size: 0.85rem;">Not generated yet</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Color palette detail --}}
                            @if($brandColors)
                                <div>
                                    <span class="d-block text-muted fw-semibold mb-1" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Color Palette</span>
                                    <div class="d-flex gap-3">
                                        @foreach(['primary_color' => 'Primary', 'secondary_color' => 'Secondary', 'accent_color' => 'Accent'] as $field => $label)
                                            @if($brandColors->$field)
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="rounded-2 border" style="width: 32px; height: 32px; background: {{ $brandColors->$field }};"></span>
                                                    <div>
                                                        <span class="d-block" style="font-size: 0.78rem; font-weight: 600;">{{ $label }}</span>
                                                        <code style="font-size: 0.72rem;">{{ $brandColors->$field }}</code>
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Business info card --}}
                <div class="col-12 col-lg-5">
                    <div class="bg-white rounded-4 shadow-sm p-4 h-100">
                        <h4 class="fw-bold mb-3" style="font-size: 1.1rem;"><x-icon name="building" class="me-2" />Business Info</h4>

                        <div class="d-flex align-items-center gap-3 mb-3">
                            @if($logoSrc)
                                <img src="{{ $logoSrc }}" alt="{{ $bizName }}" width="56" height="56" loading="lazy" class="rounded-3 border" style="width: 56px; height: 56px; object-fit: cover;">
                            @else
                                <div class="rounded-3 border bg-light d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                    <x-icon name="shop" class="text-muted" style="font-size: 1.4rem;" />
                                </div>
                            @endif
                            <div>
                                <h5 class="fw-bold mb-0" style="font-size: 1rem;">{{ $bizName }}</h5>
                                @if($bizCity)
                                    <span class="text-muted" style="font-size: 0.82rem;">{{ $bizCity }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2" style="font-size: 0.85rem;">
                            @if($bizAddress)
                                <div class="d-flex align-items-start gap-2">
                                    <x-icon name="geo-alt" class="text-muted mt-1" />
                                    <span>{{ $bizAddress }}</span>
                                </div>
                            @endif
                            @if($biz->phone_number)
                                <div class="d-flex align-items-center gap-2">
                                    <x-icon name="telephone" class="text-muted" />
                                    <span>{{ $biz->phone_number }}</span>
                                </div>
                            @endif
                            @if($biz->website_url)
                                <div class="d-flex align-items-center gap-2">
                                    <x-icon name="globe" class="text-muted" />
                                    <a href="{{ $biz->website_url }}" target="_blank" class="text-decoration-none text-truncate" style="max-width: 250px;">{{ $biz->website_url }}</a>
                                </div>
                            @endif
                            @if($biz->hs_link)
                                <div class="d-flex align-items-center gap-2">
                                    <x-icon name="bag" class="text-muted" />
                                    <a href="{{ $biz->hs_link }}" target="_blank" class="text-decoration-none text-truncate" style="max-width: 250px;">HungerStation</a>
                                </div>
                            @endif
                        </div>

                        <hr class="my-3">

                        <div class="d-flex flex-column gap-2">
                            <a href="{{ route('home', ['locale' => $locale]) }}" class="btn btn-dark rounded-3 fw-semibold w-100" style="font-size: 0.88rem;">
                                <x-icon name="eye" class="me-1" /> View Landing Page
                            </a>
                            <a href="{{ route('menu', ['locale' => $locale]) }}" class="btn btn-outline-dark rounded-3 fw-semibold w-100" style="font-size: 0.88rem;">
                                <x-icon name="list-ul" class="me-1" /> View Menu Page
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Menu preview --}}
            @if($contentSource && $contentSource->menuCategories->isNotEmpty())
                <div class="bg-white rounded-4 shadow-sm p-4 mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h4 class="fw-bold mb-0" style="font-size: 1.1rem;"><x-icon name="list-ul" class="me-2" />Menu Preview</h4>
                        <a href="{{ route('menu', ['locale' => $locale]) }}" class="btn btn-outline-dark btn-sm rounded-pill fw-semibold" style="font-size: 0.82rem;">
                            Full Menu <x-icon name="chevron-right" class="small" />
                        </a>
                    </div>

                    <div class="d-flex flex-column gap-4">
                        @foreach($contentSource->menuCategories->take(3) as $category)
                            @php
                                $catName = $locale === 'ar'
                                    ? ($category->name_ar ?? $category->name_en)
                                    : ($category->name_en ?? $category->name_ar);
                            @endphp
                            <div>
                                <h5 class="fw-bold mb-2" style="font-size: 0.95rem;">{{ $catName }}</h5>
                                <div class="row g-2">
                                    @foreach($category->items->take(4) as $item)
                                        @php
                                            $itemName = $locale === 'ar' ? ($item->name_ar ?? $item->name_en) : ($item->name_en ?? $item->name_ar);
                                            $itemPrice = $item->price ? number_format($item->price, 2) . ' SAR' : '';
                                        @endphp
                                        <div class="col-6 col-md-3">
                                            <div class="border rounded-3 overflow-hidden h-100">
                                                @if($item->picture_url)
                                                    <img src="{{ $item->picture_url }}" alt="{{ $itemName }}" width="200" height="120" loading="lazy" class="w-100 object-fit-cover d-block" style="height: 120px;">
                                                @else
                                                    <div class="bg-light d-flex align-items-center justify-content-center" style="height: 120px;">
                                                        <x-icon name="image" class="text-muted" style="font-size: 1.5rem;" />
                                                    </div>
                                                @endif
                                                <div class="p-2">
                                                    <p class="fw-semibold mb-0 text-truncate" style="font-size: 0.8rem;">{{ $itemName }}</p>
                                                    @if($itemPrice)
                                                        <span class="text-muted" style="font-size: 0.75rem;">{{ $itemPrice }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Reviews preview --}}
            @php
                $dashReviews = $biz->reviews
                    ->where('language', $locale)
                    ->sortByDesc('rating')
                    ->take(3)
                    ->values();
            @endphp
            @if($dashReviews->isNotEmpty())
                <div class="bg-white rounded-4 shadow-sm p-4 mb-4">
                    <h4 class="fw-bold mb-3" style="font-size: 1.1rem;"><x-icon name="chat-quote" class="me-2" />Top Reviews</h4>
                    <div class="row g-3">
                        @foreach($dashReviews as $review)
                            <div class="col-12 col-md-4">
                                <div class="border rounded-3 p-3 h-100 d-flex flex-column gap-2">
                                    <div style="letter-spacing: 2px; color: #f5a623;">
                                        @for($s = 0; $s < ($review->rating ?? 5); $s++)&#9733;@endfor
                                    </div>
                                    @if($review->review_text)
                                        <p class="mb-0 text-secondary" style="font-size: 0.82rem; line-height: 1.6; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">{{ $review->review_text }}</p>
                                    @endif
                                    <div class="d-flex align-items-center gap-2 mt-auto pt-2">
                                        @php
                                            $dashAvatarSrc = $review->reviewer_image_path
                                                ? (Str::startsWith($review->reviewer_image_path, 'http') ? $review->reviewer_image_path : asset('storage/' . $review->reviewer_image_path))
                                                : 'https://ui-avatars.com/api/?name=' . urlencode($review->author_name ?? 'C') . '&size=32&background=e9ecef&color=495057&bold=true';
                                        @endphp
                                        <img src="{{ $dashAvatarSrc }}" alt="{{ $review->author_name }}" class="rounded-circle" width="28" height="28" loading="lazy">
                                        <span class="fw-semibold" style="font-size: 0.82rem;">{{ $review->author_name ?? 'Customer' }}</span>
                                    </div>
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
