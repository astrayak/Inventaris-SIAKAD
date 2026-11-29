@extends('layouts.app')

@section('title', isset($alat) ? 'Edit Alat' : 'Tambah Alat')

@section('content')
    @php
        $isEdit = isset($alat);
        $action = $isEdit ? route('inventaris.update', $alat->id) : route('inventaris.store');
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Inventaris</span>
                <h1 class="page-title">{{ $isEdit ? 'Edit alat' : 'Tambah alat' }}</h1>
                <p class="page-sub">
                    {{ $isEdit
                        ? 'Perbarui data alat. Perubahan stok total akan menyesuaikan stok tersedia.'
                        : 'Lengkapi data alat baru untuk dimasukkan ke inventaris sekolah.' }}
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('inventaris.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Kembali
                </a>
            </div>
        </div>

        <form action="{{ $action }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-main">
                <div class="stack">
                    <section class="card">
                        <div class="card-head">
                            <div>
                                <h2 class="card-title">Identitas alat</h2>
                                <p class="card-sub">Data utama yang tampil pada daftar inventaris</p>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="form-grid">
                                <div class="field @error('kode_alat') has-error @enderror">
                                    <label for="kode_alat">Kode alat <span class="req">*</span></label>
                                    <input type="text" id="kode_alat" name="kode_alat" class="input"
                                        value="{{ old('kode_alat', $alat->kode_alat ?? '') }}"
                                        placeholder="Contoh: INV-001" required>
                                    @error('kode_alat')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field @error('nama_alat') has-error @enderror">
                                    <label for="nama_alat">Nama alat <span class="req">*</span></label>
                                    <input type="text" id="nama_alat" name="nama_alat" class="input"
                                        value="{{ old('nama_alat', $alat->nama_alat ?? '') }}"
                                        placeholder="Contoh: Proyektor Epson" required>
                                    @error('nama_alat')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field @error('kategori_id') has-error @enderror">
                                    <label for="kategori_id">Kategori <span class="req">*</span></label>
                                    <select id="kategori_id" name="kategori_id" class="select" required>
                                        <option value="">Pilih kategori</option>
                                        @foreach($kategori as $item)
                                            <option value="{{ $item->id }}" @selected((string) old('kategori_id', $alat->kategori_id ?? '') === (string) $item->id)>
                                                {{ $item->nama_kategori }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('kategori_id')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field @error('merk') has-error @enderror">
                                    <label for="merk">Merek</label>
                                    <input type="text" id="merk" name="merk" class="input"
                                        value="{{ old('merk', $alat->merk ?? '') }}"
                                        placeholder="Contoh: Epson">
                                    @error('merk')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field @error('lokasi') has-error @enderror">
                                    <label for="lokasi">Lokasi penyimpanan</label>
                                    <input type="text" id="lokasi" name="lokasi" class="input"
                                        value="{{ old('lokasi', $alat->lokasi ?? '') }}"
                                        placeholder="Contoh: Ruang multimedia">
                                    @error('lokasi')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field @error('kondisi') has-error @enderror">
                                    <label for="kondisi">Kondisi <span class="req">*</span></label>
                                    <select id="kondisi" name="kondisi" class="select" required>
                                        <option value="baik" @selected(old('kondisi', $alat->kondisi ?? 'baik') === 'baik')>Baik</option>
                                        <option value="rusak_ringan" @selected(old('kondisi', $alat->kondisi ?? '') === 'rusak_ringan')>Rusak ringan</option>
                                        <option value="rusak_berat" @selected(old('kondisi', $alat->kondisi ?? '') === 'rusak_berat')>Rusak berat</option>
                                    </select>
                                    @error('kondisi')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field is-wide @error('spesifikasi') has-error @enderror">
                                    <label for="spesifikasi">Spesifikasi</label>
                                    <textarea id="spesifikasi" name="spesifikasi" class="textarea" rows="3"
                                        placeholder="Contoh: 3LCD, 3300 lumen, HDMI">{{ old('spesifikasi', $alat->spesifikasi ?? '') }}</textarea>
                                    @error('spesifikasi')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-head">
                            <div>
                                <h2 class="card-title">Stok dan keterangan</h2>
                                <p class="card-sub">Jumlah unit yang tersedia dan catatan tambahan</p>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="form-grid">
                                <div class="field @error('stok_total') has-error @enderror">
                                    <label for="stok_total">Stok total <span class="req">*</span></label>
                                    <input type="number" id="stok_total" name="stok_total" class="input"
                                        value="{{ old('stok_total', $alat->stok_total ?? 0) }}" min="0" required>
                                    <span class="hint">
                                        @if($isEdit)
                                            Stok tersedia saat ini {{ number_format($alat->stok_tersedia) }} unit.
                                        @else
                                            Stok tersedia akan mengikuti jumlah ini.
                                        @endif
                                    </span>
                                    @error('stok_total')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="field is-wide @error('keterangan') has-error @enderror">
                                    <label for="keterangan">Keterangan</label>
                                    <textarea id="keterangan" name="keterangan" class="textarea" rows="3"
                                        placeholder="Catatan kondisi atau informasi lain">{{ old('keterangan', $alat->keterangan ?? '') }}</textarea>
                                    @error('keterangan')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="stack">
                    <section class="card">
                        <div class="card-head">
                            <div>
                                <h2 class="card-title">Foto alat</h2>
                                <p class="card-sub">Opsional, maksimal 2 MB</p>
                            </div>
                        </div>

                        <div class="card-body">
                            @if($isEdit && $alat->foto_alat)
                                <div style="margin-bottom: 14px;">
                                    <img src="{{ asset($alat->foto_alat) }}" alt="Foto {{ $alat->nama_alat }}"
                                        style="width: 100%; max-height: 200px; object-fit: cover; border-radius: var(--radius); border: 1px solid var(--line);">
                                </div>
                            @endif

                            <div class="field @error('foto_alat') has-error @enderror">
                                <label for="foto_alat">Pilih gambar</label>
                                <input type="file" id="foto_alat" name="foto_alat" class="input"
                                    accept="image/jpeg,image/png,image/webp" style="padding: 8px 10px;">
                                <span class="hint">JPG, PNG, atau WEBP.</span>
                                @error('foto_alat')
                                    <span class="error-text">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-body">
                            <div class="form-actions" style="padding-top: 0; border-top: 0; flex-direction: column; align-items: stretch;">
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                    {{ $isEdit ? 'Simpan perubahan' : 'Simpan alat' }}
                                </button>

                                <a href="{{ route('inventaris.index') }}" class="btn btn-ghost btn-block">
                                    Batal
                                </a>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </form>
    </div>
@endsection
