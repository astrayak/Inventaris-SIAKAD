<!DOCTYPE html>
<html lang="id" data-theme="light" data-ds-app="inventaris" data-ds-palette="4">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') | {{ $sekolah->nama_sekolah ?? 'Inventaris Sekolah' }}</title>

    @include('partials.favicon')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('inventaris_theme');
                var system = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', saved || system);

                var scale = localStorage.getItem('inventaris_font_size');
                if (scale) {
                    document.documentElement.style.fontSize = scale + '%';
                }
            } catch (error) {
                /* preferences are optional */
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body class="app-body">
    <a class="skip-link" href="#main-content">Lewati ke konten</a>

    <div class="app-shell">
        @include('partials.sidebar')

        <div class="app-main">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="icon-btn menu-toggle" id="menuToggle"
                        aria-label="Buka menu navigasi" aria-controls="sidebar" aria-expanded="false">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                </div>

                <form class="topbar-search" action="{{ route('inventaris.index') }}" method="GET" role="search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <label class="sr-only" for="globalSearch">Cari inventaris</label>
                    <input type="search" id="globalSearch" name="search" autocomplete="off"
                        value="{{ request()->routeIs('inventaris.*') ? request('search') : '' }}"
                        placeholder="Cari alat, kode, atau merek…">
                </form>

                <div class="topbar-actions">
                    <button type="button" class="icon-btn" data-theme-toggle
                        aria-label="Aktifkan mode gelap" aria-pressed="false">
                        <i class="fa-solid fa-moon" aria-hidden="true"></i>
                    </button>

                    <div class="user-menu" data-user-menu>
                        <button type="button" class="user-menu-btn" data-user-menu-button
                            aria-haspopup="true" aria-expanded="false"
                            aria-label="Menu akun {{ auth()->user()->name }}">
                            <x-avatar />

                            <span class="user-menu-meta">
                                <strong>{{ auth()->user()->name }}</strong>
                                <span>{{ auth()->user()->isAdmin() ? 'Administrator' : (auth()->user()->isPetugas() ? 'Petugas' : 'Peminjam') }}</span>
                            </span>

                            <i class="fa-solid fa-chevron-down" aria-hidden="true"
                                style="font-size: 9px; color: var(--faint);"></i>
                        </button>

                        <div class="user-menu-panel" data-user-menu-panel>
                            <div style="padding: 8px 10px 10px;">
                                <strong style="display: block; font-size: 0.7813rem;">{{ auth()->user()->name }}</strong>
                                <span style="display: block; margin-top: 2px; font-size: 0.6875rem; color: var(--muted); overflow-wrap: anywhere;">
                                    {{ auth()->user()->email }}
                                </span>
                            </div>

                            <div class="user-menu-sep"></div>

                            <a href="{{ route('profil.index') }}">
                                <i class="fa-regular fa-user" aria-hidden="true"></i>
                                Profil saya
                            </a>

                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('pengaturan.index') }}">
                                    <i class="fa-solid fa-gear" aria-hidden="true"></i>
                                    Pengaturan
                                </a>
                            @endif

                            <button type="button" class="is-danger" data-logout>
                                <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                                Keluar
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="app-content" id="main-content">
                @if(session('success') || session('error') || session('status'))
                    <div class="flash-stack">
                        @if(session('success'))
                            <div class="flash flash-success" role="status" data-auto-dismiss="6000">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                <span>{{ session('success') }}</span>
                                <button type="button" class="btn btn-ghost btn-sm" data-dismiss
                                    style="margin-left: auto; min-height: 24px; padding: 0 6px;"
                                    aria-label="Tutup pesan">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </button>
                            </div>
                        @endif

                        @if(session('error'))
                            <div class="flash flash-error" role="alert" data-auto-dismiss="9000">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ session('error') }}</span>
                                <button type="button" class="btn btn-ghost btn-sm" data-dismiss
                                    style="margin-left: auto; min-height: 24px; padding: 0 6px;"
                                    aria-label="Tutup pesan">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </button>
                            </div>
                        @endif

                        @if(session('status'))
                            <div class="flash flash-info" role="status" data-auto-dismiss="6000">
                                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="app-footer">
                <span>{{ $sekolah->nama_sekolah ?? 'Inventaris Sekolah' }}</span>
                <span>Sistem Inventaris Sekolah, {{ now()->year }}</span>
            </footer>
        </div>
    </div>

    <button type="button" class="sidebar-scrim" id="sidebarScrim" aria-label="Tutup menu navigasi" tabindex="-1"></button>

    {{-- Logout --}}
    <div class="modal" id="logoutModal" role="dialog" aria-modal="true"
        aria-labelledby="logoutTitle" aria-describedby="logoutText" aria-hidden="true">
        <div class="modal-panel" style="max-width: 400px;">
            <div class="modal-head">
                <div>
                    <h2 class="modal-title" id="logoutTitle">Keluar dari sistem?</h2>
                    <p class="modal-sub" id="logoutText">Sesi Anda akan diakhiri. Anda perlu masuk kembali untuk mengelola inventaris.</p>
                </div>

                <button type="button" class="modal-close" data-modal-close aria-label="Tutup dialog">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="button" class="btn btn-danger" id="logoutConfirm">Ya, keluar</button>
            </div>
        </div>
    </div>

    <form id="logoutForm" action="{{ route('logout') }}" method="POST" class="hidden">
        @csrf
    </form>

    {{-- Confirm delete --}}
    <div class="modal" id="confirmModal" role="dialog" aria-modal="true"
        aria-labelledby="confirmTitle" aria-describedby="confirmText" aria-hidden="true">
        <div class="modal-panel" style="max-width: 420px;">
            <div class="modal-head">
                <div>
                    <h2 class="modal-title" id="confirmTitle">Hapus data ini?</h2>
                    <p class="modal-sub" id="confirmText">Data yang dihapus tidak dapat dikembalikan.</p>
                </div>

                <button type="button" class="modal-close" data-modal-close aria-label="Tutup dialog">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="button" class="btn btn-danger" id="confirmAccept">Ya, hapus</button>
            </div>
        </div>
    </div>

    @stack('modals')

    <div id="page-scripts">
        @stack('scripts')
    </div>
</body>

</html>
