@props(['variant' => 'landing'])

@php
    $locale = app()->getLocale();
@endphp

@auth
    @if($variant === 'mobile')
        <a href="{{ route('dashboard', ['locale' => $locale]) }}" class="mobile-menu__auth-link">{{ __('messages.dashboard') }}</a>
        <form method="POST" action="{{ route('logout', ['locale' => $locale]) }}">
            @csrf
            <button type="submit" class="mobile-menu__auth-link mobile-menu__auth-link--danger">{{ __('messages.log_out') }}</button>
        </form>
    @else
        <div class="header-dropdown">
            <button class="btn-sign-in header-dropdown__trigger" type="button" aria-expanded="false">
                {{ Auth::user()->name }}
                <svg class="header-dropdown__arrow" width="10" height="6" viewBox="0 0 10 6" fill="none"><path d="M1 1l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <ul class="header-dropdown__menu">
                <li><a class="header-dropdown__item" href="{{ route('dashboard', ['locale' => $locale]) }}">{{ __('messages.dashboard') }}</a></li>
                <li class="header-dropdown__divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout', ['locale' => $locale]) }}">
                        @csrf
                        <button type="submit" class="header-dropdown__item">{{ __('messages.log_out') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    @endif
@else
    @if($variant === 'mobile')
        <a href="{{ route('login', ['locale' => $locale]) }}" class="mobile-menu__auth-link">{{ __('messages.sign_in') }}</a>
    @else
        <a href="{{ route('login', ['locale' => $locale]) }}" class="btn-sign-in">{{ __('messages.sign_in') }}</a>
    @endif
@endauth
