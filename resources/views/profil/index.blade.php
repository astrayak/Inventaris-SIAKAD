@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    @php
        $roleLabel = $pengguna->isAdmin() ? 'Administrator' : ($pengguna->isPetugas() ? 'Petugas' : 'Peminjam');
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Akun</span>
                <h1 class="page-title">Profil saya</h1>
                <p class="page-sub">
                    Perbarui data diri dan foto profil yang digunakan di seluruh sistem.
                </p>
            </div>
        </div>

        <section class="card">
            <div class="profile-hero">
                <x-avatar :user="$pengguna" class="avatar-xl" />

                <div class="profile-hero-main">
                    <h2>{{ $pengguna->name }}</h2>
                    <p>{{ $pengguna->email }}</p>

                    <div class="profile-tags">
                        <span class="badge badge-info no-dot">{{ $roleLabel }}</span>

                        @if($pengguna->no_induk)
                            <span class="badge no-dot">NIP/NIS {{ $pengguna->no_induk }}</span>
                        @endif

                        @if($pengguna->kelas)
                            <span class="badge no-dot">Kelas {{ $pengguna->kelas }}</span>
                        @endif

                        @include('partials.status-badge', ['status' => $pengguna->is_active ? 'aktif' : 'nonaktif'])
                    </div>
                </div>

                <form action="{{ route('profil.foto.update') }}" method="POST" enctype="multipart/form-data" class="stack" style="gap: 8px;">
                    @csrf

                    <label class="btn btn-secondary btn-sm" for="foto_profil" style="margin: 0;">
                        <i class="fa-solid fa-camera" aria-hidden="true"></i>
                        Pilih foto
                    </label>

                    <input
                        type="file"
                        id="foto_profil"
                        name="foto_profil"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        required>

                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-upload" aria-hidden="true"></i>
                        Unggah
                    </button>

                    <span class="hint">JPG, PNG, atau WEBP. Maksimal 2 MB.</span>

                    @error('foto_profil')
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </form>
            </div>
        </section>

        <div class="grid grid-main">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Data diri</h2>
                        <p class="card-sub">Perubahan berlaku setelah disimpan</p>
                    </div>
                </div>

                <form action="{{ route('profil.update') }}" method="POST" class="card-body">
                    @csrf
                    @method('PUT')

                    <div class="form-grid">
                        <div class="field is-wide @error('name') has-error @enderror">
                            <label for="name">Nama lengkap <span class="req">*</span></label>
                            <input type="text" id="name" name="name" class="input"
                                value="{{ old('name', $pengguna->name) }}" autocomplete="name" required>
                            @error('name')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field is-wide @error('email') has-error @enderror">
                            <label for="email">Alamat email <span class="req">*</span></label>
                            <input type="email" id="email" name="email" class="input"
                                value="{{ old('email', $pengguna->email) }}" autocomplete="email" required>
                            @error('email')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('no_induk') has-error @enderror">
                            <label for="no_induk">NIP atau NIS</label>
                            <input type="text" id="no_induk" name="no_induk" class="input"
                                value="{{ old('no_induk', $pengguna->no_induk) }}">
                            @error('no_induk')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('no_hp') has-error @enderror">
                            <label for="no_hp">Nomor HP</label>
                            <input type="text" id="no_hp" name="no_hp" class="input"
                                value="{{ old('no_hp', $pengguna->no_hp) }}" autocomplete="tel">
                            @error('no_hp')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('kelas') has-error @enderror">
                            <label for="kelas">Kelas</label>
                            <input type="text" id="kelas" name="kelas" class="input"
                                value="{{ old('kelas', $pengguna->kelas) }}" placeholder="Contoh: XI IPA 2">
                            @error('kelas')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('jabatan') has-error @enderror">
                            <label for="jabatan">Jabatan</label>
                            <input type="text" id="jabatan" name="jabatan" class="input"
                                value="{{ old('jabatan', $pengguna->jabatan) }}" placeholder="Contoh: Wali kelas">
                            @error('jabatan')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field is-wide @error('alamat') has-error @enderror">
                            <label for="alamat">Alamat</label>
                            <textarea id="alamat" name="alamat" class="textarea" rows="3">{{ old('alamat', $pengguna->alamat) }}</textarea>
                            @error('alamat')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('dashboard') }}" class="btn btn-ghost">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            Simpan perubahan
                        </button>
                    </div>
                </form>
            </section>

            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Informasi akun</h2>
                    </div>

                    <div class="card-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt>Peran</dt>
                                <dd>{{ $roleLabel }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Status</dt>
                                <dd>{{ $pengguna->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Terdaftar</dt>
                                <dd>{{ $pengguna->created_at?->locale('id')->translatedFormat('d M Y') ?? 'Tidak tercatat' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt>Email terverifikasi</dt>
                                <dd>{{ $pengguna->email_verified_at?->locale('id')->translatedFormat('d M Y') ?? 'Belum terverifikasi' }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2 class="card-title">Keamanan</h2>
                    </div>

                    <div class="card-body">
                        <p class="small muted">
                            Perubahan password dilakukan oleh administrator melalui menu
                            pengguna. Hubungi administrator sekolah jika Anda perlu
                            mengganti password.
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
