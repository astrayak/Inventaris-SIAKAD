@extends('layouts.app')

@section('title', 'Detail Alat')

@section('content')
    @php
        $dipinjam = max(0, (int) $alat->stok_total - (int) $alat->stok_tersedia);
        $canManage = auth()->user()->isAdmin() || auth()->user()->isPetugas();
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Inventaris</span>
                <h1 class="page-title">{{ $alat->nama_alat }}</h1>
                <p class="page-sub">
                    {{ $alat->kode_alat }}
                    @if($alat->merk)
                        &middot; {{ $alat->merk }}
                    @endif
                    @if($alat->nama_kategori)
                        &middot; {{ $alat->nama_kategori }}
                    @endif
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('inventaris.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Kembali
                </a>

                @if($canManage)
                    <a href="{{ route('inventaris.edit', $alat->id) }}" class="btn btn-primary">
                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                        Edit alat
                    </a>

                    <form action="{{ route('inventaris.destroy', $alat->id) }}" method="POST" class="form-delete"
                        data-title="Hapus {{ $alat->nama_alat }}?"
                        data-confirm="Alat akan dihapus dari inventaris. Data yang sudah memiliki riwayat peminjaman tidak dapat dihapus."
                        data-action="Ya, hapus alat">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="btn btn-danger-ghost">
                            <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                            Hapus
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="grid grid-main">
            <div class="stack">
                <section class="card">
                    <div class="card-body">
                        <div class="row" style="align-items: flex-start; gap: 18px; flex-wrap: wrap;">
                            @if($alat->foto_alat)
                                <img src="{{ asset($alat->foto_alat) }}" alt="Foto {{ $alat->nama_alat }}"
                                    style="width: 160px; height: 160px; object-fit: cover; border-radius: var(--radius); border: 1px solid var(--line);">
                            @else
                                <div class="item-thumb" style="width: 160px; height: 160px; border-radius: var(--radius);">
                                    <i class="fa-solid fa-box" aria-hidden="true" style="font-size: 34px;"></i>
                                </div>
                            @endif

                            <div style="flex: 1 1 240px; min-width: 0;">
                                <div class="row" style="flex-wrap: wrap; gap: 6px;">
                                    @include('partials.status-badge', ['status' => $alat->kondisi])

                                    @if($alat->stok_tersedia > 0)
                                        <span class="badge badge-success">Tersedia</span>
                                    @else
                                        <span class="badge badge-danger">Stok habis</span>
                                    @endif

                                    @if($alat->is_active)
                                        <span class="badge badge-neutral no-dot">Aktif</span>
                                    @else
                                        <span class="badge badge-neutral no-dot">Nonaktif</span>
                                    @endif
                                </div>

                                <p class="small muted" style="margin-top: 10px;">
                                    {{ $alat->spesifikasi ?: 'Spesifikasi belum diisi.' }}
                                </p>

                                <div class="row" style="margin-top: 14px; flex-wrap: wrap; gap: 18px;">
                                    <div>
                                        <span class="hint">Stok tersedia</span>
                                        <p class="numeric" style="font-size: 1.25rem; font-weight: 800;">
                                            {{ number_format($alat->stok_tersedia) }}
                                            <span class="muted" style="font-size: 0.8125rem; font-weight: 500;">
                                                dari {{ number_format($alat->stok_total) }}
                                            </span>
                                        </p>
                                    </div>

                                    <div>
                                        <span class="hint">Sedang dipinjam</span>
                                        <p class="numeric" style="font-size: 1.25rem; font-weight: 800;">
                                            {{ number_format($dipinjam) }}
                                        </p>
                                    </div>

                                    <div style="text-align: center;">
                                        <span class="hint" style="display: block; margin-bottom: 6px;">QR Barang</span>
                                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data={{ urlencode($alat->kode_alat) }}"
                                            alt="QR {{ $alat->kode_alat }}" width="120" height="120"
                                            style="border: 1px solid var(--line); border-radius: var(--radius-sm); background: #fff; padding: 6px;">
                                        <span class="small muted" style="display: block; margin-top: 4px;">{{ $alat->kode_alat }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Informasi alat</h2>
                    </div>

                    <div class="card-body">
                        <dl class="detail-list">
                            <div>
                                <dt>Kode alat</dt>
                                <dd>{{ $alat->kode_alat }}</dd>
                            </div>
                            <div>
                                <dt>Kategori</dt>
                                <dd>{{ $alat->nama_kategori ?? 'Tanpa kategori' }}</dd>
                            </div>
                            <div>
                                <dt>Merek</dt>
                                <dd>{{ $alat->merk ?: 'Belum diisi' }}</dd>
                            </div>
                            <div>
                                <dt>Lokasi</dt>
                                <dd>{{ $alat->lokasi ?: 'Belum diisi' }}</dd>
                            </div>
                            <div>
                                <dt>Stok total</dt>
                                <dd class="numeric">{{ number_format($alat->stok_total) }} unit</dd>
                            </div>
                            <div>
                                <dt>Keterangan</dt>
                                <dd>{{ $alat->keterangan ?: 'Tidak ada keterangan' }}</dd>
                            </div>
                            <div>
                                <dt>Terakhir diperbarui</dt>
                                <dd>{{ \Carbon\Carbon::parse($alat->updated_at)->locale('id')->translatedFormat('d M Y, H:i') }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                @if($canManage)
                    <section class="card">
                        <div class="card-head">
                            <div>
                                <h2 class="card-title">Peminjaman terakhir</h2>
                                <p class="card-sub">Lima transaksi terakhir untuk alat ini</p>
                            </div>
                        </div>

                        <div class="table-wrap">
                            <table class="data-table" style="min-width: 520px;">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Peminjam</th>
                                        <th>Jumlah</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($peminjamanTerakhir as $pinjam)
                                        <tr>
                                            <td>
                                                <span class="row-title">{{ $pinjam->kode_peminjaman }}</span>
                                                <span class="row-sub">
                                                    {{ \Carbon\Carbon::parse($pinjam->tanggal_pinjam)->locale('id')->translatedFormat('d M Y') }}
                                                </span>
                                            </td>
                                            <td>{{ $pinjam->nama_peminjam }}</td>
                                            <td class="numeric">{{ number_format($pinjam->jumlah) }}</td>
                                            <td>@include('partials.status-badge', ['status' => $pinjam->status])</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">
                                                <div class="table-empty">
                                                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                                    <strong>Belum pernah dipinjam</strong>
                                                    <span>Riwayat peminjaman alat ini akan tampil di sini.</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            </div>

            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Riwayat stok</h2>
                            <p class="card-sub">Penanganan kerusakan terakhir</p>
                        </div>

                        @if($canManage)
                            <a href="{{ route('pengelolaan-stok.index') }}" class="link small">Kelola</a>
                        @endif
                    </div>

                    <div class="card-body">
                        @forelse($riwayatStok as $stok)
                            <div class="timeline-item">
                                <span class="timeline-dot">
                                    <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                                </span>

                                <div class="timeline-body">
                                    <strong>{{ number_format($stok->jumlah) }} unit, {{ str_replace('_', ' ', $stok->kondisi_awal) }}</strong>
                                    <span>
                                        {{ \Carbon\Carbon::parse($stok->created_at)->locale('id')->translatedFormat('d M Y') }}
                                    </span>
                                </div>

                                <span class="timeline-time">
                                    @include('partials.status-badge', ['status' => $stok->status_penanganan])
                                </span>
                            </div>
                        @empty
                            <div class="empty" style="padding: 24px 8px;">
                                <span class="empty-icon"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span>
                                <strong class="empty-title">Belum ada catatan</strong>
                                <span class="empty-text">Penanganan kerusakan alat akan tercatat di sini.</span>
                            </div>
                        @endforelse
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Status stok</h2>
                    </div>

                    <div class="card-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt>Total unit</dt>
                                <dd class="numeric">{{ number_format($alat->stok_total) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Tersedia</dt>
                                <dd class="numeric">{{ number_format($alat->stok_tersedia) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Dipinjam</dt>
                                <dd class="numeric">{{ number_format($dipinjam) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Kondisi</dt>
                                <dd>{{ ucfirst(str_replace('_', ' ', $alat->kondisi)) }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
