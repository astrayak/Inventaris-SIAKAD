@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    @php
        $logoSekolah = $pengaturan->logo ? asset('storage/' . $pengaturan->logo) : asset('image/logoi.svg');
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Administrasi</span>
                <h1 class="page-title">Pengaturan</h1>
                <p class="page-sub">
                    Atur identitas sekolah dan preferensi tampilan yang digunakan
                    seluruh pengguna.
                </p>
            </div>
        </div>

        <div class="grid grid-main">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Identitas sekolah</h2>
                        <p class="card-sub">Tampil pada judul halaman, sidebar, dan halaman masuk</p>
                    </div>
                </div>

                <form action="{{ route('pengaturan.update') }}" method="POST" enctype="multipart/form-data" class="card-body">
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="warna_tema" value="{{ $pengaturan->warna_tema ?: '#1746c5' }}">

                    <div class="form-grid">
                        <div class="field @error('nama_sekolah') has-error @enderror">
                            <label for="nama_sekolah">Nama sekolah <span class="req">*</span></label>
                            <input type="text" id="nama_sekolah" name="nama_sekolah" class="input"
                                value="{{ old('nama_sekolah', $pengaturan->nama_sekolah) }}" required>
                            @error('nama_sekolah')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('nama_aplikasi') has-error @enderror">
                            <label for="nama_aplikasi">Nama aplikasi <span class="req">*</span></label>
                            <input type="text" id="nama_aplikasi" name="nama_aplikasi" class="input"
                                value="{{ old('nama_aplikasi', $pengaturan->nama_aplikasi) }}" required>
                            @error('nama_aplikasi')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('email') has-error @enderror">
                            <label for="email">Email sekolah</label>
                            <input type="email" id="email" name="email" class="input"
                                value="{{ old('email', $pengaturan->email) }}" placeholder="admin@sekolah.sch.id">
                            @error('email')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('telepon') has-error @enderror">
                            <label for="telepon">Telepon</label>
                            <input type="text" id="telepon" name="telepon" class="input"
                                value="{{ old('telepon', $pengaturan->telepon) }}" placeholder="021 1234567">
                            @error('telepon')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('website') has-error @enderror">
                            <label for="website">Website</label>
                            <input type="text" id="website" name="website" class="input"
                                value="{{ old('website', $pengaturan->website) }}" placeholder="https://sekolah.sch.id">
                            @error('website')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('alamat') has-error @enderror">
                            <label for="alamat">Alamat</label>
                            <input type="text" id="alamat" name="alamat" class="input"
                                value="{{ old('alamat', $pengaturan->alamat) }}" placeholder="Jalan dan kota">
                            @error('alamat')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('denda_per_hari') has-error @enderror">
                            <label for="denda_per_hari">Denda keterlambatan per hari (Rp) <span class="req">*</span></label>
                            <input type="number" id="denda_per_hari" name="denda_per_hari" class="input"
                                value="{{ old('denda_per_hari', $pengaturan->denda_per_hari ?? 1000) }}"
                                min="0" max="1000000" required>
                            <span class="hint">Dipakai untuk menghitung denda otomatis saat pengembalian melewati tenggat: hari terlambat × tarif × jumlah unit.</span>
                            @error('denda_per_hari')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field is-wide @error('deskripsi') has-error @enderror">
                            <label for="deskripsi">Deskripsi singkat</label>
                            <textarea id="deskripsi" name="deskripsi" class="textarea" rows="3"
                                placeholder="Keterangan singkat mengenai sistem inventaris sekolah">{{ old('deskripsi', $pengaturan->deskripsi) }}</textarea>
                            @error('deskripsi')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field is-wide @error('logo') has-error @enderror">
                            <label for="logo">Logo sekolah</label>

                            <div class="row" style="align-items: flex-start; gap: 16px; flex-wrap: wrap;">
                                <div class="logo-preview">
                                    <img src="{{ $logoSekolah }}" alt="Pratinjau logo sekolah">
                                </div>

                                <div class="stack" style="gap: 6px; flex: 1 1 240px;">
                                    <input type="file" id="logo" name="logo"
                                        accept="image/jpeg,image/png,image/webp" class="input" style="padding: 8px 10px;">
                                    <span class="hint">JPG, PNG, atau WEBP. Maksimal 2 MB.</span>
                                    <span class="hint">Logo aplikasi pada sidebar menggunakan lambang resmi sistem.</span>
                                </div>
                            </div>

                            @error('logo')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('dashboard') }}" class="btn btn-ghost">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            Simpan pengaturan
                        </button>
                    </div>
                </form>
            </section>

            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Tampilan</h2>
                            <p class="card-sub">Preferensi tersimpan di perangkat ini</p>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="setting-row">
                            <div class="setting-copy">
                                <strong>Mode warna</strong>
                                <span>Pilih tema terang atau gelap.</span>
                            </div>

                            <div class="segmented" role="group" aria-label="Mode warna">
                                <button type="button" data-theme-option="light" aria-pressed="false">
                                    <i class="fa-solid fa-sun" aria-hidden="true"></i>
                                    Terang
                                </button>
                                <button type="button" data-theme-option="dark" aria-pressed="false">
                                    <i class="fa-solid fa-moon" aria-hidden="true"></i>
                                    Gelap
                                </button>
                            </div>
                        </div>

                        <div class="setting-row">
                            <div class="setting-copy">
                                <strong>Ukuran teks</strong>
                                <span>Perbesar teks hingga 120 persen.</span>
                            </div>

                            <div class="row" style="gap: 6px;">
                                <button type="button" class="icon-btn" id="fontDecrease" aria-label="Perkecil ukuran teks">
                                    <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                </button>
                                <span class="badge no-dot numeric" id="fontSizeLabel" style="min-width: 52px; justify-content: center;">100%</span>
                                <button type="button" class="icon-btn" id="fontIncrease" aria-label="Perbesar ukuran teks">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="setting-row">
                            <div class="setting-copy" style="width: 100%;">
                                <strong>Skala teks</strong>
                                <span>Geser untuk menyesuaikan ukuran teks.</span>

                                <input type="range" id="fontSizeSlider" class="range" min="85" max="120" step="5" value="100"
                                    aria-label="Skala ukuran teks" style="margin-top: 10px;">

                                <div class="row-between" style="margin-top: 8px;">
                                    <span class="hint">85%</span>
                                    <button type="button" class="btn btn-ghost btn-sm" id="fontReset">Kembalikan</button>
                                    <span class="hint">120%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Catatan</h2>
                    </div>

                    <div class="card-body">
                        <p class="small muted">
                            Identitas sekolah digunakan pada halaman masuk, judul tab, dan
                            keterangan di bagian bawah halaman. Perubahan langsung terlihat
                            setelah disimpan.
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
