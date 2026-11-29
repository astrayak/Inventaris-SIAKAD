@extends('layouts.app')

@section('title', 'Dashboard Peminjam')

@section('content')
    @php
        $user = auth()->user();
        $statusSaya = [
            'Menunggu' => $peminjamanSayaMenunggu,
            'Dipinjam' => $peminjamanSayaAktif,
            'Selesai' => $peminjamanSayaSelesai,
        ];
        $maxChart = max(1, max($statusSaya));
        $penyelesaian = $peminjamanSaya > 0
            ? max(0, min(100, (int) round(($peminjamanSayaSelesai / $peminjamanSaya) * 100)))
            : 0;
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                <h1 class="page-title">Dashboard</h1>
                <p class="page-sub">
                    Halo, {{ $user->name }}. Lihat ketersediaan alat sekolah, ajukan
                    peminjaman, dan pantau status pengajuan Anda.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('inventaris.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                    Lihat inventaris
                </a>
                <a href="{{ route('peminjaman.index') }}" class="btn btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Ajukan peminjaman
                </a>
            </div>
        </div>

        @if($peminjamanSayaMenunggu > 0)
            <div class="notice">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <div>
                    <strong>{{ number_format($peminjamanSayaMenunggu) }} pengajuan sedang menunggu persetujuan.</strong>
                    <span class="muted">Anda akan melihat perubahan status di halaman peminjaman.</span>
                </div>
                <a href="{{ route('peminjaman.index') }}">Lihat pengajuan</a>
            </div>
        @endif

        <div class="metric-grid">
            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Total pengajuan</span>
                    <span class="metric-icon"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($peminjamanSaya) }}</p>
                <p class="metric-meta">Seluruh peminjaman Anda</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Stok tersedia</span>
                    <span class="metric-icon"><i class="fa-solid fa-box-open" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($stokTersedia) }}</p>
                <p class="metric-meta">Unit siap dipinjam</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Sedang dipinjam</span>
                    <span class="metric-icon"><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($peminjamanSayaAktif) }}</p>
                <p class="metric-meta">Belum dikembalikan</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Selesai</span>
                    <span class="metric-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($peminjamanSayaSelesai) }}</p>
                <p class="metric-meta">Sudah dikembalikan</p>
            </div>
        </div>

        <div class="grid grid-main">
            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Status pengajuan</h2>
                            <p class="card-sub">Ringkasan {{ number_format($peminjamanSaya) }} pengajuan milik Anda</p>
                        </div>

                        <a href="{{ route('riwayat.index') }}" class="link small">Buka riwayat</a>
                    </div>

                    <div class="card-body">
                        <div class="bar-chart" style="height: 160px;">
                            @foreach($statusSaya as $label => $value)
                                @php
                                    $height = $value > 0 ? max(6, round(($value / $maxChart) * 100)) : 3;
                                @endphp

                                <div class="bar-item">
                                    <span class="bar-value">{{ number_format($value) }}</span>
                                    <div class="bar-track">
                                        <span class="bar-fill {{ $value <= 0 || $label === 'Menunggu' ? 'is-muted' : '' }}"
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
                            <h2 class="card-title">Pengajuan terakhir</h2>
                            <p class="card-sub">Lima peminjaman terbaru milik Anda</p>
                        </div>

                        <a href="{{ route('peminjaman.index') }}" class="link small">Lihat semua</a>
                    </div>

                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Tanggal pinjam</th>
                                    <th>Tenggat kembali</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($riwayatSaya as $item)
                                    @php
                                        $terlambat = in_array($item->status, ['disetujui', 'dipinjam'], true)
                                            && \Carbon\Carbon::parse($item->tanggal_kembali_rencana)->isBefore(today());
                                    @endphp

                                    <tr>
                                        <td class="cell-strong">{{ $item->kode_peminjaman }}</td>
                                        <td class="nowrap">
                                            {{ \Carbon\Carbon::parse($item->tanggal_pinjam)->locale('id')->translatedFormat('d M Y') }}
                                        </td>
                                        <td class="nowrap">
                                            {{ \Carbon\Carbon::parse($item->tanggal_kembali_rencana)->locale('id')->translatedFormat('d M Y') }}
                                            @if($terlambat)
                                                <span class="badge badge-danger" style="margin-left: 6px;">Terlambat</span>
                                            @endif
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
                                                <strong>Belum ada pengajuan</strong>
                                                <span>Ajukan peminjaman alat melalui halaman peminjaman.</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="card-foot">
                        <span class="small muted">Butuh alat lain? Ajukan melalui katalog peminjaman.</span>
                        <a href="{{ route('peminjaman.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            Ajukan
                        </a>
                    </div>
                </section>
            </div>

            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Penyelesaian</h2>
                            <p class="card-sub">Pengajuan yang sudah dikembalikan</p>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="gauge-row">
                            <div class="gauge" style="--value: {{ $penyelesaian }};" role="img"
                                aria-label="Penyelesaian {{ $penyelesaian }} persen">
                                <span class="gauge-value">{{ $penyelesaian }}%</span>
                            </div>

                            <div class="gauge-copy">
                                <strong>{{ number_format($peminjamanSayaSelesai) }} dari {{ number_format($peminjamanSaya) }} selesai</strong>
                                <span>
                                    @if($peminjamanSayaAktif > 0)
                                        {{ number_format($peminjamanSayaAktif) }} alat masih Anda pinjam.
                                    @else
                                        Tidak ada alat yang sedang Anda pinjam.
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Ringkasan akun</h2>
                    </div>

                    <div class="card-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt>Nama</dt>
                                <dd>{{ $user->name }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Nomor induk</dt>
                                <dd>{{ $user->no_induk ?: 'Belum diisi' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Kelas</dt>
                                <dd>{{ $user->kelas ?: 'Belum diisi' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Status akun</dt>
                                <dd>
                                    @include('partials.status-badge', ['status' => $user->is_active ? 'aktif' : 'nonaktif'])
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="card-foot">
                        <a href="{{ route('profil.index') }}" class="link small">Perbarui profil</a>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Aturan peminjaman</h2>
                            <p class="card-sub">Agar pengajuan cepat disetujui</p>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="timeline">
                            <div class="timeline-item">
                                <span class="timeline-dot"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                                <div class="timeline-body">
                                    <strong>Ajukan sebelum digunakan</strong>
                                    <span>Pengajuan diproses petugas sebelum alat diambil.</span>
                                </div>
                            </div>

                            <div class="timeline-item">
                                <span class="timeline-dot"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                                <div class="timeline-body">
                                    <strong>Kembalikan sesuai tenggat</strong>
                                    <span>Keterlambatan dihitung otomatis sebagai denda harian.</span>
                                </div>
                            </div>

                            <div class="timeline-item">
                                <span class="timeline-dot"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                                <div class="timeline-body">
                                    <strong>Jaga kondisi alat</strong>
                                    <span>Kerusakan saat pemakaian dicatat pada pengembalian.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
