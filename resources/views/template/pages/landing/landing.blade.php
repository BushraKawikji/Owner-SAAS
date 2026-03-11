@extends('template.layouts.app')

@php
    $heroPreloadUrl = null;
    $heroPreloadType = null;
    $heroPreloadSrcset = null;
    if (($business ?? null) && $business->hero_img && !Str::startsWith($business->hero_img, 'http')) {
        $basePath = preg_replace('/\.(jpe?g|png)$/i', '', $business->hero_img);
        $webpFull = $basePath . '.webp';
        $webpMobile = $basePath . '-mobile.webp';

        $hasFullWebP = file_exists(public_path('storage/' . $webpFull));
        $hasMobileWebP = file_exists(public_path('storage/' . $webpMobile));

        if ($hasFullWebP && $hasMobileWebP) {
            $heroPreloadSrcset = asset('storage/' . $webpMobile) . ' 828w, ' . asset('storage/' . $webpFull) . ' 1792w';
            $heroPreloadType = 'image/webp';
        } elseif ($hasFullWebP) {
            $heroPreloadUrl = asset('storage/' . $webpFull);
            $heroPreloadType = 'image/webp';
        } else {
            $heroPreloadUrl = asset('storage/' . $business->hero_img);
        }
    } elseif (($business ?? null) && $business->hero_img) {
        $heroPreloadUrl = $business->hero_img;
    } else {
        if (file_exists(public_path('images/hero.webp'))) {
            $heroPreloadUrl = asset('images/hero.webp');
            $heroPreloadType = 'image/webp';
        } elseif (file_exists(public_path('images/hero.jpg'))) {
            $heroPreloadUrl = asset('images/hero.jpg');
            $heroPreloadType = null;
        }
    }
@endphp

@section('hero_preload')
    @if($heroPreloadSrcset)
        <link rel="preload" as="image" imagesrcset="{{ $heroPreloadSrcset }}" imagesizes="100vw" type="{{ $heroPreloadType }}" fetchpriority="high">
    @elseif($heroPreloadUrl)
        <link rel="preload" as="image" href="{{ $heroPreloadUrl }}" @if($heroPreloadType) type="{{ $heroPreloadType }}" @endif fetchpriority="high">
    @endif
@endsection

@section('content')
    {{-- Hero section --}}
    @include('template.pages.landing.partials.hero')

    {{-- Galary - Popular items section --}}
    @include('template.pages.landing.partials.gallery')

    {{-- Featured items section --}}
    @include('template.pages.landing.partials.featured-items')

    {{-- Order CTA section --}}
    @include('template.pages.landing.partials.order-cta')

    {{-- Features section (only if business has supported attributes) --}}
    @include('template.pages.landing.partials.features')

    {{-- Reviews section --}}
    @include('template.pages.landing.partials.reviews')

    {{-- FAQ section --}}
    @include('template.pages.landing.partials.faq')

    {{-- Location section --}}
    @include('template.pages.landing.partials.location')
@endsection
