@php
    $namaSekolah = $sekolah->nama_sekolah ?? 'Inventaris Sekolah';
    $namaAplikasi = $sekolah->nama_aplikasi ?? 'Sistem Inventaris';
@endphp

<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar | {{ $namaSekolah }}</title>

    <link rel="icon" href="{{ asset('image/logoi.svg') }}" type="image/svg+xml">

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

<body class="auth-body">
    <main class="auth-shell">
        <aside class="auth-aside">
            <div class="auth-brand">
                <x-logo :size="44" />

                <div>
                    <strong>{{ $namaSekolah }}</strong>
                    <span>{{ $namaAplikasi }}</span>
                </div>
            </div>

            <div class="auth-pitch">
                <h2>Pinjam alat sekolah tanpa antre di ruang inventaris.</h2>
                <p>
                    Daftar sebagai peminjam untuk melihat ketersediaan alat, mengajukan
                    peminjaman, dan memantau status pengajuan Anda.
                </p>

                <div class="auth-facts">
                    <div class="auth-fact">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>Lihat stok dan kondisi alat sebelum mengajukan.</span>
                    </div>
                    <div class="auth-fact">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>Ajukan peminjaman dengan foto kondisi alat.</span>
                    </div>
                    <div class="auth-fact">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>Ikuti status persetujuan dan pengembalian.</span>
                    </div>
                </div>
            </div>

            <p class="auth-foot-note">Pendaftaran mandiri memberikan akses sebagai peminjam.</p>
        </aside>

        <section class="auth-panel">
            <div class="auth-head">
                <h1>Buat akun peminjam</h1>
                <p>Isi data berikut untuk mulai mengajukan peminjaman.</p>
            </div>

            @if($errors->any())
                <div class="flash flash-error" role="alert" style="margin-bottom: 16px;">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('register.process') }}" method="POST" class="auth-form">
                @csrf

                <div class="field @error('name') has-error @enderror">
                    <label for="name">Nama lengkap</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        class="input"
                        placeholder="Masukkan nama lengkap"
                        autocomplete="name"
                        required
                        autofocus>

                    @error('name')
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field @error('email') has-error @enderror">
                    <label for="email">Alamat email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="input"
                        placeholder="nama@sekolah.sch.id"
                        autocomplete="email"
                        required>

                    @error('email')
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field @error('password') has-error @enderror">
                    <div class="row-between">
                        <label for="password">Password</label>
                        <span class="hint" id="capsWarning" hidden>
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
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field @error('password_confirmation') has-error @enderror">
                    <label for="password_confirmation">Konfirmasi password</label>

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
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <p class="hint">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    Akun yang didaftarkan secara mandiri akan mendapatkan akses sebagai peminjam.
                </p>

                <button type="submit" class="btn btn-primary btn-block auth-submit">
                    Buat akun
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            <p class="auth-switch">
                Sudah memiliki akun?
                <a href="{{ route('login') }}">Masuk sekarang</a>
            </p>

            <p class="auth-copy">&copy; {{ date('Y') }} {{ $namaSekolah }}</p>
        </section>
    </main>
</body>

</html>
