@props(['size' => 38])

<img
    src="{{ asset('image/logoi.svg') }}"
    width="{{ $size }}"
    height="{{ $size }}"
    alt=""
    aria-hidden="true"
    {{ $attributes->merge(['class' => 'brand-mark']) }}
>
