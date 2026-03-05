@props(['href' => '#', 'mobile' => false])

@if($mobile)
    <li class="nav-item border-bottom border-light-subtle">
        <a class="nav-link fw-medium py-3" href="{{ $href }}">{{ $slot }}</a>
    </li>
@else
    <a class="nav-link fw-medium btn-menu-link" href="{{ $href }}">{{ $slot }}</a>
@endif
