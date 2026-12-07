@php
    $namaSekolah = $sekolah->nama_sekolah ?? 'Inventaris Sekolah';
    $namaAplikasi = $sekolah->nama_aplikasi ?? 'Sistem Inventaris';
@endphp

<!DOCTYPE html>
<html lang="id" data-theme="light" data-ds-app="inventaris" data-ds-palette="4">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | {{ $namaSekolah }}</title>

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
</head>

<body class="app-body">
    <main class="ds-auth-shell">
        <div class="ds-auth-decor" aria-hidden="true">
            <span class="ds-auth-decor__item ds-auth-decor__item--solid"
                style="--x:2%;--y:16%;--s:66px;--r:-6deg;--delay:-1.5s;--dur:11s;">
                <i class="fa-solid fa-boxes-stacked"></i>
            </span>
            <span class="ds-auth-decor__item ds-auth-decor__item--right"
                style="--x:2%;--y:44%;--s:64px;--r:5deg;--delay:-4s;--dur:10s;">
                <i class="fa-solid fa-display"></i>
            </span>
            <span class="ds-auth-decor__item"
                style="--x:2%;--y:72%;--s:58px;--r:-4deg;--delay:-2.5s;--dur:12s;">
                <i class="fa-solid fa-clipboard-list"></i>
            </span>
        </div>

        <div class="ds-auth-card">
            <div class="ds-auth-main">
                <div class="ds-auth-head">
                    <span class="ds-auth-mark">
                        <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                    </span>

                    <div>
                        <p class="ds-auth-brand">{{ $namaSekolah }}</p>
                        <p class="ds-auth-brand-sub">{{ $namaAplikasi }}</p>
                    </div>
                </div>

                <h1 class="ds-auth-title">Masuk ke akun</h1>
                <p class="ds-auth-sub">Gunakan email dan password akun sekolah Anda.</p>

                @if(session('success'))
                    <div class="flash flash-success" role="status" style="margin-top: 16px;">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="ds-auth-alert" role="alert" style="margin-top: 16px;">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="{{ route('login.process') }}" method="POST" class="ds-auth-form">
                    @csrf

                    <div class="ds-auth-field">
                        <label class="ds-auth-label" for="email">Alamat email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="input"
                            placeholder="nama@sekolah.sch.id"
                            autocomplete="email"
                            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                            required
                            autofocus>

                        @error('email')
                            <span class="ds-auth-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="ds-auth-field">
                        <div class="ds-auth-row">
                            <label class="ds-auth-label" for="password">Password</label>
                            <span class="ds-auth-hint" id="capsWarning" hidden>
                                <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
                                Caps Lock aktif
                            </span>
                        </div>

                        <div style="position: relative;">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="input"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                data-caps-warning="#capsWarning"
                                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                style="padding-right: 46px;"
                                required>

                            <button
                                type="button"
                                class="btn btn-ghost btn-sm"
                                data-password-toggle="password"
                                aria-label="Tampilkan password"
                                aria-pressed="false"
                                style="position: absolute; top: 50%; right: 4px; transform: translateY(-50%); min-height: 34px; width: 34px; padding: 0;">
                                <i class="fa-regular fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>

                        @error('password')
                            <span class="ds-auth-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="ds-auth-row">
                        <label class="ds-auth-check">
                            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    <button type="submit" class="ds-auth-submit">
                        Masuk
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

                <p class="ds-auth-foot">
                    Belum memiliki akun?
                    <a class="ds-auth-link" href="{{ route('register') }}">Daftar sebagai peminjam</a>
                </p>

                <p class="ds-auth-meta">&copy; {{ date('Y') }} {{ $namaSekolah }}</p>
            </div>

            <aside class="ds-auth-aside">
                <div class="ds-auth-aside-top">
                    <span class="ds-auth-aside-mark">
                        <i class="fa-solid fa-school" aria-hidden="true"></i>
                    </span>

                    <div>
                        <p class="ds-auth-aside-brand">{{ $namaAplikasi }}</p>
                        <p class="ds-auth-aside-meta">{{ $namaSekolah }}</p>
                    </div>
                </div>

                <div class="ds-auth-aside-body">
                    <h2 class="ds-auth-aside-title">Catat setiap alat, dari pengajuan sampai kembali.</h2>

                    <ul class="ds-auth-facts">
                        <li>Ajukan peminjaman dengan foto kondisi alat.</li>
                        <li>Setujui atau tolak pengajuan dengan alasan yang jelas.</li>
                        <li>Pantau riwayat peminjaman pribadi kapan saja.</li>
                    </ul>
                </div>

                <p class="ds-auth-aside-foot">Gunakan akun sekolah yang terdaftar.</p>
            </aside>
        </div>
    </main>
</body>

</html>
