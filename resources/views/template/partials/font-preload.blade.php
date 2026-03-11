{{-- Font preload: Tajawal for Arabic (ar), Inter for English (en). Self-hosted from /fonts/. First font is LCP-relevant. --}}
@if(app()->getLocale() === 'ar')
    <link rel="preload" href="/fonts/tajawal/tajawal-400-arabic.woff2" as="font" type="font/woff2" crossorigin fetchpriority="high">
    <link rel="preload" href="/fonts/tajawal/tajawal-800-arabic.woff2" as="font" type="font/woff2" crossorigin>
@else
    <link rel="preload" href="/fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin fetchpriority="high">
@endif
