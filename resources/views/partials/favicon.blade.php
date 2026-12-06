@php
    $identitas = $sekolah ?? null;
@endphp

<link rel="icon"
    href="{{ $identitas?->logoUrl() ?? asset('image/logoi.svg') }}"
    type="{{ $identitas?->logoMimeType() ?? 'image/svg+xml' }}">
