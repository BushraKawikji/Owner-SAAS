@extends('template.layouts.app')

@section('content')
    {{-- Hero section --}}
    @include('template.pages.landing.partials.hero')

    {{-- Galary - Popular items section --}}
    @include('template.pages.landing.partials.gallery')

    {{-- Featured items section --}}
    @include('template.pages.landing.partials.featured-items')

    {{-- Order CTA section --}}
    @include('template.pages.landing.partials.order-cta')

    {{-- Reviews section --}}
    @include('template.pages.landing.partials.reviews')

    {{-- FAQ section --}}
    @include('template.pages.landing.partials.faq')

    {{-- Location section --}}
    @include('template.pages.landing.partials.location')
@endsection
