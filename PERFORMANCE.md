# Performance Optimization Guide

This document lists **prioritized** improvements to achieve Lighthouse targets: **Performance ≥ 90**, **Best Practices ≥ 95**, **SEO ≥ 95**.

---

## Implemented (Current Branch)

### 1. Vite build configuration
- **File:** `vite.config.js`
- **Changes:** `target: 'es2020'`, `minify: 'esbuild'`, `cssMinify: true`, `sourcemap: false`, `manualChunks` to split Bootstrap and vendor JS so main bundle is smaller and cacheable.
- **Impact:** Smaller JS/CSS, better caching, less parse/compile time.

### 2. HTTPS enforcement
- **File:** `app/Providers/AppServiceProvider.php`
- **Change:** `URL::forceScheme('https')` in production so all generated URLs use HTTPS.
- **Impact:** Best Practices (secure requests), SEO.

### 3. Server compression and caching
- **File:** `public/.htaccess`
- **Changes:** Brotli when `mod_brotli` is available, Gzip fallback; long cache for static assets including `application/x-javascript` and `image/avif`.
- **Impact:** Smaller transfer size, faster repeat visits.

### 4. LCP and images
- **Layout:** Hero preload remains first in `<head>` (landing page).
- **Hero partial:** LCP image has `loading="eager"`, `fetchpriority="high"`, `width`/`height`, `decoding="async"`.
- **Header:** Offcanvas logo has explicit `width` and `height` to avoid layout shift.
- **Impact:** Better LCP and CLS.

---

## Prioritized Recommendations

### High impact (do first)

| Priority | Action | Impact |
|----------|--------|--------|
| **1** | **Preload key LCP image** | Ensure the landing hero image is preloaded via `@section('hero_preload')` with correct `imagesrcset`/`imagesizes` when using WebP. Already in place on landing; verify default `images/hero.jpg` is optimized (WebP, &lt; 100 KB). |
| **2** | **Optimize default hero image** | Convert `public/images/hero.jpg` to WebP (and optionally AVIF). Add a `hero.webp` and reference it in hero partial and preload so LCP is never blocked by a large JPEG. |
| **3** | **Reduce render-blocking CSS** | Critical CSS is already inlined in `app.blade.php`. The main stylesheet is still render-blocking. Option: load main CSS with `media="print"` and `onload="this.media='all'"` and add a `<noscript>` fallback (trade-off: possible FOUC). Prefer instead: keep one CSS file, ensure it’s minified and served with compression (done). |
| **4** | **Lazy-load below-the-fold images** | All non-hero images should have `loading="lazy"` and explicit `width`/`height`. Audit gallery, cards, menu items, avatars; most already have it—fix any missing. |
| **5** | **Ensure production build** | Run `npm run build` and point `APP_ENV=production` and `APP_DEBUG=false`. Use built assets (Vite manifest) so hashed filenames get long cache. |

### Medium impact

| Priority | Action | Impact |
|----------|--------|--------|
| **6** | **Responsive images** | For hero: use `<picture>` with WebP/AVIF and `srcset`/`sizes` (already done when WebP exists). For gallery/cards: add `srcset` for 1x/2x or width-based variants if you have them. |
| **7** | **Reduce Bootstrap CSS** | You already import only needed Bootstrap modules. Consider PurgeCSS or Laravel Mix/Vite plugin to remove unused utility classes from the final CSS (test carefully). |
| **8** | **Defer non-critical JS** | Vite outputs `type="module"` (defer by default). Ensure no legacy script is blocking. Inline scroll/header script is small and can stay. |
| **9** | **DOM size** | Simplify deeply nested sections where possible; collapse optional blocks; avoid redundant wrappers. Helps TTI and memory. |
| **10** | **Console errors** | Fix any JS errors reported in Lighthouse so they don’t hurt Best Practices or runtime. |

### Server / ops

| Priority | Action | Impact |
|----------|--------|--------|
| **11** | **Enable Brotli on server** | If using Apache, install `mod_brotli` and enable it (`.htaccess` already has the block). For Nginx, use `brotli on` and `brotli_static on`. |
| **12** | **Caching headers** | Static assets (including Vite-built JS/CSS) should have `Cache-Control: public, max-age=31536000, immutable`. Already set in `.htaccess` for matching extensions. |
| **13** | **CDN** | Put static assets (e.g. `build/`, `fonts/`, `images/`) behind a CDN with compression and caching for lower LCP/TTFB. |
| **14** | **HTTP/2 or HTTP/3** | Enable on the server to allow multiplexing and reduce head-of-line blocking. |

---

## Laravel and Blade

- **Asset loading:** Use `@vite(['resources/css/app.scss', 'resources/js/app.js'])` only once per layout. Already correct.
- **Production:** `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache` in production.
- **Asset versioning:** Vite manifest gives hashed filenames; no need for extra query params.
- **Avoid N+1:** Ensure landing/menu views eager-load any relations used in loops (e.g. `contentSources`, `menuCategories`, `items`) to keep render time low.

---

## Image checklist

- [ ] Hero: WebP (and AVIF if possible), preloaded, `width`/`height`, `loading="eager"`, `fetchpriority="high"`.
- [ ] All other images: `loading="lazy"`, `width`/`height`, prefer WebP.
- [ ] Use `<picture>` with `source` for WebP/AVIF where multiple formats exist.
- [ ] Default `images/hero.jpg`: convert to WebP, keep under ~100 KB for fast LCP.

---

## Nginx example (reference)

```nginx
# Compression
brotli on;
brotli_static on;
brotli_types text/plain text/css application/javascript application/json image/svg+xml font/woff2;
gzip on;
gzip_types text/plain text/css application/javascript application/json image/svg+xml font/woff2;

# Long cache for hashed static assets
location ~* \.(css|js|woff2|webp|avif|jpg|jpeg|png|svg)$ {
    add_header Cache-Control "public, max-age=31536000, immutable";
    try_files $uri $uri/ /index.php?$query_string;
}
```

---

## Quick wins summary

1. Run `npm run build` and deploy with `APP_ENV=production`.
2. Convert default hero to WebP and reference it in hero partial + preload.
3. Ensure all images have `width`/`height` and `loading="lazy"` (except LCP).
4. Enable Brotli on the server and confirm gzip/Brotli in response headers.
5. Fix any console errors reported by Lighthouse.

After these, re-run Lighthouse and iterate on the next highest-impact items from the tables above.
