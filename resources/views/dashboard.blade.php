@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

@php
    $user = auth()->user();

    $totalBarang = $totalBarang ?? 0;
    $barangTersedia = $barangTersedia ?? 0;
    $peminjamanAktif = $peminjamanAktif ?? 0;
    $totalPengguna = $totalPengguna ?? 0;

    $barangTerbaru = $barangTerbaru ?? collect();
    $aktivitasTerbaru = $aktivitasTerbaru ?? collect();
    $statistikKategori = $statistikKategori ?? collect();
@endphp

<div class="dashboard-page">

    {{-- HEADER SAPAAN --}}
    <div class="dashboard-welcome">
        <div>
            <span class="dashboard-eyebrow">OVERVIEW INVENTARIS</span>
            <h1>Selamat datang, {{ $user->name }} 👋</h1>
            <p>
                Pantau dan kelola inventaris sekolah melalui satu tempat.
            </p>
        </div>

        <div class="welcome-date">
            <i class="fa-regular fa-calendar"></i>
            {{ now()->translatedFormat('d F Y') }}
        </div>
    </div>

    {{-- STATISTIK --}}
    <div class="dashboard-stats">

        <div class="stat-total">
            <div class="stat-total-top">
                <span>Total Barang</span>
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>

            <h2>{{ number_format($totalBarang) }}</h2>
            <p>Jumlah seluruh barang terdaftar</p>

            <div class="stat-total-bottom">
                <span class="total-icon">
                    <i class="fa-solid fa-cube"></i>
                </span>
                <span>Inventaris sekolah</span>
            </div>
        </div>

        <div class="stat-group">

            <div class="stat-item">
                <div class="stat-item-icon blue">
                    <i class="fa-solid fa-box-open"></i>
                </div>
                <h3>{{ number_format($barangTersedia) }}</h3>
                <p>Barang Tersedia</p>
                <span class="stat-description">Siap digunakan</span>
            </div>

            <div class="stat-item">
                <div class="stat-item-icon green">
                    <i class="fa-solid fa-arrow-right-arrow-left"></i>
                </div>
                <h3>{{ number_format($peminjamanAktif) }}</h3>
                <p>Peminjaman Aktif</p>
                <span class="stat-description">Sedang dipinjam</span>
            </div>

            <div class="stat-item">
                <div class="stat-item-icon orange">
                    <i class="fa-solid fa-clock"></i>
                </div>
                <h3>0</h3>
                <p>Pengembalian</p>
                <span class="stat-description">Menunggu proses</span>
            </div>

            <div class="stat-item">
                <div class="stat-item-icon purple">
                    <i class="fa-solid fa-users"></i>
                </div>
                <h3>{{ number_format($totalPengguna) }}</h3>
                <p>Total Pengguna</p>
                <span class="stat-description">Akun terdaftar</span>
            </div>

        </div>
    </div>

    {{-- KONTEN DASHBOARD --}}
    <div class="dashboard-columns">

        {{-- KOLOM UTAMA --}}
        <div class="dashboard-main-column">

            {{-- GRAFIK --}}
            <section class="dashboard-card chart-card">
                <div class="dashboard-card-header">
                    <div>
                        <h3>Grafik Peminjaman</h3>
                        <p>Ringkasan aktivitas peminjaman barang.</p>
                    </div>

                    <span class="dashboard-card-icon">
                        <i class="fa-solid fa-chart-line"></i>
                    </span>
                </div>

                <div class="chart-placeholder">
                    <div class="chart-grid-lines">
                        <span>60</span>
                        <span>40</span>
                        <span>20</span>
                        <span>0</span>
                    </div>

                    <div class="chart-empty">
                        <div class="chart-empty-icon">
                            <i class="fa-solid fa-chart-area"></i>
                        </div>
                        <strong>Belum ada data grafik</strong>
                        <p>
                            Grafik peminjaman akan ditampilkan setelah
                            data transaksi tersedia.
                        </p>
                    </div>
                </div>

                <div class="chart-footer">
                    <span><i class="chart-dot"></i> Data peminjaman</span>
                    <span>Statistik berdasarkan transaksi</span>
                </div>
            </section>

            {{-- BARANG TERBARU --}}
            <section class="dashboard-card recent-items-card">
                <div class="dashboard-card-header">
                    <div>
                        <h3>Barang Terbaru</h3>
                        <p>Daftar barang yang terakhir ditambahkan.</p>
                    </div>

                    <a href="#" class="view-all-link">
                        Lihat semua
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Jumlah</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($barangTerbaru as $barang)
                                <tr>
                                    <td>
                                        <div class="item-name">
                                            <div class="item-image">
                                                <i class="fa-solid fa-box"></i>
                                            </div>
                                            <strong>{{ $barang->nama_alat ?? '-' }}</strong>
                                        </div>
                                    </td>

                                    <td>
                                        {{ $barang->kategori->nama_kategori ?? '-' }}
                                    </td>

                                    <td>
                                        {{ $barang->stok_total ?? 0 }}
                                    </td>

                                    <td>
                                        <span class="status-badge available">
                                            Tersedia
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="table-empty">
                                            <i class="fa-solid fa-box-open"></i>
                                            <strong>Belum ada barang</strong>
                                            <span>Data barang terbaru akan muncul di sini.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        </div>

        {{-- KOLOM KANAN --}}
        <div class="dashboard-side-column">

            {{-- KARTU PROFIL --}}
            <section class="dashboard-card admin-card">
                <div class="dashboard-card-header">
                    <div>
                        <h3>Profil Administrator</h3>
                        <p>Informasi akun yang sedang digunakan.</p>
                    </div>
                    <i class="fa-solid fa-ellipsis-vertical"></i>
                </div>

                <div class="admin-profile-card">
                    <div class="admin-profile-avatar">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>

                    <div class="admin-profile-info">
                        <strong>{{ $user->name }}</strong>
                        <span>{{ ucfirst($user->role) }}</span>
                    </div>

                    <div class="admin-profile-badge">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                </div>

                <div class="admin-detail">
                    <span>Email</span>
                    <strong>{{ $user->email }}</strong>
                </div>

                <div class="admin-detail">
                    <span>Bergabung sejak</span>
                    <strong>{{ $user->created_at?->format('d M Y') ?? '-' }}</strong>
                </div>

                <div class="admin-detail">
                    <span>Status akun</span>
                    <strong class="account-active">
                        <i class="fa-solid fa-circle"></i>
                        Aktif
                    </strong>
                </div>
            </section>

            {{-- STATISTIK KATEGORI --}}
            <section class="dashboard-card category-card">
                <div class="dashboard-card-header">
                    <div>
                        <h3>Statistik Kategori</h3>
                        <p>Distribusi barang berdasarkan kategori.</p>
                    </div>
                </div>

                <div class="category-empty">
                    <div class="category-empty-icon">
                        <i class="fa-solid fa-chart-pie"></i>
                    </div>
                    <strong>Belum ada data kategori</strong>
                    <span>Statistik akan muncul setelah kategori dan barang tersedia.</span>
                </div>
            </section>

            {{-- AKTIVITAS TERBARU --}}
            <section class="dashboard-card activity-card">
                <div class="dashboard-card-header">
                    <div>
                        <h3>Aktivitas Terbaru</h3>
                        <p>Aktivitas sistem inventaris.</p>
                    </div>
                </div>

                <div class="activity-list">
                    @forelse($aktivitasTerbaru as $aktivitas)
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </div>

                            <div class="activity-content">
                                <strong>
                                    {{ $aktivitas->deskripsi ?? 'Aktivitas sistem' }}
                                </strong>
                                <span>
                                    {{ $aktivitas->created_at?->diffForHumans() ?? '-' }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="activity-empty">
                            <i class="fa-solid fa-clipboard-list"></i>
                            <strong>Belum ada aktivitas</strong>
                            <span>Aktivitas terbaru akan muncul di sini.</span>
                        </div>
                    @endforelse
                </div>
            </section>

        </div>
    </div>

</div>

@endsection