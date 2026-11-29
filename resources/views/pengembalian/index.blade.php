@extends('layouts.app')

@section('title', 'Pengembalian')

@section('content')
    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Transaksi</span>
                <h1 class="page-title">Pengembalian alat</h1>
                <p class="page-sub">
                    Catatan alat yang telah dikembalikan beserta kondisi akhir dan denda.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('peminjaman.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                    Peminjaman
                </a>
            </div>
        </div>

        <div class="metric-grid">
            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Transaksi</span>
                    <span class="metric-icon"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalTransaksi) }}</p>
                <p class="metric-meta">Pengembalian tercatat</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Unit kembali</span>
                    <span class="metric-icon"><i class="fa-solid fa-boxes-packing" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalUnit) }}</p>
                <p class="metric-meta">Seluruh unit</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Hari ini</span>
                    <span class="metric-icon"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($pengembalianHariIni) }}</p>
                <p class="metric-meta">Transaksi hari ini</p>
            </div>

            <div class="metric {{ $totalDenda > 0 ? 'is-attention' : '' }}">
                <div class="metric-top">
                    <span class="metric-label">Total denda</span>
                    <span class="metric-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value" style="font-size: 1.25rem;">
                    Rp {{ number_format($totalDenda, 0, ',', '.') }}
                </p>
                <p class="metric-meta">Dari seluruh pengembalian</p>
            </div>
        </div>

        <section class="card">
            <form action="{{ route('pengembalian.index') }}" method="GET" class="toolbar">
                <div class="search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <label class="sr-only" for="search">Cari pengembalian</label>
                    <input type="search" id="search" name="search" class="input"
                        value="{{ request('search') }}" placeholder="Cari kode, peminjam, atau alat">
                </div>

                <div class="toolbar-spacer"></div>

                <button type="submit" class="btn btn-secondary">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    Cari
                </button>

                @if(request('search'))
                    <a href="{{ route('pengembalian.index') }}" class="btn btn-ghost">Reset</a>
                @endif
            </form>

            <div class="table-wrap">
                <table class="data-table" style="min-width: 860px;">
                    <thead>
                        <tr>
                            <th>Pengembalian</th>
                            <th>Peminjam</th>
                            <th>Alat dikembalikan</th>
                            <th>Denda</th>
                            <th class="cell-actions">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($pengembalian->getCollection()->groupBy('pengembalian_id') as $rows)
                            @php
                                $first = $rows->first();
                                $denda = $rows->sum(fn ($row) => (float) $row->denda);
                            @endphp

                            <tr>
                                <td>
                                    <span class="row-title">{{ $first->kode_pengembalian }}</span>
                                    <span class="row-sub">
                                        {{ \Carbon\Carbon::parse($first->tanggal_pengembalian)->locale('id')->translatedFormat('d M Y') }}
                                    </span>
                                </td>

                                <td>
                                    <span class="row-title" style="font-weight: 500;">{{ $first->nama_peminjam }}</span>
                                    <span class="row-sub">{{ $first->kode_peminjaman }}</span>
                                </td>

                                <td>
                                    @foreach($rows as $row)
                                        <div class="row" style="gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                                            <span class="small">{{ $row->nama_alat }}</span>
                                            <span class="badge badge-neutral no-dot numeric">
                                                {{ number_format($row->jumlah_dikembalikan) }} unit
                                            </span>
                                            @include('partials.status-badge', ['status' => $row->kondisi_setelah])
                                        </div>
                                    @endforeach

                                    @if($first->catatan_pengembalian)
                                        <span class="row-sub">{{ \Illuminate\Support\Str::limit($first->catatan_pengembalian, 70) }}</span>
                                    @endif
                                </td>

                                <td class="numeric nowrap">
                                    Rp {{ number_format($denda, 0, ',', '.') }}
                                </td>

                                <td class="cell-actions">
                                    <a href="{{ route('peminjaman.index', ['search' => $first->kode_peminjaman]) }}"
                                        class="btn btn-secondary btn-sm">
                                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                        Peminjaman
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="table-empty">
                                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                        <strong>Belum ada pengembalian</strong>
                                        <span>Catatan pengembalian alat akan tampil di sini.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $pengembalian->links('partials.pagination') }}
        </section>
    </div>
@endsection
