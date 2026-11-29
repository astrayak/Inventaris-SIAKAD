@extends('layouts.app')

@section('title', 'Detail Pengguna')

@section('content')
    @php
        $roleLabels = [
            'admin' => ['info', 'Administrator'],
            'petugas' => ['warning', 'Petugas'],
            'peminjam' => ['neutral', 'Peminjam'],
        ];
        [$roleTone, $roleLabel] = $roleLabels[$user->role] ?? ['neutral', ucfirst($user->role)];
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Administrasi</span>
                <h1 class="page-title">Detail pengguna</h1>
                <p class="page-sub">Profil dan riwayat peminjaman {{ $user->name }}.</p>
            </div>

            <div class="page-actions">
                <a href="{{ route('users.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Kembali
                </a>

                <a href="{{ route('users.edit', $user) }}" class="btn btn-primary">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                    Edit pengguna
                </a>
            </div>
        </div>

        <section class="card">
            <div class="profile-hero">
                <x-avatar :user="$user" class="avatar-xl" />

                <div class="profile-hero-main">
                    <h2>{{ $user->name }}</h2>
                    <p>{{ $user->email }}</p>

                    <div class="profile-tags">
                        <span class="badge badge-{{ $roleTone }}">{{ $roleLabel }}</span>
                        @include('partials.status-badge', ['status' => $user->is_active ? 'aktif' : 'nonaktif'])

                        @if($user->no_induk)
                            <span class="badge no-dot">NIP/NIS {{ $user->no_induk }}</span>
                        @endif

                        @if($user->kelas)
                            <span class="badge no-dot">Kelas {{ $user->kelas }}</span>
                        @endif

                        @if($user->jabatan)
                            <span class="badge no-dot">{{ $user->jabatan }}</span>
                        @endif
                    </div>
                </div>

                @if($user->id !== auth()->id())
                    <div class="stack" style="gap: 8px;">
                        <form action="{{ route('users.status', $user) }}" method="POST"
                            data-confirm="{{ $user->is_active
                                ? 'Akun tidak dapat masuk setelah dinonaktifkan. Riwayat peminjaman tetap tersimpan.'
                                : 'Akun akan dapat masuk kembali setelah diaktifkan.' }}"
                            data-title="{{ $user->is_active ? 'Nonaktifkan akun?' : 'Aktifkan akun?' }}"
                            data-action="{{ $user->is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan' }}">
                            @csrf

                            <button type="submit" class="btn btn-secondary btn-sm">
                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>

                        <form action="{{ route('users.destroy', $user) }}" method="POST"
                            data-confirm="Akun akan dihapus permanen. Akun dengan riwayat peminjaman tidak dapat dihapus."
                            data-title="Hapus {{ $user->name }}?"
                            data-action="Ya, hapus akun">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="btn btn-danger-ghost btn-sm">
                                <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                Hapus akun
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </section>

        <div class="metric-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Total peminjaman</span>
                    <span class="metric-icon"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalPeminjaman) }}</p>
                <p class="metric-meta">Seluruh pengajuan</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Aktif</span>
                    <span class="metric-icon"><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($peminjamanAktif) }}</p>
                <p class="metric-meta">Disetujui atau dipinjam</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Selesai</span>
                    <span class="metric-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($peminjamanSelesai) }}</p>
                <p class="metric-meta">Sudah dikembalikan</p>
            </div>
        </div>

        <div class="grid grid-main">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Peminjaman terakhir</h2>
                        <p class="card-sub">Lima transaksi terbaru pengguna ini</p>
                    </div>

                    <a href="{{ route('peminjaman.index', ['search' => $user->name]) }}" class="link small">
                        Lihat di daftar
                    </a>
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
                            @forelse($peminjamanTerakhir as $item)
                                <tr>
                                    <td class="cell-strong">{{ $item->kode_peminjaman }}</td>
                                    <td class="nowrap">
                                        {{ \Carbon\Carbon::parse($item->tanggal_pinjam)->locale('id')->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="nowrap">
                                        {{ \Carbon\Carbon::parse($item->tanggal_kembali_rencana)->locale('id')->translatedFormat('d M Y') }}
                                    </td>
                                    <td>@include('partials.status-badge', ['status' => $item->status])</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="table-empty">
                                            <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                            <strong>Belum ada peminjaman</strong>
                                            <span>Riwayat pengguna ini akan tampil di sini.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <div class="card-head">
                    <h2 class="card-title">Informasi akun</h2>
                </div>

                <div class="card-body">
                    <dl class="kv">
                        <div class="kv-row">
                            <dt>Nomor HP</dt>
                            <dd>{{ $user->no_hp ?: 'Belum diisi' }}</dd>
                        </div>
                        <div class="kv-row">
                            <dt>Alamat</dt>
                            <dd>{{ $user->alamat ?: 'Belum diisi' }}</dd>
                        </div>
                        <div class="kv-row">
                            <dt>Email terverifikasi</dt>
                            <dd>{{ $user->email_verified_at?->locale('id')->translatedFormat('d M Y') ?? 'Belum terverifikasi' }}</dd>
                        </div>
                        <div class="kv-row">
                            <dt>Terdaftar</dt>
                            <dd>{{ $user->created_at?->locale('id')->translatedFormat('d M Y') ?? 'Tidak tercatat' }}</dd>
                        </div>
                        <div class="kv-row">
                            <dt>Terakhir diperbarui</dt>
                            <dd>{{ $user->updated_at?->locale('id')->translatedFormat('d M Y') ?? 'Tidak tercatat' }}</dd>
                        </div>
                    </dl>
                </div>
            </section>
        </div>
    </div>
@endsection
