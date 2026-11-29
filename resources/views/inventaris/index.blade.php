@extends('layouts.app')

@section('title', 'Inventaris Alat')

@section('content')
    @php
        $canManage = auth()->user()->isAdmin() || auth()->user()->isPetugas();
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Inventaris</span>
                <h1 class="page-title">Inventaris alat</h1>
                <p class="page-sub">
                    Daftar seluruh alat sekolah beserta stok, kondisi, dan lokasi penyimpanan.
                </p>
            </div>

            <div class="page-actions">
                <button type="button" class="btn btn-secondary" id="openQRScan">
                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                    Scan QR
                </button>
                @if($canManage)
                    <a href="{{ route('kategori.index') }}" class="btn btn-secondary">
                        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                        Kategori
                    </a>
                    <a href="{{ route('inventaris.create') }}" class="btn btn-primary">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        Tambah alat
                    </a>
                @endif
            </div>
        </div>

        <div class="metric-grid">
            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Jenis alat</span>
                    <span class="metric-icon"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalAlat) }}</p>
                <p class="metric-meta">Barang terdaftar</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Total unit</span>
                    <span class="metric-icon"><i class="fa-solid fa-cubes" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalStok) }}</p>
                <p class="metric-meta">Seluruh unit alat</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Stok tersedia</span>
                    <span class="metric-icon"><i class="fa-solid fa-box-open" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($stokTersedia) }}</p>
                <p class="metric-meta">Siap dipinjam</p>
            </div>

            <div class="metric {{ $alatRusak > 0 ? 'is-attention' : '' }}">
                <div class="metric-top">
                    <span class="metric-label">Perlu perhatian</span>
                    <span class="metric-icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($alatRusak) }}</p>
                <p class="metric-meta">{{ number_format($alatBaik) }} alat kondisi baik</p>
            </div>
        </div>

        <section class="card">
            <form action="{{ route('inventaris.index') }}" method="GET" class="toolbar">
                <div class="search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <label class="sr-only" for="search">Cari alat</label>
                    <input type="search" id="search" name="search" class="input"
                        value="{{ request('search') }}" placeholder="Cari nama, kode, atau merek">
                </div>

                <div class="filter-row">
                    <label class="sr-only" for="kondisi">Kondisi</label>
                    <select id="kondisi" name="kondisi" class="select" style="width: auto;">
                        <option value="">Semua kondisi</option>
                        <option value="baik" @selected(request('kondisi') === 'baik')>Baik</option>
                        <option value="rusak_ringan" @selected(request('kondisi') === 'rusak_ringan')>Rusak ringan</option>
                        <option value="rusak_berat" @selected(request('kondisi') === 'rusak_berat')>Rusak berat</option>
                    </select>

                    <label class="sr-only" for="kategori">Kategori</label>
                    <select id="kategori" name="kategori" class="select" style="width: auto;">
                        <option value="">Semua kategori</option>
                        @foreach($kategori as $item)
                            <option value="{{ $item->id }}" @selected((string) request('kategori') === (string) $item->id)>
                                {{ $item->nama_kategori }}
                            </option>
                        @endforeach
                    </select>

                    <label class="sr-only" for="stok">Ketersediaan</label>
                    <select id="stok" name="stok" class="select" style="width: auto;">
                        <option value="">Semua stok</option>
                        <option value="tersedia" @selected(request('stok') === 'tersedia')>Tersedia</option>
                        <option value="habis" @selected(request('stok') === 'habis')>Stok habis</option>
                    </select>

                    <button type="submit" class="btn btn-secondary">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        Terapkan
                    </button>

                    @if(request()->hasAny(['search', 'kondisi', 'kategori', 'stok']))
                        <a href="{{ route('inventaris.index') }}" class="btn btn-ghost">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Stok</th>
                            <th>Kondisi</th>
                            <th class="cell-actions">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($inventaris as $item)
                            <tr>
                                <td>
                                    <div class="item-cell">
                                        <span class="item-thumb">
                                            @if($item->foto_alat)
                                                <img src="{{ asset($item->foto_alat) }}" alt="" loading="lazy">
                                            @else
                                                <i class="fa-solid fa-box" aria-hidden="true"></i>
                                            @endif
                                        </span>

                                        <span style="min-width: 0;">
                                            <a href="{{ route('inventaris.show', $item->id) }}" class="row-title">
                                                {{ $item->nama_alat }}
                                            </a>
                                            <span class="row-sub">
                                                {{ $item->kode_alat }}
                                                @if($item->merk)
                                                    &middot; {{ $item->merk }}
                                                @endif
                                            </span>
                                        </span>
                                    </div>
                                </td>

                                <td>{{ $item->nama_kategori ?? 'Tanpa kategori' }}</td>
                                <td>{{ $item->lokasi ?: 'Belum diisi' }}</td>

                                <td class="nowrap">
                                    <span class="cell-strong numeric">{{ number_format($item->stok_tersedia) }}</span>
                                    <span class="muted numeric">/ {{ number_format($item->stok_total) }}</span>
                                    @if($item->stok_tersedia <= 0)
                                        <span class="badge badge-danger" style="margin-left: 6px;">Habis</span>
                                    @endif
                                </td>

                                <td>
                                    @include('partials.status-badge', ['status' => $item->kondisi])
                                </td>

                                <td class="cell-actions">
                                    <div class="row" style="justify-content: flex-end; gap: 4px;">
                                        <a href="{{ route('inventaris.show', $item->id) }}" class="icon-btn"
                                            style="width: 32px; height: 32px;" aria-label="Lihat {{ $item->nama_alat }}">
                                            <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                        </a>

                                        @if($canManage)
                                            <a href="{{ route('inventaris.edit', $item->id) }}" class="icon-btn"
                                                style="width: 32px; height: 32px;" aria-label="Edit {{ $item->nama_alat }}">
                                                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                            </a>

                                            <form action="{{ route('inventaris.destroy', $item->id) }}" method="POST"
                                                class="form-delete" data-title="Hapus {{ $item->nama_alat }}?"
                                                data-confirm="Alat akan dihapus dari inventaris. Data yang sudah memiliki riwayat peminjaman tidak dapat dihapus."
                                                data-action="Ya, hapus alat">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="icon-btn"
                                                    style="width: 32px; height: 32px; color: var(--red);"
                                                    aria-label="Hapus {{ $item->nama_alat }}">
                                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="table-empty">
                                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                        <strong>Belum ada alat yang cocok</strong>
                                        <span>Ubah kata kunci pencarian atau tambahkan alat baru.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $inventaris->links('partials.pagination') }}
        </section>
    </div>

    <div class="modal" id="qrScanModal" role="dialog" aria-modal="true" aria-labelledby="qrScanTitle" aria-hidden="true">
        <div class="modal-panel" style="max-width: 520px;">
            <div class="modal-head">
                <div>
                    <h2 class="modal-title" id="qrScanTitle">Scan QR barang</h2>
                    <p class="modal-sub" id="qrScanStatus">Arahkan kamera ke kode QR barang.</p>
                </div>
                <button type="button" class="modal-close" id="qrScanClose" aria-label="Tutup dialog">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <div class="modal-body">
                <video id="qrScanVideo" autoplay playsinline style="width: 100%; border-radius: var(--radius); background: #000; aspect-ratio: 4 / 3; object-fit: cover;"></video>
                <p class="small muted" style="margin-top: 10px;">Jika kode berisi URL inventaris atau kode alat, Anda akan diarahkan otomatis.</p>
            </div>
        </div>
    </div>
@endsection
