@php
    $statusMap = [
        'menunggu' => ['warning', 'Menunggu'],
        'disetujui' => ['info', 'Disetujui'],
        'dipinjam' => ['info', 'Dipinjam'],
        'selesai' => ['success', 'Selesai'],
        'ditolak' => ['danger', 'Ditolak'],
        'dibatalkan' => ['neutral', 'Dibatalkan'],
        'baik' => ['success', 'Baik'],
        'rusak_ringan' => ['warning', 'Rusak ringan'],
        'rusak_berat' => ['danger', 'Rusak berat'],
        'tersedia' => ['success', 'Tersedia'],
        'habis' => ['danger', 'Stok habis'],
        'dikembalikan' => ['success', 'Dikembalikan'],
        'dalam_perbaikan' => ['info', 'Dalam perbaikan'],
        'dibuang' => ['neutral', 'Dibuang'],
        'aktif' => ['success', 'Aktif'],
        'nonaktif' => ['neutral', 'Nonaktif'],
    ];

    $status = $status ?? '';
    [$tone, $label] = $statusMap[$status] ?? ['neutral', $status ? ucfirst(str_replace('_', ' ', $status)) : 'Tidak diketahui'];
@endphp

<span class="badge badge-{{ $tone }}">{{ $label }}</span>
