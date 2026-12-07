<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PengembalianController extends Controller
{
    /**
     * Halaman daftar pengembalian.
     */
    public function index(Request $request)
    {
        // Ambil data pengembalian asli dari database
        $query = DB::table('pengembalian as pg')
            ->join('peminjaman as p', 'p.id', '=', 'pg.peminjaman_id')
            ->join('pengguna as u', 'u.id', '=', 'p.pengguna_id')
            ->join('detail_pengembalian as dpg', 'dpg.pengembalian_id', '=', 'pg.id')
            ->join('detail_peminjaman as dp', 'dp.id', '=', 'dpg.detail_peminjaman_id')
            ->join('alat as a', 'a.id', '=', 'dp.alat_id')
            ->select(
                'pg.id as pengembalian_id',
                'pg.kode_pengembalian',
                'pg.tanggal_pengembalian',
                'pg.catatan as catatan_pengembalian',
                'p.kode_peminjaman',
                'u.name as nama_peminjam',
                'a.nama_alat',
                'dpg.jumlah_dikembalikan',
                'dpg.kondisi_setelah',
                'dpg.denda',
                'dpg.catatan as catatan_detail'
            );

        // Pencarian
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('pg.kode_pengembalian', 'like', "%{$search}%")
                    ->orWhere('p.kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('u.name', 'like', "%{$search}%")
                    ->orWhere('a.nama_alat', 'like', "%{$search}%");
            });
        }

        // Urutkan pengembalian terbaru
        $pengembalian = $query
            ->orderByDesc('pg.tanggal_pengembalian')
            ->orderByDesc('pg.id')
            ->paginate(10)
            ->withQueryString();

        $totalTransaksi = DB::table('pengembalian')->count();
        $totalUnit = DB::table('detail_pengembalian')->sum('jumlah_dikembalikan');
        $totalDenda = DB::table('detail_pengembalian')->sum('denda');
        $pengembalianHariIni = DB::table('pengembalian')
            ->whereDate('tanggal_pengembalian', today())
            ->count();

        return view('pengembalian.index', compact(
            'pengembalian',
            'totalTransaksi',
            'totalUnit',
            'totalDenda',
            'pengembalianHariIni'
        ));
    }

    /**
     * Simpan transaksi pengembalian.
     */

    /**
     * Form pengembalian berdasarkan transaksi peminjaman.
     */
    public function create($id)
    {
        // Ambil data peminjaman dan peminjam
        $peminjaman = DB::table('peminjaman as p')
            ->join('pengguna as u', 'u.id', '=', 'p.pengguna_id')
            ->where('p.id', $id)
            ->select(
                'p.*',
                'u.name as nama_peminjam'
            )
            ->first();

        if (! $peminjaman) {
            return redirect()
                ->route('peminjaman.index')
                ->with('error', 'Data peminjaman tidak ditemukan.');
        }

        // Pastikan status dapat dikembalikan
        if (! in_array($peminjaman->status, ['disetujui', 'dipinjam'])) {
            return redirect()
                ->route('peminjaman.index')
                ->with('error', 'Peminjaman ini belum dapat dikembalikan.');
        }

        // Ambil detail alat dan hitung sisa pengembalian
        $detailAlat = DB::table('detail_peminjaman as dp')
            ->join('alat as a', 'a.id', '=', 'dp.alat_id')
            ->where('dp.peminjaman_id', $id)
            ->select(
                'dp.id as detail_id',
                'dp.alat_id',
                'dp.jumlah as jumlah_pinjam',
                'a.nama_alat',
                'a.kode_alat',
                DB::raw('
                dp.jumlah - (
                    SELECT COALESCE(SUM(dpg.jumlah_dikembalikan), 0)
                    FROM detail_pengembalian dpg
                    WHERE dpg.detail_peminjaman_id = dp.id
                ) AS sisa
            ')
            )
            ->get();

        // Hitung sisa masing-masing alat
        foreach ($detailAlat as $alat) {
            $alat->sudah_dikembalikan = DB::table('detail_pengembalian')
                ->where('detail_peminjaman_id', $alat->detail_id)
                ->sum('jumlah_dikembalikan');

            $alat->sisa = $alat->jumlah_pinjam - $alat->sudah_dikembalikan;
        }

        // Denda otomatis: hitung keterlambatan hari ini terhadap tenggat kembali
        $jatuhTempo = Carbon::parse($peminjaman->tanggal_kembali_rencana)->startOfDay();
        $hariTerlambat = max(0, (int) $jatuhTempo->diffInDays(now()->startOfDay(), false));
        $tarif = (int) (Pengaturan::query()->value('denda_per_hari') ?? 0);

        return view('pengembalian.create', compact(
            'peminjaman',
            'detailAlat',
            'hariTerlambat',
            'tarif'
        ));
    }

    public function store(Request $request, $id)
    {
        $request->validate([
            'tanggal_pengembalian' => ['required', 'date', 'before_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'detail' => ['required', 'array'],
            'detail.*.jumlah' => ['nullable', 'integer', 'min:0'],
            'detail.*.kondisi' => ['nullable', 'in:baik,rusak_ringan,rusak_berat'],
            'detail.*.catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal_pengembalian.required' => 'Tanggal pengembalian wajib diisi.',
            'tanggal_pengembalian.date' => 'Tanggal pengembalian tidak valid.',
            'tanggal_pengembalian.before_or_equal' => 'Tanggal pengembalian tidak boleh melewati hari ini.',
        ]);

        try {
            DB::transaction(function () use ($request, $id) {

                // Lock transaksi peminjaman
                $peminjaman = DB::table('peminjaman')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->first();

                if (! $peminjaman) {
                    throw new \RuntimeException('Data peminjaman tidak ditemukan.');
                }

                if (! in_array($peminjaman->status, ['disetujui', 'dipinjam'])) {
                    throw new \RuntimeException('Peminjaman ini tidak dapat diproses pengembaliannya.');
                }

                // Ambil seluruh detail pinjaman
                $detailPinjaman = DB::table('detail_peminjaman')
                    ->where('peminjaman_id', $id)
                    ->lockForUpdate()
                    ->get();

                if ($detailPinjaman->isEmpty()) {
                    throw new \RuntimeException('Detail alat peminjaman tidak ditemukan.');
                }

                // Denda dihitung di server dari keterlambatan, bukan dari input pengguna
                $jatuhTempo = Carbon::parse($peminjaman->tanggal_kembali_rencana)->startOfDay();
                $tanggalKembali = Carbon::parse($request->tanggal_pengembalian)->startOfDay();
                $hariTerlambat = max(0, (int) $jatuhTempo->diffInDays($tanggalKembali, false));
                $tarifDenda = (int) (Pengaturan::query()->value('denda_per_hari') ?? 0);

                // Kode pengembalian
                $kodePengembalian = 'KMB-'.date('Ymd').'-'.strtoupper(Str::random(6));

                // Header pengembalian
                $pengembalianId = DB::table('pengembalian')->insertGetId([
                    'kode_pengembalian' => $kodePengembalian,
                    'peminjaman_id' => $id,
                    'diproses_oleh' => Auth::id(),
                    'tanggal_pengembalian' => $request->tanggal_pengembalian,
                    'catatan' => $request->catatan,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $adaPengembalian = false;
                $totalDenda = 0;

                foreach ($detailPinjaman as $detail) {

                    $input = $request->input("detail.{$detail->id}", []);

                    $jumlah = (int) ($input['jumlah'] ?? 0);

                    // Tidak ada pengembalian untuk item ini
                    if ($jumlah <= 0) {
                        continue;
                    }

                    // Hitung jumlah yang sudah dikembalikan
                    $sudahDikembalikan = DB::table('detail_pengembalian')
                        ->where('detail_peminjaman_id', $detail->id)
                        ->sum('jumlah_dikembalikan');

                    $sisa = $detail->jumlah - $sudahDikembalikan;

                    if ($jumlah > $sisa) {
                        throw new \RuntimeException(
                            'Jumlah pengembalian melebihi sisa alat yang belum dikembalikan.'
                        );
                    }

                    $kondisi = $input['kondisi'] ?? 'baik';
                    $denda = $hariTerlambat * $tarifDenda * $jumlah;
                    $catatanDetail = $input['catatan'] ?? null;

                    $detailPengembalianId = DB::table('detail_pengembalian')
                        ->insertGetId([
                            'pengembalian_id' => $pengembalianId,
                            'detail_peminjaman_id' => $detail->id,
                            'jumlah_dikembalikan' => $jumlah,
                            'kondisi_setelah' => $kondisi,
                            'denda' => $denda,
                            'catatan' => $catatanDetail,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                    // Alat kondisi baik dapat masuk stok tersedia

                    // Pengelolaan stok berdasarkan kondisi barang
                    if ($kondisi === 'baik') {

                        // Barang baik langsung kembali ke stok tersedia
                        DB::table('alat')
                            ->where('id', $detail->alat_id)
                            ->increment('stok_tersedia', $jumlah);
                    } elseif (in_array($kondisi, ['rusak_ringan', 'rusak_berat'])) {

                        // Barang rusak masuk ke antrean pengelolaan stok
                        DB::table('pengelolaan_stok')->insert([
                            'alat_id' => $detail->alat_id,
                            'detail_pengembalian_id' => DB::table('detail_pengembalian')
                                ->where('pengembalian_id', $pengembalianId)
                                ->where('detail_peminjaman_id', $detail->id)
                                ->orderByDesc('id')
                                ->value('id'),
                            'jumlah' => $jumlah,
                            'kondisi_awal' => $kondisi,
                            'status_penanganan' => 'menunggu',
                            'catatan' => $catatanDetail,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    $adaPengembalian = true;
                    $totalDenda += $denda;
                }

                if (! $adaPengembalian) {
                    throw new \RuntimeException('Masukkan minimal satu jumlah alat yang dikembalikan.');
                }

                // Simpan total denda pada header agar riwayat menampilkan nilai yang benar
                DB::table('pengembalian')
                    ->where('id', $pengembalianId)
                    ->update([
                        'denda' => (int) round($totalDenda),
                        'updated_at' => now(),
                    ]);

                // Periksa apakah semua detail telah dikembalikan
                $semuaSelesai = true;

                foreach ($detailPinjaman as $detail) {
                    $totalKembali = DB::table('detail_pengembalian')
                        ->where('detail_peminjaman_id', $detail->id)
                        ->sum('jumlah_dikembalikan');

                    if ($totalKembali < $detail->jumlah) {
                        $semuaSelesai = false;
                        break;
                    }
                }

                // Update status peminjaman
                DB::table('peminjaman')
                    ->where('id', $id)
                    ->update([
                        'status' => $semuaSelesai ? 'selesai' : 'dipinjam',
                        'updated_at' => now(),
                    ]);
            });

            return redirect()
                ->route('pengembalian.index')
                ->with('success', 'Pengembalian alat berhasil diproses.');
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('pengembalian.index')
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            // Kesalahan database tidak boleh tampil ke pengguna.
            report($e);

            return redirect()
                ->route('pengembalian.index')
                ->with('error', 'Pengembalian gagal diproses. Silakan coba lagi.');
        }
    }
}
