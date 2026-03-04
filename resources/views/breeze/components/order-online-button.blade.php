{{--
  ORDER ONLINE — reusable CTA button
  ──────────────────────────────────
  Props:
    size  — "sm" | "md" (default) | "lg"
    href  — target URL  (default "#")
    class — extra utility classes merged onto the <a>

  Usage:
    <x-order-online-button />
    <x-order-online-button size="lg" href="/order" class="w-100" />
--}}

@props([
    'size'  => 'md',
    'href'  => '#',
])

@php
    $sizeClasses = match ($size) {
        'sm'    => 'btn-sm',
        'lg'    => 'btn-lg px-4 py-3 fs-5',
        default => '',
    };
@endphp

<a href="{{ $href }}"
   {{ $attributes->merge([
       'class' => "btn btn-primary fw-semibold d-inline-flex align-items-center gap-2 {$sizeClasses}",
   ]) }}>
    {{ $slot->isEmpty() ? __('Order online') : $slot }}
    <i class="bi bi-chevron-right" aria-hidden="true"></i>
</a>
