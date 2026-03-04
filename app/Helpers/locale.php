<?php

if (! function_exists('locale_url')) {
    function locale_url(string $path = '/', ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $path = ltrim($path, '/');
        return url($locale . ($path ? '/' . $path : ''));
    }
}

if (! function_exists('switch_locale_url')) {
    function switch_locale_url(string $targetLocale): string
    {
        $segments = request()->segments();
        $currentLocale = app()->getLocale();

        if (isset($segments[0]) && in_array($segments[0], ['ar', 'en'])) {
            $segments[0] = $targetLocale;
        } else {
            array_unshift($segments, $targetLocale);
        }

        return url(implode('/', $segments));
    }
}
