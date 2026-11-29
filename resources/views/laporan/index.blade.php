@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    @php
        $maxChart = max(1, max(array_merge($chartPeminjaman ?: [0], $chartPengembalian ?: [0])));
        $statusLabels = [
            'menunggu' => 'Menunggu',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'dipinjam' => 'Dipinjam',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Administrasi</span>
                <h1 class="page-title">Laporan inventaris</h1>
                <p class="page-sub">
                    Ringkasan stok, peminjaman, pengembalian, dan penanganan alat
                    dalam rentang tanggal yang dipilih.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('laporan.exportExcel') }}" class="btn btn-primary">
                    <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                    Unduh Excel
                </a>
            </div>
        </div>

        <section class="card">
            <form action="{{ route('laporan.index') }}" method="GET" class="toolbar">
                <div class="field" style="min-width: 160px;">
                    <label for="tanggal_mulai">Dari tanggal</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="input"
                        value="{{ $tanggalMulai }}" style="min-height: 36px;">
                </div>

                <div class="field" style="min-width: 160px;">
                    <label for="tanggal_selesai">Sampai tanggal</label>
                    <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="input"
                        value="{{ $tanggalSelesai }}" style="min-height: 36px;">
                </div>

                <div class="filter-row" style="align-self: flex-end;">
                    <button type="submit" class="btn btn-secondary">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        Terapkan
                    </button>

                    @if($tanggalMulai || $tanggalSelesai)
                        <a href="{{ route('laporan.index') }}" class="btn btn-ghost">Reset</a>
                    @endif
                </div>

                <div class="toolbar-spacer"></div>

                <span class="small muted" style="align-self: flex-end;">
                    @if($tanggalMulai || $tanggalSelesai)
                        {{ $tanggalMulai ?: 'Awal' }} sampai {{ $tanggalSelesai ?: 'hari ini' }}
                    @else
                        7 hari terakhir
                    @endif
                </span>
            </form>
        </section>

        <div class="metric-grid">
            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Jenis alat aktif</span>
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
                <p class="metric-value">{{ number_format($totalUnit) }}</p>
                <p class="metric-meta">Seluruh stok</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Stok tersedia</span>
                    <span class="metric-icon"><i class="fa-solid fa-box-open" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($stokTersedia) }}</p>
                <p class="metric-meta">Siap dipinjam</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Sedang dipinjam</span>
                    <span class="metric-icon"><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($stokDipinjam) }}</p>
                <p class="metric-meta">Unit di luar sekolah</p>
            </div>
        </div>

        <div class="grid grid-main">
            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Tren peminjaman dan pengembalian</h2>
                            <p class="card-sub">Jumlah transaksi per hari pada rentang laporan</p>
                        </div>

                        <div class="row" style="gap: 12px;">
                            <span class="small muted">
                                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 2px; background: var(--brand);"></span>
                                Peminjaman
                            </span>
                            <span class="small muted">
                                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 2px; background: var(--green);"></span>
                                Pengembalian
                            </span>
                        </div>
                    </div>

                    <div class="card-body">
                        @if(count($chartDates) === 0)
                            <div class="empty" style="padding: 28px 8px;">
                                <span class="empty-icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span>
                                <strong class="empty-title">Belum ada data</strong>
                                <span class="empty-text">Pilih rentang tanggal yang memiliki transaksi.</span>
                            </div>
                        @else
                            <div style="overflow-x: auto;">
                                <div style="display: flex; align-items: flex-end; gap: 10px; min-width: {{ max(520, count($chartDates) * 42) }}px; height: 190px; padding-bottom: 26px; border-bottom: 1px solid var(--line);">
                                    @foreach($chartDates as $index => $label)
                                        @php
                                            $pinjamValue = (int) ($chartPeminjaman[$index] ?? 0);
                                            $kembaliValue = (int) ($chartPengembalian[$index] ?? 0);
                                            $pinjamHeight = $pinjamValue > 0 ? max(3, round(($pinjamValue / $maxChart) * 100)) : 2;
                                            $kembaliHeight = $kembaliValue > 0 ? max(3, round(($kembaliValue / $maxChart) * 100)) : 2;
                                        @endphp

                                        <div style="flex: 1 1 0; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; position: relative;">
                                            <div style="display: flex; align-items: flex-end; gap: 3px; height: 100%; width: 100%; justify-content: center;">
                                                <span title="{{ $pinjamValue }} peminjaman pada {{ $label }}"
                                                    style="width: 9px; height: {{ $pinjamHeight }}%; border-radius: 2px 2px 0 0; background: var(--brand); opacity: {{ $pinjamValue > 0 ? 1 : 0.25 }};"></span>

                                                <span title="{{ $kembaliValue }} pengembalian pada {{ $label }}"
                                                    style="width: 9px; height: {{ $kembaliHeight }}%; border-radius: 2px 2px 0 0; background: var(--green); opacity: {{ $kembaliValue > 0 ? 1 : 0.25 }};"></span>
                                            </div>

                                            <span style="position: absolute; bottom: -22px; font-size: 0.5625rem; color: var(--faint); white-space: nowrap; transform: rotate(-45deg); transform-origin: center;">
                                                {{ $label }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Peminjaman terbaru</h2>
                            <p class="card-sub">Sepuluh transaksi pada rentang laporan</p>
                        </div>

                        <a href="{{ route('peminjaman.index') }}" class="link small">Kelola</a>
                    </div>

                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Peminjam</th>
                                    <th>Tanggal pinjam</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($peminjamanTerbaru as $item)
                                    <tr>
                                        <td class="cell-strong">{{ $item->kode_peminjaman }}</td>
                                        <td>{{ $item->nama_peminjam }}</td>
                                        <td class="nowrap">
                                            {{ \Carbon\Carbon::parse($item->tanggal_pinjam)->locale('id')->translatedFormat('d M Y') }}
                                        </td>
                                        <td>@include('partials.status-badge', ['status' => $item->status])</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">
                                            <div class="table-empty">
                                                <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                                <strong>Belum ada peminjaman</strong>
                                                <span>Tidak ada transaksi pada rentang tanggal ini.</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Kondisi alat</h2>
                    </div>

                    <div class="card-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt>Baik</dt>
                                <dd class="numeric">{{ number_format($alatPerKondisi['baik'] ?? 0) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Rusak ringan</dt>
                                <dd class="numeric">{{ number_format($alatPerKondisi['rusak_ringan'] ?? 0) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Rusak berat</dt>
                                <dd class="numeric">{{ number_format($alatPerKondisi['rusak_berat'] ?? 0) }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Status peminjaman</h2>
                    </div>

                    <div class="card-body">
                        <dl class="kv">
                            @foreach($statusLabels as $key => $label)
                                <div class="kv-row">
                                    <dt>{{ $label }}</dt>
                                    <dd class="numeric">{{ number_format($peminjamanPerStatus[$key] ?? 0) }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        <div class="divider" style="margin: 10px 0;"></div>

                        <div class="row-between">
                            <span class="small muted">Total peminjaman</span>
                            <strong class="numeric">{{ number_format($totalPeminjaman) }}</strong>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Pengembalian</h2>
                    </div>

                    <div class="card-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt>Transaksi</dt>
                                <dd class="numeric">{{ number_format($totalPengembalian) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Unit dikembalikan</dt>
                                <dd class="numeric">{{ number_format($totalUnitDikembalikan) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Kembali baik</dt>
                                <dd class="numeric">{{ number_format($pengembalianPerKondisi['baik'] ?? 0) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Rusak ringan</dt>
                                <dd class="numeric">{{ number_format($pengembalianPerKondisi['rusak_ringan'] ?? 0) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Rusak berat</dt>
                                <dd class="numeric">{{ number_format($pengembalianPerKondisi['rusak_berat'] ?? 0) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Total denda</dt>
                                <dd class="numeric">Rp {{ number_format($totalDenda, 0, ',', '.') }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Penanganan stok</h2>
                    </div>

                    <div class="card-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt>Dalam penanganan</dt>
                                <dd class="numeric">{{ number_format($stokDalamPenanganan) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Selesai diperbaiki</dt>
                                <dd class="numeric">{{ number_format($stokSelesaiDiperbaiki) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Dibuang</dt>
                                <dd class="numeric">{{ number_format($stokDibuang) }}</dd>
                            </div>
                        </dl>

                        <a href="{{ route('pengelolaan-stok.index') }}" class="link small" style="display: inline-block; margin-top: 10px;">
                            Buka kelola stok
                        </a>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
