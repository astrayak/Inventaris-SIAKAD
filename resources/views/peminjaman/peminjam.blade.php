@extends('layouts.app')

@section('title', 'Peminjaman Alat')

@section('content')
    @php
        $jumlahMenunggu = $peminjaman->where('status', 'menunggu')->count();
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Peminjaman</span>
                <h1 class="page-title">Peminjaman alat</h1>
                <p class="page-sub">
                    Pilih alat yang tersedia, tentukan jumlah dan tanggal pemakaian,
                    lalu kirim pengajuan untuk disetujui petugas.
                </p>
            </div>

            <div class="page-actions">
                <button type="button" class="btn btn-secondary" id="openPeminjamQRScan">
                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                    Scan QR alat
                </button>

                <a href="{{ route('riwayat.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                    Riwayat saya
                </a>

                <a href="#form-peminjaman" class="btn btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Ajukan sekarang
                </a>
            </div>
        </div>

        @if($jumlahMenunggu > 0)
            <div class="notice">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <div>
                    <strong>{{ number_format($jumlahMenunggu) }} pengajuan menunggu persetujuan.</strong>
                    <span class="muted">Anda masih dapat membatalkan pengajuan selama statusnya menunggu.</span>
                </div>
            </div>
        @endif

        <div class="grid grid-main">
            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Katalog alat tersedia</h2>
                            <p class="card-sub">{{ number_format($alat->count()) }} jenis alat dapat diajukan</p>
                        </div>

                        <div class="search" style="max-width: 260px; flex: 1 1 180px;">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <label class="sr-only" for="catalogSearch">Cari alat</label>
                            <input type="search" id="catalogSearch" class="input" placeholder="Cari alat">
                        </div>
                    </div>

                    @if($alat->isEmpty())
                        <div class="empty">
                            <span class="empty-icon"><i class="fa-solid fa-box-open" aria-hidden="true"></i></span>
                            <strong class="empty-title">Belum ada alat tersedia</strong>
                            <span class="empty-text">
                                Semua alat sedang dipinjam atau belum ditambahkan ke inventaris.
                            </span>
                        </div>
                    @else
                        <div class="card-body">
                            <div class="grid grid-3" id="catalogGrid">
                                @foreach($alat as $item)
                                    <article class="card" data-catalog-item
                                        data-search="{{ strtolower($item->nama_alat . ' ' . $item->kode_alat . ' ' . $item->merk) }}"
                                        style="box-shadow: none;">
                                        <div style="height: 104px; background: var(--surface-3); overflow: hidden;">
                                            @if($item->foto_alat)
                                                <img src="{{ asset($item->foto_alat) }}" alt=""
                                                    loading="lazy"
                                                    style="width: 100%; height: 100%; object-fit: cover;">
                                            @else
                                                <div style="display: grid; place-items: center; height: 100%; color: var(--muted);">
                                                    <i class="fa-solid fa-box" aria-hidden="true" style="font-size: 22px;"></i>
                                                </div>
                                            @endif
                                        </div>

                                        <div style="padding: 12px 14px 14px;">
                                            <div class="row-between" style="align-items: flex-start; gap: 8px;">
                                                <div style="min-width: 0;">
                                                    <h3 style="font-size: 0.8438rem; font-weight: 700; line-height: 1.35;">
                                                        {{ $item->nama_alat }}
                                                    </h3>
                                                    <span class="row-sub">{{ $item->kode_alat }}</span>
                                                </div>

                                                @include('partials.status-badge', ['status' => $item->kondisi])
                                            </div>

                                            <p class="small muted" style="margin-top: 8px; min-height: 34px;">
                                                {{ \Illuminate\Support\Str::limit($item->spesifikasi ?: 'Spesifikasi belum diisi.', 64) }}
                                            </p>

                                            <div class="row-between" style="margin-top: 10px;">
                                                <span class="small">
                                                    <strong class="numeric">{{ number_format($item->stok_tersedia) }}</strong>
                                                    <span class="muted">tersedia</span>
                                                </span>

                                                <button type="button" class="btn btn-secondary btn-sm"
                                                    data-pilih-alat="{{ $item->id }}"
                                                    data-stok="{{ $item->stok_tersedia }}"
                                                    data-nama="{{ $item->nama_alat }}">
                                                    Pilih
                                                </button>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            <div class="empty" id="catalogEmpty" hidden>
                                <span class="empty-icon"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                                <strong class="empty-title">Alat tidak ditemukan</strong>
                                <span class="empty-text">Coba kata kunci lain atau ajukan alat yang tersedia.</span>
                            </div>
                        </div>
                    @endif
                </section>

                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Pengajuan saya</h2>
                            <p class="card-sub">Seluruh pengajuan peminjaman Anda</p>
                        </div>

                        <a href="{{ route('riwayat.index') }}" class="link small">Riwayat lengkap</a>
                    </div>

                    <div class="table-wrap">
                        <table class="data-table" style="min-width: 720px;">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Alat</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th class="cell-actions">Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($peminjaman as $item)
                                    <tr>
                                        <td>
                                            <span class="row-title">{{ $item->kode_peminjaman }}</span>
                                            <span class="row-sub">
                                                {{ $item->total_jumlah ? number_format($item->total_jumlah) . ' unit' : 'Tanpa rincian' }}
                                            </span>
                                        </td>

                                        <td style="max-width: 220px;">
                                            <span class="small" title="{{ $item->nama_alat }}">
                                                {{ \Illuminate\Support\Str::limit($item->nama_alat ?? 'Belum ada alat', 48) }}
                                            </span>
                                        </td>

                                        <td class="nowrap">
                                            <span class="row-title" style="font-weight: 500;">
                                                {{ \Carbon\Carbon::parse($item->tanggal_pinjam)->locale('id')->translatedFormat('d M Y') }}
                                            </span>
                                            <span class="row-sub">
                                                Kembali {{ \Carbon\Carbon::parse($item->tanggal_kembali_rencana)->locale('id')->translatedFormat('d M Y') }}
                                            </span>
                                        </td>

                                        <td>@include('partials.status-badge', ['status' => $item->status])</td>

                                        <td class="cell-actions">
                                            <div class="row" style="justify-content: flex-end; gap: 4px;">
                                                <button type="button" class="btn btn-secondary btn-sm"
                                                    data-show-peminjaman-qr="{{ $item->id }}"
                                                    data-kode-peminjaman="{{ $item->kode_peminjaman }}"
                                                    title="Tampilkan kode QR peminjaman">
                                                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                                                    QR
                                                </button>

                                                <div hidden id="qr-source-{{ $item->id }}">
                                                    {!! SimpleSoftwareIO\QrCode\Facades\QrCode::size(180)->margin(1)->generate($item->kode_peminjaman) !!}
                                                </div>

                                                @if($item->status === 'menunggu')
                                                    <form action="{{ route('peminjaman.batalkan', $item->id) }}" method="POST"
                                                        data-confirm="Pengajuan akan dibatalkan dan tidak dapat dilanjutkan kembali."
                                                        data-title="Batalkan {{ $item->kode_peminjaman }}?"
                                                        data-action="Ya, batalkan">
                                                        @csrf

                                                        <button type="submit" class="btn btn-danger-ghost btn-sm">
                                                            Batalkan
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
                                                <strong>Belum ada pengajuan</strong>
                                                <span>Pengajuan pertama Anda akan muncul di sini.</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <section class="card" id="form-peminjaman" style="position: sticky; top: calc(var(--topbar-h) + 16px);">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Form pengajuan</h2>
                        <p class="card-sub">Satu alat per pengajuan</p>
                    </div>
                </div>

                <form action="{{ route('peminjaman.store') }}" method="POST" enctype="multipart/form-data" class="card-body">
                    @csrf

                    <div class="stack" style="gap: 14px;">
                        <div class="field @error('alat_id') has-error @enderror">
                            <div class="row-between" style="gap: 8px;">
                                <label for="alat_id">Alat <span class="req">*</span></label>
                                <button type="button" class="btn btn-ghost btn-sm" data-open-peminjam-qr
                                    style="min-height: 26px; padding: 2px 8px; font-size: 0.75rem;">
                                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                                    Scan QR
                                </button>
                            </div>
                            <select id="alat_id" name="alat_id" class="select" required>
                                <option value="">Pilih alat</option>
                                @foreach($alat as $item)
                                    <option value="{{ $item->id }}"
                                        data-stok="{{ $item->stok_tersedia }}"
                                        data-kode="{{ strtolower($item->kode_alat) }}"
                                        @selected((string) old('alat_id') === (string) $item->id)>
                                        {{ $item->nama_alat }} ({{ $item->stok_tersedia }} tersedia)
                                    </option>
                                @endforeach
                            </select>
                            @error('alat_id')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('jumlah') has-error @enderror">
                            <label for="jumlah">Jumlah <span class="req">*</span></label>
                            <input type="number" id="jumlah" name="jumlah" class="input"
                                value="{{ old('jumlah', 1) }}" min="1" required>
                            <span class="hint" id="stokHint">Pilih alat untuk melihat stok tersedia.</span>
                            @error('jumlah')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('tanggal_pinjam') has-error @enderror">
                            <label for="tanggal_pinjam">Tanggal pinjam <span class="req">*</span></label>
                            <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" class="input"
                                value="{{ old('tanggal_pinjam', now()->format('Y-m-d')) }}"
                                min="{{ now()->format('Y-m-d') }}" required>
                            @error('tanggal_pinjam')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('tanggal_kembali_rencana') has-error @enderror">
                            <label for="tanggal_kembali_rencana">Tanggal kembali <span class="req">*</span></label>
                            <input type="date" id="tanggal_kembali_rencana" name="tanggal_kembali_rencana" class="input"
                                value="{{ old('tanggal_kembali_rencana', now()->addDay()->format('Y-m-d')) }}"
                                min="{{ now()->format('Y-m-d') }}" required>
                            @error('tanggal_kembali_rencana')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('catatan') has-error @enderror">
                            <label for="catatan">Catatan</label>
                            <textarea id="catatan" name="catatan" class="textarea" rows="3"
                                placeholder="Keperluan pemakaian atau keterangan lain">{{ old('catatan') }}</textarea>
                            @error('catatan')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field @error('foto_kondisi') has-error @enderror">
                            <label for="foto_kondisi">Foto kondisi alat <span class="req">*</span></label>

                            <div class="row" style="gap: 8px; flex-wrap: wrap;">
                                <button type="button" class="btn btn-secondary btn-sm" id="openLiveCamera">
                                    <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                    Kamera langsung
                                </button>

                                <label for="foto_kondisi" class="btn btn-ghost btn-sm" style="cursor: pointer; margin: 0;">
                                    <i class="fa-regular fa-image" aria-hidden="true"></i>
                                    Pilih file / galeri
                                </label>
                            </div>

                            <input type="file" id="foto_kondisi" name="foto_kondisi" class="input"
                                accept="image/*" capture="environment" required style="padding: 8px 10px;">

                            <div id="fotoPreviewWrap" hidden
                                style="margin-top: 6px; border: 1px solid var(--line); border-radius: var(--radius-sm); overflow: hidden; background: var(--surface-2);">
                                <img id="fotoPreviewImg" src="" alt="Preview foto kondisi alat"
                                    style="display: block; width: 100%; max-height: 180px; object-fit: cover;">
                                <div class="row-between" style="padding: 6px 10px; border-top: 1px solid var(--line); background: var(--surface);">
                                    <span class="small muted" id="fotoPreviewName">Foto siap dikirim</span>
                                    <button type="button" class="btn btn-danger-ghost btn-sm" id="clearFotoBtn"
                                        style="min-height: 26px; padding: 2px 8px;">
                                        Hapus
                                    </button>
                                </div>
                            </div>

                            <span class="hint">Ambil foto dengan kamera langsung atau pilih dari galeri. JPG, PNG, atau WEBP, maksimal 5 MB.</span>
                            @error('foto_kondisi')
                                <span class="error-text">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="notice is-info" style="padding: 10px 12px;">
                            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                            <span class="small">
                                Stok baru berkurang setelah petugas menyetujui pengajuan.
                            </span>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            Kirim pengajuan
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>

    {{-- Modal Kamera Langsung --}}
    <div class="modal" id="liveCameraModal" role="dialog" aria-modal="true" aria-labelledby="liveCameraTitle" aria-hidden="true">
        <div class="modal-panel" style="max-width: 520px;">
            <div class="modal-head">
                <div>
                    <h2 class="modal-title" id="liveCameraTitle">Foto kondisi alat</h2>
                    <p class="modal-sub" id="liveCameraStatus">Arahkan kamera ke kondisi alat, lalu tekan Ambil foto.</p>
                </div>

                <button type="button" class="modal-close" id="liveCameraClose" aria-label="Tutup dialog">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-body">
                <video id="liveCameraVideo" autoplay playsinline
                    style="width: 100%; border-radius: var(--radius); background: #000; aspect-ratio: 4 / 3; object-fit: cover;"></video>
            </div>

            <div class="modal-foot" style="justify-content: space-between;">
                <button type="button" class="btn btn-secondary btn-sm" id="liveCameraSwitch">
                    <i class="fa-solid fa-camera-rotate" aria-hidden="true"></i>
                    Ganti kamera
                </button>

                <button type="button" class="btn btn-primary" id="liveCameraCapture">
                    <i class="fa-solid fa-camera" aria-hidden="true"></i>
                    Ambil foto
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Scan QR Alat --}}
    <div class="modal" id="peminjamQrScanModal" role="dialog" aria-modal="true" aria-labelledby="peminjamQrScanTitle" aria-hidden="true">
        <div class="modal-panel" style="max-width: 520px;">
            <div class="modal-head">
                <div>
                    <h2 class="modal-title" id="peminjamQrScanTitle">Scan QR alat</h2>
                    <p class="modal-sub" id="peminjamQrScanStatus">Arahkan kamera ke kode QR alat.</p>
                </div>

                <button type="button" class="modal-close" id="peminjamQrScanClose" aria-label="Tutup dialog">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-body">
                <video id="peminjamQrScanVideo" autoplay playsinline
                    style="width: 100%; border-radius: var(--radius); background: #000; aspect-ratio: 4 / 3; object-fit: cover;"></video>
                <p class="small muted" style="margin-top: 10px;">
                    Alat akan dipilih otomatis pada form pengajuan setelah kode QR terbaca.
                </p>
            </div>
        </div>
    </div>

    {{-- Modal Kode QR Pengajuan --}}
    <div class="modal" id="peminjamanQrModal" role="dialog" aria-modal="true" aria-labelledby="peminjamanQrTitle" aria-hidden="true">
        <div class="modal-panel" style="max-width: 360px;">
            <div class="modal-head">
                <div>
                    <h2 class="modal-title" id="peminjamanQrTitle">Kode QR peminjaman</h2>
                    <p class="modal-sub" id="peminjamanQrCodeLabel">-</p>
                </div>

                <button type="button" class="modal-close" data-modal-close aria-label="Tutup dialog">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-body" style="display: grid; place-items: center; padding: 24px;">
                <div id="peminjamanQrBody" style="background: #fff; padding: 12px; border-radius: var(--radius-sm); border: 1px solid var(--line);"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var select = document.getElementById('alat_id');
            var jumlah = document.getElementById('jumlah');
            var hint = document.getElementById('stokHint');
            var search = document.getElementById('catalogSearch');
            var grid = document.getElementById('catalogGrid');
            var empty = document.getElementById('catalogEmpty');

            function syncStok() {
                if (!select || !jumlah) {
                    return;
                }

                var option = select.options[select.selectedIndex];
                var stok = option ? Number(option.dataset.stok || 0) : 0;

                if (!select.value) {
                    jumlah.removeAttribute('max');
                    if (hint) {
                        hint.textContent = 'Pilih alat untuk melihat stok tersedia.';
                    }
                    return;
                }

                jumlah.max = String(stok);
                if (hint) {
                    hint.textContent = 'Stok tersedia: ' + stok + ' unit.';
                }

                if (Number(jumlah.value) > stok) {
                    jumlah.value = String(stok || 1);
                }
            }

            select?.addEventListener('change', syncStok);
            syncStok();

            document.querySelectorAll('[data-pilih-alat]').forEach(function (button) {
                button.addEventListener('click', function () {
                    select.value = button.dataset.pilihAlat;
                    select.dispatchEvent(new Event('change'));

                    document.getElementById('form-peminjaman').scrollIntoView({
                        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                        block: 'center'
                    });

                    window.setTimeout(function () {
                        jumlah.focus();
                        jumlah.select();
                    }, 260);
                });
            });

            search?.addEventListener('input', function () {
                var term = search.value.trim().toLowerCase();
                var visible = 0;

                grid.querySelectorAll('[data-catalog-item]').forEach(function (card) {
                    var match = card.dataset.search.indexOf(term) !== -1;
                    card.hidden = !match;
                    if (match) {
                        visible++;
                    }
                });

                if (empty) {
                    empty.hidden = visible !== 0;
                }
            });

            var pinjam = document.getElementById('tanggal_pinjam');
            var kembali = document.getElementById('tanggal_kembali_rencana');

            pinjam?.addEventListener('change', function () {
                if (!kembali.value || kembali.value < pinjam.value) {
                    kembali.value = pinjam.value;
                }
                kembali.min = pinjam.value;
            });
        })();
    </script>
@endpush
