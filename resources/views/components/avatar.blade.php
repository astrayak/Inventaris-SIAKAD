@props(['user' => null])

@php
    $user = $user ?? auth()->user();
    $name = $user->name ?? 'Pengguna';
    $initial = mb_strtoupper(mb_substr($name, 0, 1));
@endphp

<span {{ $attributes->merge(['class' => 'avatar']) }}>
    @if($user?->foto_profil)
        <img src="{{ asset('storage/' . $user->foto_profil) }}" alt="Foto profil {{ $name }}">
    @else
        <span aria-hidden="true">{{ $initial }}</span>
        <span class="sr-only">Foto profil {{ $name }}</span>
    @endif
</span>
