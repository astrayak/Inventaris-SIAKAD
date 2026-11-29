<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengelolaanStokController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('pengelolaan_stok as ps')
            ->join('alat as a', 'a.id', '=', 'ps.alat_id')
            ->leftJoin('pengguna as u', 'u.id', '=', 'ps.diproses_oleh')
            ->select([
                'ps.*',
                'a.kode_alat',
                'a.nama_alat',
                'a.foto_alat',
                'u.name as nama_petugas'
            ]);

        // Pencarian
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('a.nama_alat', 'like', '%' . $search . '%')
                    ->orWhere('a.kode_alat', 'like', '%' . $search . '%');
            });
        }

        // Filter kondisi
        if ($request->filled('kondisi')) {
            $query->where('ps.kondisi_awal', $request->kondisi);
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('ps.status_penanganan', $request->status);
        }

        $pengelolaan = $query
            ->orderByDesc('ps.created_at')
            ->paginate(10)
            ->withQueryString();

        // Statistik
        $totalPengelolaan = DB::table('pengelolaan_stok')->count();

        $menunggu = DB::table('pengelolaan_stok')
            ->where('status_penanganan', 'menunggu')
            ->count();

        $dalamPerbaikan = DB::table('pengelolaan_stok')
            ->where('status_penanganan', 'dalam_perbaikan')
            ->count();

        $rusakBerat = DB::table('pengelolaan_stok')
            ->where('kondisi_awal', 'rusak_berat')
            ->whereNotIn('status_penanganan', ['selesai', 'dibuang'])
            ->count();

        $selesai = DB::table('pengelolaan_stok')
            ->where('status_penanganan', 'selesai')
            ->count();

        $dibuang = DB::table('pengelolaan_stok')
            ->where('status_penanganan', 'dibuang')
            ->count();

        return view('pengelolaan-stok.index', compact(
            'pengelolaan',
            'totalPengelolaan',
            'menunggu',
            'dalamPerbaikan',
            'rusakBerat',
            'selesai',
            'dibuang'
        ));
    }

    // Mulai perbaikan
    public function mulaiPerbaikan($id)
    {
        $berhasil = DB::transaction(function () use ($id) {
            $item = DB::table('pengelolaan_stok')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (!$item || $item->status_penanganan !== 'menunggu') {
                return false;
            }

            DB::table('pengelolaan_stok')
                ->where('id', $id)
                ->update([
                    'keputusan' => 'perbaiki',
                    'status_penanganan' => 'dalam_perbaikan',
                    'diproses_oleh' => auth()->id(),
                    'updated_at' => now(),
                ]);

            return true;
        });

        if (!$berhasil) {
            return redirect()->back()->with(
                'error',
                'Data stok tidak ditemukan atau sudah diproses.'
            );
        }

        return redirect()->back()->with(
            'success',
            'Barang berhasil masuk proses perbaikan.'
        );
    }

    // Selesaikan perbaikan
    public function selesaiPerbaikan($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $item = DB::table('pengelolaan_stok')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$item || $item->status_penanganan !== 'dalam_perbaikan') {
                    throw new \Exception(
                        'Barang tidak sedang dalam proses perbaikan.'
                    );
                }

                // Kembalikan barang ke stok tersedia
                DB::table('alat')
                    ->where('id', $item->alat_id)
                    ->increment('stok_tersedia', $item->jumlah);

                // Tandai penanganan selesai
                DB::table('pengelolaan_stok')
                    ->where('id', $id)
                    ->update([
                        'status_penanganan' => 'selesai',
                        'keputusan' => 'perbaiki',
                        'diproses_oleh' => auth()->id(),
                        'tanggal_selesai' => now(),
                        'updated_at' => now(),
                    ]);
            });

            return redirect()->back()->with(
                'success',
                'Perbaikan selesai. Barang telah masuk stok tersedia.'
            );

        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // Ubah rusak ringan menjadi rusak berat
    public function ubahRusakBerat($id)
    {
        $berhasil = DB::transaction(function () use ($id) {
            $item = DB::table('pengelolaan_stok')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (
                !$item ||
                $item->status_penanganan !== 'menunggu' ||
                $item->kondisi_awal !== 'rusak_ringan'
            ) {
                return false;
            }

            DB::table('pengelolaan_stok')
                ->where('id', $id)
                ->update([
                    'kondisi_awal' => 'rusak_berat',
                    'keputusan' => 'ubah_rusak_berat',
                    'diproses_oleh' => auth()->id(),
                    'updated_at' => now(),
                ]);

            return true;
        });

        if (!$berhasil) {
            return redirect()->back()->with(
                'error',
                'Barang tidak dapat diubah. Pastikan barang berstatus menunggu dan rusak ringan.'
            );
        }

        return redirect()->back()->with(
            'success',
            'Kondisi barang berhasil diubah menjadi rusak berat.'
        );
    }
}
