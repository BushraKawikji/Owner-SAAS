@extends('template.layouts.menu')

@section('content')
    {{-- Restaurant info banner --}}
    @include('template.pages.menu.partials.info-banner')

    {{-- Menu category sections (dynamic or fallback) --}}
    @include('template.pages.menu.partials.menu-categories')

    {{-- Item detail modal --}}
    @include('template.pages.menu.partials.item-modal')
@endsection

{{-- All menu page JS --}}
@include('template.pages.menu.partials.scripts')
