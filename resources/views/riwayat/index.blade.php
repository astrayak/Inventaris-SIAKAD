@extends('layouts.app')

@section('title', 'Riwayat Saya')

@section('content')
    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Peminjaman</span>
                <h1 class="page-title">Riwayat saya</h1>
                <p class="page-sub">
                    Seluruh pengajuan peminjaman dan pengembalian alat yang tercatat
                    atas nama Anda.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('peminjaman.index') }}" class="btn btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Ajukan peminjaman
                </a>
            </div>
        </div>

        <div class="metric-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Total peminjaman</span>
                    <span class="metric-icon"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalPeminjaman) }}</p>
                <p class="metric-meta">Pengajuan tercatat</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Selesai</span>
                    <span class="metric-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalSelesai) }}</p>
                <p class="metric-meta">Sudah dikembalikan</p>
            </div>

            <div class="metric {{ $totalDenda > 0 ? 'is-attention' : '' }}">
                <div class="metric-top">
                    <span class="metric-label">Total denda</span>
                    <span class="metric-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value" style="font-size: 1.25rem;">
                    Rp {{ number_format($totalDenda, 0, ',', '.') }}
                </p>
                <p class="metric-meta">Dari pengembalian</p>
            </div>
        </div>

        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Catatan aktivitas</h2>
                    <p class="card-sub">Diurutkan dari kejadian terbaru</p>
                </div>

                <span class="small muted">{{ number_format($riwayat->total()) }} catatan</span>
            </div>

            @if($riwayat->isEmpty())
                <div class="empty">
                    <span class="empty-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                    <strong class="empty-title">Belum ada riwayat</strong>
                    <span class="empty-text">
                        Riwayat akan terisi setelah Anda mengajukan peminjaman alat.
                    </span>
                    <a href="{{ route('peminjaman.index') }}" class="btn btn-primary">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        Ajukan peminjaman
                    </a>
                </div>
            @else
                <div class="card-body" style="padding-top: 4px; padding-bottom: 4px;">
                    <div class="timeline">
                        @foreach($riwayat as $item)
                            @php
                                $isPengembalian = $item['type'] === 'pengembalian';
                                $terlambat = $item['due']
                                    && in_array($item['status'], ['disetujui', 'dipinjam'], true)
                                    && \Carbon\Carbon::parse($item['due'])->isBefore(today());
                            @endphp

                            <div class="timeline-item">
                                <span class="timeline-dot" @if($isPengembalian) style="background: var(--green-soft); color: var(--green);" @endif>
                                    <i class="fa-solid {{ $isPengembalian ? 'fa-rotate-left' : 'fa-arrow-right-arrow-left' }}" aria-hidden="true"></i>
                                </span>

                                <div class="timeline-body">
                                    <div class="row-between" style="align-items: flex-start;">
                                        <div style="min-width: 0;">
                                            <strong>{{ $isPengembalian ? 'Pengembalian' : 'Peminjaman' }} {{ $item['code'] }}</strong>
                                            <span>{{ $item['items'] }}</span>
                                        </div>

                                        <span class="timeline-time">
                                            {{ $item['date']->locale('id')->translatedFormat('d M Y') }}
                                        </span>
                                    </div>

                                    <div class="row" style="margin-top: 8px; flex-wrap: wrap;">
                                        @include('partials.status-badge', ['status' => $item['status']])

                                        @if($terlambat)
                                            <span class="badge badge-danger">Melewati tenggat</span>
                                        @endif

                                        @if($item['note'])
                                            <span class="small" style="color: var(--amber);">
                                                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                                {{ $item['note'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{ $riwayat->links('partials.pagination') }}
            @endif
        </section>
    </div>
@endsection
