<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon; // Tambahan untuk manipulasi tanggal

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $tanggalMulai = $request->tanggal_mulai;
        $tanggalSelesai = $request->tanggal_selesai;

        // =========================
        // LAPORAN INVENTARIS
        // =========================

        $totalAlat = DB::table('alat')
            ->where('is_active', true)
            ->count();

        $totalUnit = DB::table('alat')
            ->where('is_active', true)
            ->sum('stok_total');

        $stokTersedia = DB::table('alat')
            ->where('is_active', true)
            ->sum('stok_tersedia');

        $stokDipinjam = DB::table('detail_peminjaman')
            ->join('peminjaman', 'detail_peminjaman.peminjaman_id', '=', 'peminjaman.id')
            ->join('alat', 'detail_peminjaman.alat_id', '=', 'alat.id')
            ->where('alat.is_active', true)
            ->whereIn('peminjaman.status', ['disetujui', 'dipinjam'])
            ->when($tanggalMulai, function ($query) use ($tanggalMulai) {
                $query->whereDate('peminjaman.tanggal_pinjam', '>=', $tanggalMulai);
            })
            ->when($tanggalSelesai, function ($query) use ($tanggalSelesai) {
                $query->whereDate('peminjaman.tanggal_pinjam', '<=', $tanggalSelesai);
            })
            ->sum('detail_peminjaman.jumlah');

        $alatPerKondisi = DB::table('alat')
            ->where('is_active', true)
            ->select('kondisi', DB::raw('COUNT(*) as total'))
            ->groupBy('kondisi')
            ->pluck('total', 'kondisi');

        // =========================
        // LAPORAN PEMINJAMAN
        // =========================

        $statusPeminjaman = [
            'menunggu',
            'disetujui',
            'ditolak',
            'dipinjam',
            'selesai',
            'dibatalkan',
        ];

        $peminjamanPerStatus = [];

        foreach ($statusPeminjaman as $status) {
            $peminjamanPerStatus[$status] = DB::table('peminjaman')
                ->where('status', $status)
                ->when($tanggalMulai, function ($query) use ($tanggalMulai) {
                    $query->whereDate('tanggal_pinjam', '>=', $tanggalMulai);
                })
                ->when($tanggalSelesai, function ($query) use ($tanggalSelesai) {
                    $query->whereDate('tanggal_pinjam', '<=', $tanggalSelesai);
                })
                ->count();
        }

        $totalPeminjaman = array_sum($peminjamanPerStatus);

        // =========================
        // LAPORAN PENGEMBALIAN
        // =========================

        $queryPengembalian = DB::table('pengembalian')
            ->when($tanggalMulai, function ($query) use ($tanggalMulai) {
                $query->whereDate('tanggal_pengembalian', '>=', $tanggalMulai);
            })
            ->when($tanggalSelesai, function ($query) use ($tanggalSelesai) {
                $query->whereDate('tanggal_pengembalian', '<=', $tanggalSelesai);
            });

        $totalPengembalian = (clone $queryPengembalian)->count();

        $totalUnitDikembalikan = DB::table('detail_pengembalian')
            ->join('pengembalian', 'detail_pengembalian.pengembalian_id', '=', 'pengembalian.id')
            ->when($tanggalMulai, function ($query) use ($tanggalMulai) {
                $query->whereDate('pengembalian.tanggal_pengembalian', '>=', $tanggalMulai);
            })
            ->when($tanggalSelesai, function ($query) use ($tanggalSelesai) {
                $query->whereDate('pengembalian.tanggal_pengembalian', '<=', $tanggalSelesai);
            })
            ->sum('detail_pengembalian.jumlah_dikembalikan');

        $pengembalianPerKondisi = DB::table('detail_pengembalian')
            ->join('pengembalian', 'detail_pengembalian.pengembalian_id', '=', 'pengembalian.id')
            ->select(
                'detail_pengembalian.kondisi_setelah',
                DB::raw('SUM(detail_pengembalian.jumlah_dikembalikan) as total')
            )
            ->when($tanggalMulai, function ($query) use ($tanggalMulai) {
                $query->whereDate('pengembalian.tanggal_pengembalian', '>=', $tanggalMulai);
            })
            ->when($tanggalSelesai, function ($query) use ($tanggalSelesai) {
                $query->whereDate('pengembalian.tanggal_pengembalian', '<=', $tanggalSelesai);
            })
            ->groupBy('detail_pengembalian.kondisi_setelah')
            ->pluck('total', 'kondisi_setelah');

        $totalDenda = DB::table('detail_pengembalian')
            ->join('pengembalian', 'detail_pengembalian.pengembalian_id', '=', 'pengembalian.id')
            ->when($tanggalMulai, function ($query) use ($tanggalMulai) {
                $query->whereDate('pengembalian.tanggal_pengembalian', '>=', $tanggalMulai);
            })
            ->when($tanggalSelesai, function ($query) use ($tanggalSelesai) {
                $query->whereDate('pengembalian.tanggal_pengembalian', '<=', $tanggalSelesai);
            })
            ->sum('detail_pengembalian.denda');

        // =========================
        // LAPORAN PENANGANAN STOK
        // =========================

        $stokDalamPenanganan = DB::table('pengelolaan_stok')
            ->whereIn('status_penanganan', ['menunggu', 'dalam_perbaikan'])
            ->when($tanggalMulai, function ($query) use ($tanggalMulai) {
                $query->whereDate('created_at', '>=', $tanggalMulai);
            })
            ->when($tanggalSelesai, function ($query) use ($tanggalSelesai) {
                $query->whereDate('created_at', '<=', $tanggalSelesai);
            })
            ->sum('jumlah');

        $stokSelesaiDiperbaiki = DB::table('pengelolaan_stok')
            ->where('status_penanganan', 'selesai')
            ->where('keputusan', 'perbaiki')
            ->when($tanggalMulai, function ($query) use ($tanggalMulai) {
                $query->whereDate('tanggal_selesai', '>=', $tanggalMulai);
            })
            ->when($tanggalSelesai, function ($query) use ($tanggalSelesai) {
                $query->whereDate('tanggal_selesai', '<=', $tanggalSelesai);
            })
            ->sum('jumlah');

        $stokDibuang = DB::table('pengelolaan_stok')
            ->where('status_penanganan', 'dibuang')
            ->when($tanggalMulai, function ($query) use ($tanggalMulai) {
                $query->whereDate('updated_at', '>=', $tanggalMulai);
            })
            ->when($tanggalSelesai, function ($query) use ($tanggalSelesai) {
                $query->whereDate('updated_at', '<=', $tanggalSelesai);
            })
            ->sum('jumlah');

        // =========================
        // DATA PEMINJAMAN TERBARU
        // =========================

        $peminjamanTerbaru = DB::table('peminjaman')
            ->join('pengguna', 'peminjaman.pengguna_id', '=', 'pengguna.id')
            ->select(
                'peminjaman.id',
                'peminjaman.kode_peminjaman',
                'peminjaman.tanggal_pinjam',
                'peminjaman.tanggal_kembali_rencana',
                'peminjaman.status',
                'pengguna.name as nama_peminjam'
            )
            ->when($tanggalMulai, function ($query) use ($tanggalMulai) {
                $query->whereDate('peminjaman.tanggal_pinjam', '>=', $tanggalMulai);
            })
            ->when($tanggalSelesai, function ($query) use ($tanggalSelesai) {
                $query->whereDate('peminjaman.tanggal_pinjam', '<=', $tanggalSelesai);
            })
            ->latest('peminjaman.created_at')
            ->limit(10)
            ->get();

        // =====================================================
        // DATA UNTUK GRAFIK TREN (LINE CHART) -- TAMBAHAN BARU
        // =====================================================
        
        $chartDates = [];
        $chartPeminjaman = [];
        $chartPengembalian = [];

        // Tentukan rentang tanggal (default 7 hari terakhir jika filter kosong)
        $start = $tanggalMulai ? Carbon::parse($tanggalMulai) : Carbon::now()->subDays(6);
        $end = $tanggalSelesai ? Carbon::parse($tanggalSelesai) : Carbon::now();

        // Batasi maksimal 30 hari agar chart tidak terlalu padat
        if ($start->diffInDays($end) > 30) {
            $start = $end->copy()->subDays(30);
        }

        // Looping setiap hari dalam rentang tersebut
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $chartDates[] = $date->format('d M');
            
            // Hitung peminjaman per hari
            $chartPeminjaman[] = DB::table('peminjaman')
                ->whereDate('tanggal_pinjam', $date->format('Y-m-d'))
                ->count();
                
            // Hitung pengembalian per hari
            $chartPengembalian[] = DB::table('pengembalian')
                ->whereDate('tanggal_pengembalian', $date->format('Y-m-d'))
                ->count();
        }

        return view('laporan.index', compact(
            'tanggalMulai',
            'tanggalSelesai',
            'totalAlat',
            'totalUnit',
            'stokTersedia',
            'stokDipinjam',
            'alatPerKondisi',
            'peminjamanPerStatus',
            'totalPeminjaman',
            'totalPengembalian',
            'totalUnitDikembalikan',
            'pengembalianPerKondisi',
            'totalDenda',
            'stokDalamPenanganan',
            'stokSelesaiDiperbaiki',
            'stokDibuang',
            'peminjamanTerbaru',
            'chartDates',           // Tambahan
            'chartPeminjaman',      // Tambahan
            'chartPengembalian'     // Tambahan
        ));
    }
    public function exportExcel()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\LaporanInventarisExport(),
            'laporan-inventaris-' . date('Y-m-d') . '.xlsx'
        );
    }
}