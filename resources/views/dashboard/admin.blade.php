@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $user = auth()->user();
        $maxChart = max(1, max($chartStatus ?: [1]));
        $totalStatus = array_sum($chartStatus ?: [0]);
        $ketepatan = $peminjamanAktif > 0
            ? max(0, min(100, (int) round((($peminjamanAktif - $peminjamanTerlambat) / $peminjamanAktif) * 100)))
            : 100;
        $barMuted = ['Menunggu'];
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                <h1 class="page-title">Dashboard</h1>
                <p class="page-sub">
                    Selamat datang, {{ $user->name }}. Pantau kondisi inventaris, pengajuan
                    peminjaman, dan aktivitas pengguna sekolah dalam satu tampilan.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('laporan.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                    Laporan
                </a>
                <a href="{{ route('inventaris.create') }}" class="btn btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Tambah alat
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
                            {{ number_format($peminjamanTerlambat) }} peminjaman sudah melewati tenggat pengembalian.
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
                <p class="metric-meta">{{ number_format($totalKategori) }} kategori terdaftar</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Stok tersedia</span>
                    <span class="metric-icon"><i class="fa-solid fa-box-open" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($stokTersedia) }}</p>
                <p class="metric-meta">Dari {{ number_format($totalStok) }} unit</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Sedang dipinjam</span>
                    <span class="metric-icon"><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($peminjamanAktif) }}</p>
                <p class="metric-meta">Peminjaman aktif</p>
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
            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Status peminjaman</h2>
                            <p class="card-sub">Distribusi {{ number_format($totalStatus) }} transaksi berdasarkan status saat ini</p>
                        </div>

                        <a href="{{ route('laporan.index') }}" class="icon-btn" style="width: 34px; height: 34px;"
                            aria-label="Buka halaman laporan">
                            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="card-body">
                        <div class="bar-chart">
                            @foreach($chartStatus as $label => $value)
                                @php
                                    $height = $value > 0 ? max(6, round(($value / $maxChart) * 100)) : 3;
                                @endphp

                                <div class="bar-item">
                                    <span class="bar-value">{{ number_format($value) }}</span>
                                    <div class="bar-track">
                                        <span class="bar-fill {{ $value <= 0 || in_array($label, $barMuted, true) ? 'is-muted' : '' }}"
                                            style="height: {{ $height }}%;"></span>
                                    </div>
                                    <span class="bar-label">{{ $label }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Peminjaman terbaru</h2>
                            <p class="card-sub">Lima pengajuan terakhir dari pengguna</p>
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
            </div>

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
                                <dt>Peminjaman terlambat</dt>
                                <dd>{{ number_format($peminjamanTerlambat) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Pengembalian hari ini</dt>
                                <dd>{{ number_format($pengembalianHariIni) }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Pengajuan ditolak</dt>
                                <dd>{{ number_format($peminjamanDitolak) }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Aktivitas masuk</h2>
                            <p class="card-sub">Sepuluh login terakhir</p>
                        </div>
                    </div>

                    <div class="card-body">
                        @forelse($loginTerbaru as $login)
                            <div class="timeline-item">
                                <x-avatar :user="(object) ['name' => $login->nama_pengguna, 'foto_profil' => $login->foto_profil]" />

                                <div class="timeline-body">
                                    <strong>{{ $login->nama_pengguna }}</strong>
                                    <span>{{ ucfirst($login->role) }} masuk ke sistem</span>
                                </div>

                                <span class="timeline-time">
                                    {{ \Carbon\Carbon::parse($login->login_at)->locale('id')->diffForHumans(short: true) }}
                                </span>
                            </div>
                        @empty
                            <div class="empty" style="padding: 26px 10px;">
                                <span class="empty-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                                <strong class="empty-title">Belum ada aktivitas</strong>
                                <span class="empty-text">Riwayat login pengguna akan tampil di sini.</span>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
