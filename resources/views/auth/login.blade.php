@php
    $namaSekolah = $sekolah->nama_sekolah ?? 'Inventaris Sekolah';
    $namaAplikasi = $sekolah->nama_aplikasi ?? 'Sistem Inventaris';
@endphp

<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | {{ $namaSekolah }}</title>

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
                <h2>Catat setiap alat, dari pengajuan sampai kembali.</h2>
                <p>
                    Kelola inventaris, setujui peminjaman, dan catat pengembalian alat sekolah
                    dalam satu tempat yang rapi.
                </p>

                <div class="auth-facts">
                    <div class="auth-fact">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>Ajukan peminjaman dengan foto kondisi alat.</span>
                    </div>
                    <div class="auth-fact">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>Setujui atau tolak pengajuan dengan alasan yang jelas.</span>
                    </div>
                    <div class="auth-fact">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>Pantau riwayat peminjaman pribadi kapan saja.</span>
                    </div>
                </div>
            </div>

            <p class="auth-foot-note">Gunakan akun sekolah yang terdaftar.</p>
        </aside>

        <section class="auth-panel">
            <div class="auth-head">
                <h1>Masuk ke akun</h1>
                <p>Gunakan email dan password akun sekolah Anda.</p>
            </div>

            @if(session('success'))
                <div class="flash flash-success" role="status" style="margin-bottom: 16px;">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="flash flash-error" role="alert" style="margin-bottom: 16px;">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('login.process') }}" method="POST" class="auth-form">
                @csrf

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
                        required
                        autofocus>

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
                            placeholder="Masukkan password"
                            autocomplete="current-password"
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

                <div class="auth-row">
                    <label class="check">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-block auth-submit">
                    Masuk
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            <p class="auth-switch">
                Belum memiliki akun?
                <a href="{{ route('register') }}">Daftar sebagai peminjam</a>
            </p>

            <p class="auth-copy">&copy; {{ date('Y') }} {{ $namaSekolah }}</p>
        </section>
    </main>
</body>

</html>
