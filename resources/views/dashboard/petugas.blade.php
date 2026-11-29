@extends('layouts.app')

@section('title', 'Dashboard Petugas')

@section('content')
    @php
        $user = auth()->user();
        $ketepatan = $peminjamanAktif > 0
            ? max(0, min(100, (int) round((($peminjamanAktif - $peminjamanTerlambat) / $peminjamanAktif) * 100)))
            : 100;
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                <h1 class="page-title">Dashboard</h1>
                <p class="page-sub">
                    Selamat bertugas, {{ $user->name }}. Pantau pengajuan yang menunggu
                    persetujuan dan pengembalian alat yang jatuh tempo.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('pengelolaan-stok.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                    Kelola stok
                </a>
                <a href="{{ route('peminjaman.index') }}" class="btn btn-primary">
                    <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                    Tinjau peminjaman
                </a>
            </div>
        </div>

        @if($peminjamanMenunggu > 0 || $peminjamanTerlambat > 0)
            <div class="notice">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                <div>
                    <strong>{{ number_format($peminjamanMenunggu) }} pengajuan menunggu persetujuan.</strong>
                    @if($peminjamanTerlambat > 0)
                        <span class="muted">
                            {{ number_format($peminjamanTerlambat) }} peminjaman melewati tenggat pengembalian.
                        </span>
                    @endif
                </div>
                <a href="{{ route('peminjaman.index') }}">Tinjau sekarang</a>
            </div>
        @endif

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
                    <span class="metric-label">Stok tersedia</span>
                    <span class="metric-icon"><i class="fa-solid fa-box-open" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($stokTersedia) }}</p>
                <p class="metric-meta">Siap dipinjam</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Menunggu</span>
                    <span class="metric-icon"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($peminjamanMenunggu) }}</p>
                <p class="metric-meta">Perlu persetujuan</p>
            </div>

            <div class="metric {{ $peminjamanTerlambat > 0 ? 'is-attention' : '' }}">
                <div class="metric-top">
                    <span class="metric-label">Terlambat</span>
                    <span class="metric-icon"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($peminjamanTerlambat) }}</p>
                <p class="metric-meta">Melewati tenggat</p>
            </div>
        </div>

        <div class="grid grid-main">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Pengajuan terbaru</h2>
                        <p class="card-sub">Lima peminjaman terakhir yang masuk</p>
                    </div>

                    <a href="{{ route('peminjaman.index') }}" class="link small">Lihat semua</a>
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
                                    <td>
                                        @include('partials.status-badge', ['status' => $item->status])
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="table-empty">
                                            <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                            <strong>Belum ada peminjaman</strong>
                                            <span>Pengajuan dari pengguna akan muncul di sini.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Ketepatan waktu</h2>
                            <p class="card-sub">Peminjaman aktif yang belum terlambat</p>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="gauge-row">
                            <div class="gauge" style="--value: {{ $ketepatan }};" role="img"
                                aria-label="Ketepatan waktu {{ $ketepatan }} persen">
                                <span class="gauge-value">{{ $ketepatan }}%</span>
                            </div>

                            <div class="gauge-copy">
                                @if($peminjamanAktif > 0)
                                    <strong>{{ number_format(max(0, $peminjamanAktif - $peminjamanTerlambat)) }} dari {{ number_format($peminjamanAktif) }} tepat waktu</strong>
                                    <span>{{ number_format($peminjamanTerlambat) }} peminjaman melewati tenggat dan perlu ditindak lanjuti.</span>
                                @else
                                    <strong>Belum ada peminjaman aktif</strong>
                                    <span>Tidak ada alat yang sedang dipinjam saat ini.</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Perlu tindakan</h2>
                    </div>

                    <div class="card-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt>Menunggu persetujuan</dt>
                                <dd>
                                    <a class="link" href="{{ route('peminjaman.index') }}">
                                        {{ number_format($peminjamanMenunggu) }}
                                    </a>
                                </dd>
                            </div>
                            <div class="kv-row">
                                <dt>Peminjaman aktif</dt>
                                <dd>{{ number_format($peminjamanAktif) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Pengembalian hari ini</dt>
                                <dd>{{ number_format($pengembalianHariIni) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Peminjaman terlambat</dt>
                                <dd>{{ number_format($peminjamanTerlambat) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="card-foot">
                        <a href="{{ route('pengembalian.index') }}" class="link small">
                            Buka daftar pengembalian
                        </a>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Alur kerja</h2>
                            <p class="card-sub">Langkah singkat pengelolaan alat</p>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="timeline">
                            <div class="timeline-item">
                                <span class="timeline-dot"><i class="fa-solid fa-1" aria-hidden="true"></i></span>
                                <div class="timeline-body">
                                    <strong>Tinjau pengajuan</strong>
                                    <span>Periksa stok dan setujui atau tolak dengan alasan.</span>
                                </div>
                            </div>

                            <div class="timeline-item">
                                <span class="timeline-dot"><i class="fa-solid fa-2" aria-hidden="true"></i></span>
                                <div class="timeline-body">
                                    <strong>Catat pengembalian</strong>
                                    <span>Denda keterlambatan dihitung otomatis oleh sistem.</span>
                                </div>
                            </div>

                            <div class="timeline-item">
                                <span class="timeline-dot"><i class="fa-solid fa-3" aria-hidden="true"></i></span>
                                <div class="timeline-body">
                                    <strong>Tindak lanjuti kerusakan</strong>
                                    <span>Mulai perbaikan atau tandai alat rusak berat.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
