@extends('layouts.app')

@section('title', 'Peminjaman')

@section('content')
    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Transaksi</span>
                <h1 class="page-title">Kelola peminjaman</h1>
                <p class="page-sub">
                    Tinjau pengajuan, setujui peminjaman yang memenuhi syarat, atau
                    tolak dengan alasan yang jelas.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('pengembalian.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    Pengembalian
                </a>
            </div>
        </div>

        @if($menunggu > 0)
            <div class="notice">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                <div>
                    <strong>{{ number_format($menunggu) }} pengajuan menunggu persetujuan.</strong>
                    <span class="muted">Periksa ketersediaan stok sebelum menyetujui.</span>
                </div>
            </div>
        @endif

        <div class="metric-grid">
            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Total</span>
                    <span class="metric-icon"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalPeminjaman) }}</p>
                <p class="metric-meta">Seluruh transaksi</p>
            </div>

            <div class="metric {{ $menunggu > 0 ? 'is-attention' : '' }}">
                <div class="metric-top">
                    <span class="metric-label">Menunggu</span>
                    <span class="metric-icon"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($menunggu) }}</p>
                <p class="metric-meta">Perlu keputusan</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Dipinjam</span>
                    <span class="metric-icon"><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($dipinjam) }}</p>
                <p class="metric-meta">Belum dikembalikan</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Selesai</span>
                    <span class="metric-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($selesai) }}</p>
                <p class="metric-meta">Sudah dikembalikan</p>
            </div>
        </div>

        <section class="card">
            <form action="{{ route('peminjaman.index') }}" method="GET" class="toolbar">
                <div class="search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <label class="sr-only" for="search">Cari peminjaman</label>
                    <input type="search" id="search" name="search" class="input"
                        value="{{ request('search') }}" placeholder="Cari kode, peminjam, atau alat">
                </div>

                <div class="filter-row">
                    <label class="sr-only" for="status">Status</label>
                    <select id="status" name="status" class="select" style="width: auto;">
                        <option value="">Semua status</option>
                        <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu</option>
                        <option value="disetujui" @selected(request('status') === 'disetujui')>Disetujui</option>
                        <option value="dipinjam" @selected(request('status') === 'dipinjam')>Dipinjam</option>
                        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                        <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
                        <option value="dibatalkan" @selected(request('status') === 'dibatalkan')>Dibatalkan</option>
                    </select>

                    <button type="submit" class="btn btn-secondary">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        Terapkan
                    </button>

                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('peminjaman.index') }}" class="btn btn-ghost">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-wrap">
                <table class="data-table" style="min-width: 900px;">
                    <thead>
                        <tr>
                            <th>Peminjaman</th>
                            <th>Peminjam</th>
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

                                <td>{{ $item->nama_peminjam ?? 'Pengguna dihapus' }}</td>

                                <td style="max-width: 240px;">
                                    <span class="small" title="{{ $item->nama_alat }}">
                                        {{ \Illuminate\Support\Str::limit($item->nama_alat ?? 'Belum ada alat', 60) }}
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

                                <td>
                                    @include('partials.status-badge', ['status' => $item->status])

                                    @if($item->status === 'ditolak' && $item->alasan_penolakan)
                                        <span class="row-sub" title="{{ $item->alasan_penolakan }}">
                                            {{ \Illuminate\Support\Str::limit($item->alasan_penolakan, 34) }}
                                        </span>
                                    @endif
                                </td>

                                <td class="cell-actions">
                                    <div class="row" style="justify-content: flex-end; gap: 4px;">
                                        @if($item->status === 'menunggu')
                                            <form action="{{ route('peminjaman.setujui', $item->id) }}" method="POST"
                                                data-confirm="Stok alat akan langsung dikurangi setelah disetujui."
                                                data-title="Setujui {{ $item->kode_peminjaman }}?"
                                                data-action="Ya, setujui">
                                                @csrf

                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                                    Setujui
                                                </button>
                                            </form>

                                            <button type="button" class="btn btn-danger-ghost btn-sm"
                                                data-tolak
                                                data-action="{{ route('peminjaman.tolak', $item->id) }}"
                                                data-kode="{{ $item->kode_peminjaman }}">
                                                Tolak
                                            </button>
                                        @elseif(in_array($item->status, ['disetujui', 'dipinjam'], true))
                                            <a href="{{ route('peminjaman.pengembalian', $item->id) }}" class="btn btn-secondary btn-sm">
                                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                                                Kembalikan
                                            </a>
                                        @else
                                            <span class="small muted">Tidak ada aksi</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="table-empty">
                                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                        <strong>Belum ada peminjaman</strong>
                                        <span>Pengajuan dari peminjam akan muncul di sini.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $peminjaman->links('partials.pagination') }}
        </section>
    </div>

    {{-- Modal penolakan --}}
    <div class="modal" id="tolakModal" role="dialog" aria-modal="true"
        aria-labelledby="tolakTitle" aria-describedby="tolakText" aria-hidden="true">
        <div class="modal-panel">
            <form action="" method="POST" id="tolakForm">
                @csrf

                <div class="modal-head">
                    <div>
                        <h2 class="modal-title" id="tolakTitle">Tolak pengajuan</h2>
                        <p class="modal-sub" id="tolakText">
                            Berikan alasan agar peminjam memahami keputusan petugas.
                        </p>
                    </div>

                    <button type="button" class="modal-close" data-modal-close aria-label="Tutup dialog">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="modal-body">
                    <div class="field">
                        <label for="alasan_penolakan">Alasan penolakan <span class="req">*</span></label>
                        <textarea id="alasan_penolakan" name="alasan_penolakan" class="textarea" rows="4"
                            maxlength="500" placeholder="Contoh: alat sedang digunakan untuk kegiatan sekolah" required></textarea>
                        <span class="hint">Maksimal 500 karakter.</span>
                    </div>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger">Tolak pengajuan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modal = document.getElementById('tolakModal');
            var form = document.getElementById('tolakForm');

            document.querySelectorAll('[data-tolak]').forEach(function (button) {
                button.addEventListener('click', function () {
                    form.action = button.dataset.action;
                    document.getElementById('alasan_penolakan').value = '';

                    modal.classList.add('is-open');
                    modal.setAttribute('aria-hidden', 'false');
                    document.body.style.overflow = 'hidden';

                    window.setTimeout(function () {
                        document.getElementById('alasan_penolakan').focus();
                    }, 60);
                });
            });
        });
    </script>
@endpush
