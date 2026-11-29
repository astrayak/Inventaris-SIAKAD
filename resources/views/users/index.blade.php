@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    @php
        $roleLabels = [
            'admin' => ['info', 'Administrator'],
            'petugas' => ['warning', 'Petugas'],
            'peminjam' => ['neutral', 'Peminjam'],
        ];
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Administrasi</span>
                <h1 class="page-title">Pengguna</h1>
                <p class="page-sub">
                    Kelola akun administrator, petugas, dan peminjam yang terdaftar
                    di sistem inventaris sekolah.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('users.create') }}" class="btn btn-primary">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    Tambah pengguna
                </a>
            </div>
        </div>

        <div class="metric-grid">
            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Administrator</span>
                    <span class="metric-icon"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalAdmin) }}</p>
                <p class="metric-meta">Akses penuh</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Petugas</span>
                    <span class="metric-icon"><i class="fa-solid fa-user-gear" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalPetugas) }}</p>
                <p class="metric-meta">Pengelola harian</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Peminjam</span>
                    <span class="metric-icon"><i class="fa-solid fa-user-group" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalPeminjam) }}</p>
                <p class="metric-meta">Siswa dan guru</p>
            </div>

            <div class="metric {{ $totalNonaktif > 0 ? 'is-attention' : '' }}">
                <div class="metric-top">
                    <span class="metric-label">Nonaktif</span>
                    <span class="metric-icon"><i class="fa-solid fa-user-slash" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalNonaktif) }}</p>
                <p class="metric-meta">{{ number_format($totalAktif) }} akun aktif</p>
            </div>
        </div>

        <section class="card">
            <form action="{{ route('users.index') }}" method="GET" class="toolbar">
                <div class="search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <label class="sr-only" for="search">Cari pengguna</label>
                    <input type="search" id="search" name="search" class="input"
                        value="{{ request('search') }}" placeholder="Cari nama, email, atau nomor induk">
                </div>

                <div class="filter-row">
                    <label class="sr-only" for="role">Peran</label>
                    <select id="role" name="role" class="select" style="width: auto;">
                        <option value="">Semua peran</option>
                        <option value="admin" @selected(request('role') === 'admin')>Administrator</option>
                        <option value="petugas" @selected(request('role') === 'petugas')>Petugas</option>
                        <option value="peminjam" @selected(request('role') === 'peminjam')>Peminjam</option>
                    </select>

                    <label class="sr-only" for="status">Status</label>
                    <select id="status" name="status" class="select" style="width: auto;">
                        <option value="">Semua status</option>
                        <option value="1" @selected((string) request('status') === '1')>Aktif</option>
                        <option value="0" @selected((string) request('status') === '0')>Nonaktif</option>
                    </select>

                    <button type="submit" class="btn btn-secondary">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        Terapkan
                    </button>

                    @if(request()->hasAny(['search', 'role', 'status']))
                        <a href="{{ route('users.index') }}" class="btn btn-ghost">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Peran</th>
                            <th>Nomor induk</th>
                            <th>Status</th>
                            <th class="cell-actions">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($pengguna as $user)
                            <tr>
                                <td>
                                    <div class="item-cell">
                                        <x-avatar :user="$user" />

                                        <span style="min-width: 0;">
                                            <a href="{{ route('users.show', $user) }}" class="row-title">
                                                {{ $user->name }}
                                                @if($user->id === auth()->id())
                                                    <span class="badge badge-neutral no-dot" style="margin-left: 4px;">Anda</span>
                                                @endif
                                            </a>
                                            <span class="row-sub">{{ $user->email }}</span>
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    @php
                                        [$tone, $label] = $roleLabels[$user->role] ?? ['neutral', ucfirst($user->role)];
                                    @endphp
                                    <span class="badge badge-{{ $tone }}">{{ $label }}</span>
                                </td>

                                <td>
                                    {{ $user->no_induk ?: 'Belum diisi' }}
                                    @if($user->kelas)
                                        <span class="row-sub">Kelas {{ $user->kelas }}</span>
                                    @endif
                                </td>

                                <td>
                                    @include('partials.status-badge', ['status' => $user->is_active ? 'aktif' : 'nonaktif'])
                                </td>

                                <td class="cell-actions">
                                    <div class="row" style="justify-content: flex-end; gap: 4px;">
                                        <a href="{{ route('users.show', $user) }}" class="icon-btn"
                                            style="width: 32px; height: 32px;" aria-label="Lihat {{ $user->name }}">
                                            <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                        </a>

                                        <a href="{{ route('users.edit', $user) }}" class="icon-btn"
                                            style="width: 32px; height: 32px;" aria-label="Edit {{ $user->name }}">
                                            <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                        </a>

                                        @if($user->id !== auth()->id())
                                            <form action="{{ route('users.status', $user) }}" method="POST"
                                                data-confirm="{{ $user->is_active
                                                    ? 'Akun tidak dapat masuk setelah dinonaktifkan. Riwayat peminjaman tetap tersimpan.'
                                                    : 'Akun akan dapat masuk kembali setelah diaktifkan.' }}"
                                                data-title="{{ $user->is_active ? 'Nonaktifkan akun?' : 'Aktifkan akun?' }}"
                                                data-action="{{ $user->is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan' }}">
                                                @csrf

                                                <button type="submit" class="icon-btn"
                                                    style="width: 32px; height: 32px;"
                                                    aria-label="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $user->name }}">
                                                    <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                                </button>
                                            </form>

                                            <form action="{{ route('users.destroy', $user) }}" method="POST"
                                                data-confirm="Akun akan dihapus permanen. Akun dengan riwayat peminjaman tidak dapat dihapus."
                                                data-title="Hapus {{ $user->name }}?"
                                                data-action="Ya, hapus akun">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="icon-btn"
                                                    style="width: 32px; height: 32px; color: var(--red);"
                                                    aria-label="Hapus {{ $user->name }}">
                                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="table-empty">
                                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                        <strong>Belum ada pengguna yang cocok</strong>
                                        <span>Ubah filter atau tambahkan pengguna baru.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $pengguna->links('partials.pagination') }}
        </section>
    </div>
@endsection
