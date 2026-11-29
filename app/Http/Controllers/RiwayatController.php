<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    /**
     * Riwayat peminjaman dan pengembalian milik pengguna yang sedang masuk.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $peminjaman = DB::table('peminjaman')
            ->where('pengguna_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        $itemsByPeminjaman = DB::table('detail_peminjaman as dp')
            ->join('alat as a', 'a.id', '=', 'dp.alat_id')
            ->whereIn('dp.peminjaman_id', $peminjaman->pluck('id'))
            ->select('dp.peminjaman_id', 'a.nama_alat', 'dp.jumlah')
            ->get()
            ->groupBy('peminjaman_id')
            ->map(fn (Collection $items): string => $items
                ->map(fn ($item): string => $item->nama_alat . ' (' . $item->jumlah . ')')
                ->implode(', '));

        $pengembalian = DB::table('pengembalian as pg')
            ->join('peminjaman as p', 'p.id', '=', 'pg.peminjaman_id')
            ->leftJoin('detail_pengembalian as dpg', 'dpg.pengembalian_id', '=', 'pg.id')
            ->leftJoin('detail_peminjaman as dp', 'dp.id', '=', 'dpg.detail_peminjaman_id')
            ->leftJoin('alat as a', 'a.id', '=', 'dp.alat_id')
            ->where('p.pengguna_id', $user->id)
            ->select(
                'pg.id',
                'pg.kode_pengembalian',
                'pg.tanggal_pengembalian',
                'pg.denda',
                'p.kode_peminjaman',
                'a.nama_alat',
                'dpg.jumlah_dikembalikan',
                'dpg.kondisi_setelah'
            )
            ->orderByDesc('pg.tanggal_pengembalian')
            ->get()
            ->groupBy('id');

        $statusLabels = [
            'menunggu' => 'Menunggu',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'dipinjam' => 'Dipinjam',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];

        $kondisiLabels = [
            'baik' => 'Baik',
            'rusak_ringan' => 'Rusak ringan',
            'rusak_berat' => 'Rusak berat',
        ];

        $events = $peminjaman->map(function ($row) use ($itemsByPeminjaman, $statusLabels): array {
            return [
                'date' => Carbon::parse($row->created_at),
                'type' => 'peminjaman',
                'code' => $row->kode_peminjaman,
                'status' => $row->status,
                'status_label' => $statusLabels[$row->status] ?? ucfirst($row->status),
                'items' => $itemsByPeminjaman->get($row->id, 'Belum ada rincian alat.'),
                'note' => $row->status === 'ditolak' && $row->alasan_penolakan
                    ? $row->alasan_penolakan
                    : null,
                'due' => $row->tanggal_kembali_rencana,
            ];
        });

        $pengembalianEvents = $pengembalian->map(function (Collection $rows) use ($kondisiLabels): array {
            $first = $rows->first();
            $items = $rows
                ->filter(fn ($row): bool => $row->nama_alat !== null)
                ->map(fn ($row): string => $row->nama_alat . ' (' . $row->jumlah_dikembalikan . ', ' . ($kondisiLabels[$row->kondisi_setelah] ?? $row->kondisi_setelah) . ')')
                ->implode(', ');

            return [
                'date' => Carbon::parse($first->tanggal_pengembalian),
                'type' => 'pengembalian',
                'code' => $first->kode_pengembalian,
                'status' => 'dikembalikan',
                'status_label' => 'Dikembalikan',
                'items' => $items !== '' ? $items : 'Rincian alat tidak tercatat.',
                'note' => (float) $first->denda > 0 ? 'Denda Rp ' . number_format((float) $first->denda, 0, ',', '.') : null,
                'due' => null,
            ];
        });

        $events = $events->concat($pengembalianEvents)->sortByDesc('date')->values();

        $perPage = 12;
        $page = Paginator::resolveCurrentPage();

        $riwayat = new LengthAwarePaginator(
            $events->forPage($page, $perPage)->values(),
            $events->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        );

        return view('riwayat.index', [
            'riwayat' => $riwayat,
            'totalPeminjaman' => $peminjaman->count(),
            'totalSelesai' => $peminjaman->where('status', 'selesai')->count(),
            'totalDenda' => $pengembalian->sum(fn (Collection $rows): float => (float) $rows->first()->denda),
        ]);
    }
}
