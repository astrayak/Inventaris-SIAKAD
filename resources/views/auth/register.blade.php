@php
    $namaSekolah = $sekolah->nama_sekolah ?? 'Inventaris Sekolah';
    $namaAplikasi = $sekolah->nama_aplikasi ?? 'Sistem Inventaris';
@endphp

<!DOCTYPE html>
<html lang="id" data-theme="light" data-ds-app="inventaris" data-ds-palette="4">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar | {{ $namaSekolah }}</title>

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
                style="--x:2%;--y:18%;--s:66px;--r:-6deg;--delay:-1.5s;--dur:11s;">
                <i class="fa-solid fa-boxes-stacked"></i>
            </span>
            <span class="ds-auth-decor__item ds-auth-decor__item--right"
                style="--x:2%;--y:46%;--s:64px;--r:5deg;--delay:-4s;--dur:10s;">
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </span>
            <span class="ds-auth-decor__item"
                style="--x:2%;--y:74%;--s:58px;--r:-4deg;--delay:-2.5s;--dur:12s;">
                <i class="fa-solid fa-clipboard-check"></i>
            </span>
        </div>

        <div class="ds-auth-card">
            <div class="ds-auth-main">
                <div class="ds-auth-head">
                    <span class="ds-auth-mark">
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    </span>

                    <div>
                        <p class="ds-auth-brand">{{ $namaSekolah }}</p>
                        <p class="ds-auth-brand-sub">{{ $namaAplikasi }}</p>
                    </div>
                </div>

                <h1 class="ds-auth-title">Buat akun peminjam</h1>
                <p class="ds-auth-sub">Isi data berikut untuk mulai mengajukan peminjaman.</p>

                @if($errors->any())
                    <div class="ds-auth-alert" role="alert" style="margin-top: 16px;">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="{{ route('register.process') }}" method="POST" class="ds-auth-form">
                    @csrf

                    <div class="ds-auth-field">
                        <label class="ds-auth-label" for="name">Nama lengkap</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            class="input"
                            placeholder="Masukkan nama lengkap"
                            autocomplete="name"
                            aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                            required
                            autofocus>

                        @error('name')
                            <span class="ds-auth-error">{{ $message }}</span>
                        @enderror
                    </div>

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
                            required>

                        @error('email')
                            <span class="ds-auth-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="ds-auth-pair">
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
                                    placeholder="Minimal 8 karakter"
                                    autocomplete="new-password"
                                    minlength="8"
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

                        <div class="ds-auth-field">
                            <label class="ds-auth-label" for="password_confirmation">Konfirmasi password</label>

                            <div style="position: relative;">
                                <input
                                    type="password"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    class="input"
                                    placeholder="Ulangi password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    style="padding-right: 46px;"
                                    required>

                                <button
                                    type="button"
                                    class="btn btn-ghost btn-sm"
                                    data-password-toggle="password_confirmation"
                                    aria-label="Tampilkan konfirmasi password"
                                    aria-pressed="false"
                                    style="position: absolute; top: 50%; right: 4px; transform: translateY(-50%); min-height: 34px; width: 34px; padding: 0;">
                                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>

                            @error('password_confirmation')
                                <span class="ds-auth-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <p class="ds-auth-hint">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        Akun yang didaftarkan secara mandiri akan mendapatkan akses sebagai peminjam.
                    </p>

                    <button type="submit" class="ds-auth-submit">
                        Buat akun
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

                <p class="ds-auth-foot">
                    Sudah memiliki akun?
                    <a class="ds-auth-link" href="{{ route('login') }}">Masuk sekarang</a>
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
                    <h2 class="ds-auth-aside-title">Pinjam alat sekolah tanpa antre di ruang inventaris.</h2>

                    <ul class="ds-auth-facts">
                        <li>Lihat stok dan kondisi alat sebelum mengajukan.</li>
                        <li>Ajukan peminjaman dengan foto kondisi alat.</li>
                        <li>Ikuti status persetujuan dan pengembalian.</li>
                    </ul>
                </div>

                <p class="ds-auth-aside-foot">Pendaftaran mandiri memberikan akses sebagai peminjam.</p>
            </aside>
        </div>
    </main>
</body>

</html>
