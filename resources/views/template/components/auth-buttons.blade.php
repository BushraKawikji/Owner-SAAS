@props(['variant' => 'landing'])

@php
    $locale = app()->getLocale();
    $btnClass = match($variant) {
        'menu' => 'menu-header__signin-btn',
        'mobile' => 'btn btn-link text-dark fw-semibold text-decoration-none text-start ps-0',
        default => 'btn fw-semibold text-decoration-none btn-sign-in',
    };
@endphp

@auth
    @if($variant === 'mobile')
        <a href="{{ route('dashboard', ['locale' => $locale]) }}" class="{{ $btnClass }}">{{ __('messages.dashboard') }}</a>
        <form method="POST" action="{{ route('logout', ['locale' => $locale]) }}">
            @csrf
            <button type="submit" class="btn btn-link text-danger fw-semibold text-decoration-none text-start ps-0">{{ __('messages.log_out') }}</button>
        </form>
    @else
        <div class="dropdown">
            <button class="{{ $btnClass }} dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                {{ Auth::user()->name }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('dashboard', ['locale' => $locale]) }}">{{ __('messages.dashboard') }}</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout', ['locale' => $locale]) }}">
                        @csrf
                        <button type="submit" class="dropdown-item">{{ __('messages.log_out') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    @endif
@else
    <a href="{{ route('login', ['locale' => $locale]) }}" class="{{ $btnClass }}">{{ __('messages.sign_in') }}</a>
@endauth
