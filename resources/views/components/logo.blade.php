@props(['size' => 38])

@php
    $logoSekolah = $sekolah ?? null;
@endphp

<img
    src="{{ $logoSekolah?->logoUrl() ?? asset('image/logoi.svg') }}"
    width="{{ $size }}"
    height="{{ $size }}"
    alt=""
    aria-hidden="true"
    {{ $attributes->merge(['class' => 'brand-mark']) }}
>
