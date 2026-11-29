@extends('layouts.app')

@section('title', 'Kelola Stok')

@section('content')
    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Inventaris</span>
                <h1 class="page-title">Kelola stok</h1>
                <p class="page-sub">
                    Tindak lanjuti alat rusak yang masuk dari proses pengembalian.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('inventaris.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                    Inventaris
                </a>
            </div>
        </div>

        <div class="metric-grid">
            <div class="metric {{ $menunggu > 0 ? 'is-attention' : '' }}">
                <div class="metric-top">
                    <span class="metric-label">Menunggu</span>
                    <span class="metric-icon"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($menunggu) }}</p>
                <p class="metric-meta">Belum ditangani</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Dalam perbaikan</span>
                    <span class="metric-icon"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($dalamPerbaikan) }}</p>
                <p class="metric-meta">Sedang diproses</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Rusak berat</span>
                    <span class="metric-icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($rusakBerat) }}</p>
                <p class="metric-meta">Perlu keputusan</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Selesai</span>
                    <span class="metric-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($selesai) }}</p>
                <p class="metric-meta">{{ number_format($dibuang) }} unit dibuang</p>
            </div>
        </div>

        <section class="card">
            <form action="{{ route('pengelolaan-stok.index') }}" method="GET" class="toolbar">
                <div class="search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <label class="sr-only" for="search">Cari alat</label>
                    <input type="search" id="search" name="search" class="input"
                        value="{{ request('search') }}" placeholder="Cari nama atau kode alat">
                </div>

                <div class="filter-row">
                    <label class="sr-only" for="kondisi">Kondisi awal</label>
                    <select id="kondisi" name="kondisi" class="select" style="width: auto;">
                        <option value="">Semua kondisi</option>
                        <option value="rusak_ringan" @selected(request('kondisi') === 'rusak_ringan')>Rusak ringan</option>
                        <option value="rusak_berat" @selected(request('kondisi') === 'rusak_berat')>Rusak berat</option>
                    </select>

                    <label class="sr-only" for="status">Status penanganan</label>
                    <select id="status" name="status" class="select" style="width: auto;">
                        <option value="">Semua status</option>
                        <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu</option>
                        <option value="dalam_perbaikan" @selected(request('status') === 'dalam_perbaikan')>Dalam perbaikan</option>
                        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                        <option value="dibuang" @selected(request('status') === 'dibuang')>Dibuang</option>
                    </select>

                    <button type="submit" class="btn btn-secondary">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        Terapkan
                    </button>

                    @if(request()->hasAny(['search', 'kondisi', 'status']))
                        <a href="{{ route('pengelolaan-stok.index') }}" class="btn btn-ghost">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-wrap">
                <table class="data-table" style="min-width: 940px;">
                    <thead>
                        <tr>
                            <th>Alat</th>
                            <th>Jumlah</th>
                            <th>Kondisi awal</th>
                            <th>Status</th>
                            <th>Petugas</th>
                            <th>Tanggal</th>
                            <th class="cell-actions">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($pengelolaan as $item)
                            <tr>
                                <td>
                                    <div class="item-cell">
                                        <span class="item-thumb">
                                            @if($item->foto_alat)
                                                <img src="{{ asset($item->foto_alat) }}" alt="" loading="lazy">
                                            @else
                                                <i class="fa-solid fa-box" aria-hidden="true"></i>
                                            @endif
                                        </span>

                                        <span style="min-width: 0;">
                                            <span class="row-title">{{ $item->nama_alat }}</span>
                                            <span class="row-sub">{{ $item->kode_alat }}</span>
                                        </span>
                                    </div>
                                </td>

                                <td class="numeric">{{ number_format($item->jumlah) }} unit</td>

                                <td>@include('partials.status-badge', ['status' => $item->kondisi_awal])</td>
                                <td>@include('partials.status-badge', ['status' => $item->status_penanganan])</td>

                                <td>{{ $item->nama_petugas ?? 'Belum diproses' }}</td>

                                <td class="nowrap">
                                    {{ \Carbon\Carbon::parse($item->created_at)->locale('id')->translatedFormat('d M Y') }}
                                </td>

                                <td class="cell-actions">
                                    <div class="row" style="justify-content: flex-end; gap: 4px;">
                                        @if($item->status_penanganan === 'menunggu')
                                            <form action="{{ route('pengelolaan-stok.mulai-perbaikan', $item->id) }}" method="POST"
                                                data-confirm="Barang akan ditandai sedang diperbaiki. Stok tersedia tidak berubah sampai perbaikan selesai."
                                                data-title="Mulai perbaikan?"
                                                data-action="Ya, mulai">
                                                @csrf

                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                                                    Perbaiki
                                                </button>
                                            </form>

                                            @if($item->kondisi_awal === 'rusak_ringan')
                                                <form action="{{ route('pengelolaan-stok.ubah-rusak-berat', $item->id) }}" method="POST"
                                                    data-confirm="Kondisi akan diubah menjadi rusak berat dan tidak dapat dikembalikan ke rusak ringan."
                                                    data-title="Ubah menjadi rusak berat?"
                                                    data-action="Ya, ubah">
                                                    @csrf

                                                    <button type="submit" class="btn btn-danger-ghost btn-sm">
                                                        Rusak berat
                                                    </button>
                                                </form>
                                            @endif
                                        @elseif($item->status_penanganan === 'dalam_perbaikan')
                                            <form action="{{ route('pengelolaan-stok.selesai-perbaikan', $item->id) }}" method="POST"
                                                data-confirm="Barang akan dikembalikan ke stok tersedia setelah perbaikan selesai."
                                                data-title="Selesaikan perbaikan?"
                                                data-action="Ya, selesai">
                                                @csrf

                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                                    Selesai
                                                </button>
                                            </form>
                                        @else
                                            <span class="small muted">Tidak ada aksi</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="table-empty">
                                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                        <strong>Belum ada penanganan stok</strong>
                                        <span>Alat rusak dari pengembalian akan muncul di sini.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $pengelolaan->links('partials.pagination') }}
        </section>
    </div>
@endsection
