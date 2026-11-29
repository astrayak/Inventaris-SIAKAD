@php
    $user = auth()->user();
    $roleLabel = $user->isAdmin() ? 'Administrator' : ($user->isPetugas() ? 'Petugas' : 'Peminjam');
    $is = fn (string $pattern) => request()->routeIs($pattern) ? 'is-active' : '';
    $current = fn (string $pattern) => request()->routeIs($pattern) ? 'page' : null;
@endphp

<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="sidebar-brand">
        <x-logo :size="38" />

        <div class="brand-word">
            <strong>Inventaris</strong>
            <span>Sekolah</span>
        </div>

        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Tutup menu navigasi">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="side-nav">
        <div class="nav-group">
            <p class="nav-label">Utama</p>

            <a href="{{ route('dashboard') }}" class="nav-link {{ $is('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                <span>Dashboard</span>
            </a>
        </div>

        @if($user->isAdmin())
            <div class="nav-group">
                <p class="nav-label">Inventaris</p>

                <a href="{{ route('inventaris.index') }}" class="nav-link {{ $is('inventaris.*') }}" @if(request()->routeIs('inventaris.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                    <span>Inventaris Alat</span>
                </a>

                <a href="{{ route('kategori.index') }}" class="nav-link {{ $is('kategori.*') }}" @if(request()->routeIs('kategori.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                    <span>Kategori</span>
                </a>

                <a href="{{ route('pengelolaan-stok.index') }}" class="nav-link {{ $is('pengelolaan-stok.*') }}" @if(request()->routeIs('pengelolaan-stok.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                    <span>Kelola Stok</span>
                </a>
            </div>

            <div class="nav-group">
                <p class="nav-label">Transaksi</p>

                <a href="{{ route('peminjaman.index') }}" class="nav-link {{ $is('peminjaman.*') }}" @if(request()->routeIs('peminjaman.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i>
                    <span>Peminjaman</span>
                </a>

                <a href="{{ route('pengembalian.index') }}" class="nav-link {{ $is('pengembalian.*') }}" @if(request()->routeIs('pengembalian.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Pengembalian</span>
                </a>
            </div>

            <div class="nav-group">
                <p class="nav-label">Administrasi</p>

                <a href="{{ route('users.index') }}" class="nav-link {{ $is('users.*') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                    <span>Pengguna</span>
                </a>

                <a href="{{ route('laporan.index') }}" class="nav-link {{ $is('laporan.*') }}" @if(request()->routeIs('laporan.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                    <span>Laporan</span>
                </a>

                <a href="{{ route('pengaturan.index') }}" class="nav-link {{ $is('pengaturan.*') }}" @if(request()->routeIs('pengaturan.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-gear" aria-hidden="true"></i>
                    <span>Pengaturan</span>
                </a>
            </div>
        @elseif($user->isPetugas())
            <div class="nav-group">
                <p class="nav-label">Inventaris</p>

                <a href="{{ route('inventaris.index') }}" class="nav-link {{ $is('inventaris.*') }}" @if(request()->routeIs('inventaris.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                    <span>Daftar Inventaris</span>
                </a>

                <a href="{{ route('pengelolaan-stok.index') }}" class="nav-link {{ $is('pengelolaan-stok.*') }}" @if(request()->routeIs('pengelolaan-stok.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                    <span>Kelola Stok</span>
                </a>
            </div>

            <div class="nav-group">
                <p class="nav-label">Transaksi</p>

                <a href="{{ route('peminjaman.index') }}" class="nav-link {{ $is('peminjaman.*') }}" @if(request()->routeIs('peminjaman.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                    <span>Kelola Peminjaman</span>
                </a>

                <a href="{{ route('pengembalian.index') }}" class="nav-link {{ $is('pengembalian.*') }}" @if(request()->routeIs('pengembalian.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Kelola Pengembalian</span>
                </a>
            </div>
        @else
            <div class="nav-group">
                <p class="nav-label">Inventaris</p>

                <a href="{{ route('inventaris.index') }}" class="nav-link {{ $is('inventaris.*') }}" @if(request()->routeIs('inventaris.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                    <span>Daftar Inventaris</span>
                </a>
            </div>

            <div class="nav-group">
                <p class="nav-label">Peminjaman</p>

                <a href="{{ route('peminjaman.index') }}" class="nav-link {{ $is('peminjaman.*') }}" @if(request()->routeIs('peminjaman.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-hand-holding" aria-hidden="true"></i>
                    <span>Peminjaman Alat</span>
                </a>

                <a href="{{ route('riwayat.index') }}" class="nav-link {{ $is('riwayat.*') }}" @if(request()->routeIs('riwayat.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                    <span>Riwayat Saya</span>
                </a>
            </div>
        @endif
    </nav>

    <div class="sidebar-foot">
        <a href="{{ route('profil.index') }}" class="side-user" @if(request()->routeIs('profil.*')) aria-current="page" @endif>
            <x-avatar />
            <span class="side-user-meta">
                <strong>{{ $user->name }}</strong>
                <span>{{ $roleLabel }}</span>
            </span>
        </a>

        <button type="button" class="side-logout" data-logout>
            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
            <span>Keluar</span>
        </button>
    </div>
</aside>
