<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        /*
        |--------------------------------------------------------------------------
        | Statistik umum
        |--------------------------------------------------------------------------
        */

        $totalAlat = DB::table('alat')->count();

        $totalStok = DB::table('alat')->sum('stok_total');

        $stokTersedia = DB::table('alat')->sum('stok_tersedia');

        $totalKategori = DB::table('kategori')->count();

        $totalPengguna = DB::table('pengguna')->count();

        $peminjamanMenunggu = DB::table('peminjaman')
            ->where('status', 'menunggu')
            ->count();

        // Stok sudah dikurangi saat disetujui, jadi "disetujui" juga barang keluar.
        $peminjamanAktif = DB::table('peminjaman')
            ->whereIn('status', ['disetujui', 'dipinjam'])
            ->count();

        $peminjamanDitolak = DB::table('peminjaman')
            ->where('status', 'ditolak')
            ->count();

        $pengembalianHariIni = DB::table('pengembalian')
            ->whereDate('tanggal_pengembalian', today())
            ->count();

        $peminjamanTerlambat = DB::table('peminjaman')
            ->whereIn('status', ['disetujui', 'dipinjam'])
            ->whereDate('tanggal_kembali_rencana', '<', today())
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Dashboard ADMIN
        |--------------------------------------------------------------------------
        */

        if ($user->isAdmin()) {

            // Peminjaman terbaru
            $peminjamanTerbaru = DB::table('peminjaman')
                ->join('pengguna', 'peminjaman.pengguna_id', '=', 'pengguna.id')
                ->select(
                    'peminjaman.*',
                    'pengguna.name as nama_peminjam'
                )
                ->orderByDesc('peminjaman.id')
                ->limit(5)
                ->get();

            // 10 Aktivitas Login Terbaru
            // 10 Aktivitas Login Terbaru + Foto Profil
            // 10 Aktivitas Login Terbaru + Foto Profil
            $loginTerbaru = DB::table('log_login')
                ->leftJoin('pengguna', 'log_login.pengguna_id', '=', 'pengguna.id')
                ->select(
                    'log_login.*',
                    'pengguna.foto_profil'
                )
                ->orderByDesc('log_login.login_at')
                ->limit(10)
                ->get();

            $peminjamanSelesai = DB::table('peminjaman')
                ->where('status', 'selesai')
                ->count();

            $chartStatus = [
                'Menunggu' => $peminjamanMenunggu,
                'Dipinjam' => $peminjamanAktif,
                'Selesai' => $peminjamanSelesai,
                'Ditolak' => $peminjamanDitolak,
            ];

            return view('dashboard.admin', compact(
                'totalAlat',
                'totalStok',
                'stokTersedia',
                'totalKategori',
                'totalPengguna',
                'peminjamanMenunggu',
                'peminjamanAktif',
                'peminjamanDitolak',
                'peminjamanSelesai',
                'pengembalianHariIni',
                'peminjamanTerlambat',
                'peminjamanTerbaru',
                'loginTerbaru',
                'chartStatus'
            ));
        }

        /*
        |--------------------------------------------------------------------------
        | Dashboard PETUGAS
        |--------------------------------------------------------------------------
        */

        if ($user->isPetugas()) {

            $peminjamanTerbaru = DB::table('peminjaman')
                ->join('pengguna', 'peminjaman.pengguna_id', '=', 'pengguna.id')
                ->select(
                    'peminjaman.*',
                    'pengguna.name as nama_peminjam'
                )
                ->orderByDesc('peminjaman.id')
                ->limit(5)
                ->get();

            return view('dashboard.petugas', compact(
                'totalAlat',
                'stokTersedia',
                'peminjamanMenunggu',
                'peminjamanAktif',
                'pengembalianHariIni',
                'peminjamanTerlambat',
                'peminjamanTerbaru'
            ));
        }

        /*
        |--------------------------------------------------------------------------
        | Dashboard PEMINJAM
        |--------------------------------------------------------------------------
        */

        $peminjamanSaya = DB::table('peminjaman')
            ->where('pengguna_id', $user->id)
            ->count();

        $peminjamanSayaAktif = DB::table('peminjaman')
            ->where('pengguna_id', $user->id)
            ->whereIn('status', ['disetujui', 'dipinjam'])
            ->count();

        $peminjamanSayaMenunggu = DB::table('peminjaman')
            ->where('pengguna_id', $user->id)
            ->where('status', 'menunggu')
            ->count();

        $peminjamanSayaSelesai = DB::table('peminjaman')
            ->where('pengguna_id', $user->id)
            ->where('status', 'selesai')
            ->count();

        $riwayatSaya = DB::table('peminjaman')
            ->where('pengguna_id', $user->id)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('dashboard.peminjam', compact(
            'stokTersedia',
            'peminjamanSaya',
            'peminjamanSayaAktif',
            'peminjamanSayaMenunggu',
            'peminjamanSayaSelesai',
            'riwayatSaya'
        ));
    }
}
