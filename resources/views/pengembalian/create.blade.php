@extends('layouts.app')

@section('title', 'Catat Pengembalian')

@section('content')
    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Pengembalian</span>
                <h1 class="page-title">Catat pengembalian</h1>
                <p class="page-sub">
                    Periksa jumlah dan kondisi setiap alat sebelum menyimpan pengembalian.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('peminjaman.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Kembali
                </a>
            </div>
        </div>

        @if($errors->any())
            <div class="flash flash-error" role="alert">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <section class="card">
            <div class="card-body">
                <div class="grid grid-3">
                    <div>
                        <span class="hint">Kode peminjaman</span>
                        <p style="font-weight: 700;">{{ $peminjaman->kode_peminjaman }}</p>
                    </div>

                    <div>
                        <span class="hint">Peminjam</span>
                        <p style="font-weight: 700;">{{ $peminjaman->nama_peminjam }}</p>
                    </div>

                    <div>
                        <span class="hint">Tenggat kembali</span>
                        <p style="font-weight: 700;">
                            {{ \Carbon\Carbon::parse($peminjaman->tanggal_kembali_rencana)->locale('id')->translatedFormat('d M Y') }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <form action="{{ route('peminjaman.pengembalian.store', $peminjaman->id) }}" method="POST">
            @csrf

            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Data pengembalian</h2>
                            <p class="card-sub">Tanggal dan catatan transaksi</p>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="form-grid">
                            <div class="field @error('tanggal_pengembalian') has-error @enderror">
                                <label for="tanggal_pengembalian">Tanggal pengembalian <span class="req">*</span></label>
                                <input type="date" id="tanggal_pengembalian" name="tanggal_pengembalian" class="input"
                                    value="{{ old('tanggal_pengembalian', now()->format('Y-m-d')) }}" required>
                                @error('tanggal_pengembalian')
                                    <span class="error-text">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="field @error('catatan') has-error @enderror">
                                <label for="catatan">Catatan transaksi</label>
                                <input type="text" id="catatan" name="catatan" class="input"
                                    value="{{ old('catatan') }}" placeholder="Opsional">
                                @error('catatan')
                                    <span class="error-text">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Rincian alat</h2>
                            <p class="card-sub">Isi jumlah yang dikembalikan dan kondisi akhir alat. Denda dihitung otomatis dari keterlambatan.</p>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="data-table" style="min-width: 1040px;">
                            <thead>
                                <tr>
                                    <th>Alat</th>
                                    <th>Dipinjam</th>
                                    <th>Sisa</th>
                                    <th>Kembali sekarang</th>
                                    <th>Kondisi</th>
                                    <th>Terlambat</th>
                                    <th>Denda otomatis</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach($detailAlat as $item)
                                    @php
                                        $key = $item->detail_id;
                                    @endphp

                                    <tr>
                                        <td>
                                            <span class="row-title">{{ $item->nama_alat }}</span>
                                            <span class="row-sub">{{ $item->kode_alat }}</span>
                                        </td>

                                        <td class="numeric">{{ number_format($item->jumlah_pinjam) }}</td>
                                        <td class="numeric">{{ number_format($item->sisa) }}</td>

                                        <td style="min-width: 120px;">
                                            <label class="sr-only" for="detail_{{ $key }}_jumlah">
                                                Jumlah kembali {{ $item->nama_alat }}
                                            </label>
                                            <input type="number"
                                                id="detail_{{ $key }}_jumlah"
                                                name="detail[{{ $key }}][jumlah]"
                                                class="input"
                                                value="{{ old("detail.{$key}.jumlah", $item->sisa) }}"
                                                min="0"
                                                max="{{ $item->sisa }}"
                                                data-jumlah-dikembalikan
                                                style="min-height: 36px; padding: 6px 10px;">
                                            <span class="hint">Maks. {{ number_format($item->sisa) }} unit</span>
                                        </td>

                                        <td style="min-width: 150px;">
                                            <label class="sr-only" for="detail_{{ $key }}_kondisi">
                                                Kondisi {{ $item->nama_alat }}
                                            </label>
                                            <select id="detail_{{ $key }}_kondisi" name="detail[{{ $key }}][kondisi]"
                                                class="select" style="min-height: 36px; padding: 6px 30px 6px 10px;">
                                                <option value="baik" @selected(old("detail.{$key}.kondisi", 'baik') === 'baik')>Baik</option>
                                                <option value="rusak_ringan" @selected(old("detail.{$key}.kondisi") === 'rusak_ringan')>Rusak ringan</option>
                                                <option value="rusak_berat" @selected(old("detail.{$key}.kondisi") === 'rusak_berat')>Rusak berat</option>
                                            </select>
                                        </td>

                                        <td class="numeric">
                                            @if($hariTerlambat > 0)
                                                {{ $hariTerlambat }} hari
                                            @else
                                                <span class="muted">Tepat waktu</span>
                                            @endif
                                        </td>

                                        <td class="numeric" style="min-width: 140px;">
                                            <span style="font-weight: 700;"
                                                data-denda-otomatis
                                                data-hari-terlambat="{{ $hariTerlambat }}"
                                                data-tarif="{{ $tarif }}">Rp {{ number_format($hariTerlambat * $tarif * $item->sisa, 0, ',', '.') }}</span>
                                            <span class="row-sub">Rp {{ number_format($tarif, 0, ',', '.') }} / hari / unit</span>
                                        </td>

                                        <td style="min-width: 160px;">
                                            <label class="sr-only" for="detail_{{ $key }}_catatan">
                                                Catatan {{ $item->nama_alat }}
                                            </label>
                                            <input type="text"
                                                id="detail_{{ $key }}_catatan"
                                                name="detail[{{ $key }}][catatan]"
                                                class="input"
                                                value="{{ old("detail.{$key}.catatan") }}"
                                                placeholder="Opsional"
                                                style="min-height: 36px; padding: 6px 10px;">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>

                            <tfoot>
                                <tr>
                                    <td colspan="6" style="text-align: right; font-weight: 700;">Total denda otomatis</td>
                                    <td class="numeric" style="font-weight: 700;">
                                        <span data-total-denda-otomatis>Rp {{ number_format($hariTerlambat * $tarif * $detailAlat->sum('sisa'), 0, ',', '.') }}</span>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="card-foot" style="justify-content: space-between;">
                        <span class="small muted">
                            Alat kondisi baik kembali ke stok tersedia. Kondisi rusak masuk antrean perbaikan.
                        </span>

                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            Simpan pengembalian
                        </button>
                    </div>
                </section>
            </div>
        </form>

        <script>
            (() => {
                const formatRupiah = (nilai) => 'Rp ' + Math.round(nilai).toLocaleString('id-ID');

                const hitungUlangDenda = () => {
                    let total = 0;

                    document.querySelectorAll('[data-denda-otomatis]').forEach((sel) => {
                        const baris = sel.closest('tr');
                        const input = baris ? baris.querySelector('[data-jumlah-dikembalikan]') : null;
                        const jumlah = Math.max(0, parseInt(input ? input.value : '0', 10) || 0);
                        const hariTerlambat = parseInt(sel.dataset.hariTerlambat, 10) || 0;
                        const tarif = parseInt(sel.dataset.tarif, 10) || 0;
                        const denda = hariTerlambat * tarif * jumlah;

                        sel.textContent = formatRupiah(denda);

                        total += denda;
                    });

                    const totalEl = document.querySelector('[data-total-denda-otomatis]');

                    if (totalEl) {
                        totalEl.textContent = formatRupiah(total);
                    }
                };

                document.querySelectorAll('[data-jumlah-dikembalikan]').forEach((input) => {
                    input.addEventListener('input', hitungUlangDenda);
                    input.addEventListener('change', hitungUlangDenda);
                });

                hitungUlangDenda();
            })();
        </script>
    </div>
@endsection
