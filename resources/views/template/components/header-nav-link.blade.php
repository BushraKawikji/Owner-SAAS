@props(['href' => '#', 'mobile' => false])

@if($mobile)
    <li class="mobile-menu__nav-item">
        <a class="mobile-menu__nav-link" href="{{ $href }}">{{ $slot }}</a>
    </li>
@else
    <a class="site-header__nav-link" href="{{ $href }}">{{ $slot }}</a>
@endif
