<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PeminjamanController extends Controller
{
    public function index(Request $request)
    {
        // HALAMAN KHUSUS PEMINJAM

        if (auth()->user()->role === 'peminjam') {

            // KATALOG ALAT YANG TERSEDIA
            $alat = DB::table('alat')
                ->where('is_active', 1)
                ->where('stok_tersedia', '>', 0)
                ->orderBy('nama_alat')
                ->get();

            // SUBQUERY DETAIL PEMINJAMAN
            $detailAlat = DB::table('detail_peminjaman')
                ->join('alat', 'detail_peminjaman.alat_id', '=', 'alat.id')
                ->select(
                    'detail_peminjaman.peminjaman_id',
                    DB::raw('SUM(detail_peminjaman.jumlah) as total_jumlah'),
                    DB::raw('GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat')
                )
                ->groupBy('detail_peminjaman.peminjaman_id');

            // RIWAYAT KHUSUS PEMINJAM YANG LOGIN
            $peminjaman = DB::table('peminjaman')
                ->leftJoinSub($detailAlat, 'detail', function ($join) {
                    $join->on('peminjaman.id', '=', 'detail.peminjaman_id');
                })
                ->where('peminjaman.pengguna_id', auth()->id())
                ->select(
                    'peminjaman.*',
                    'detail.nama_alat',
                    'detail.total_jumlah'
                )
                ->orderByDesc('peminjaman.id')
                ->get();

            return view('peminjaman.peminjam', compact('alat', 'peminjaman'));
        }

        // Subquery detail alat dalam setiap transaksi
        $detailAlat = DB::table('detail_peminjaman')
            ->join('alat', 'detail_peminjaman.alat_id', '=', 'alat.id')
            ->select(
                'detail_peminjaman.peminjaman_id',
                DB::raw('SUM(detail_peminjaman.jumlah) as total_jumlah'),
                DB::raw('GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat')
            )
            ->groupBy('detail_peminjaman.peminjaman_id');

        // Query utama peminjaman
        $query = DB::table('peminjaman')
            ->leftJoin('pengguna', 'peminjaman.pengguna_id', '=', 'pengguna.id')
            ->leftJoinSub($detailAlat, 'detail', function ($join) {
                $join->on('peminjaman.id', '=', 'detail.peminjaman_id');
            })
            ->select(
                'peminjaman.*',
                'pengguna.name as nama_peminjam',
                'detail.nama_alat',
                'detail.total_jumlah'
            );

        // Pencarian
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('peminjaman.kode_peminjaman', 'like', "%{$search}%")
                    ->orWhere('pengguna.name', 'like', "%{$search}%")
                    ->orWhere('detail.nama_alat', 'like', "%{$search}%");
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('peminjaman.status', $request->status);
        }

        // Statistik
        $totalPeminjaman = DB::table('peminjaman')->count();

        $menunggu = DB::table('peminjaman')
            ->where('status', 'menunggu')
            ->count();

        $dipinjam = DB::table('peminjaman')
            ->whereIn('status', ['disetujui', 'dipinjam'])
            ->count();

        $selesai = DB::table('peminjaman')
            ->where('status', 'selesai')
            ->count();

        // Pagination
        $peminjaman = $query
            ->orderByDesc('peminjaman.id')
            ->paginate(10)
            ->withQueryString();

        return view('peminjaman.index', compact(
            'peminjaman',
            'totalPeminjaman',
            'menunggu',
            'dipinjam',
            'selesai'
        ));
    }

    public function setujui($id)
    {
        $hasil = DB::transaction(function () use ($id) {

            // 1. Ambil dan kunci data peminjaman
            $peminjaman = DB::table('peminjaman')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $peminjaman) {
                return [
                    'success' => false,
                    'message' => 'Data peminjaman tidak ditemukan.',
                ];
            }

            if ($peminjaman->status !== 'menunggu') {
                return [
                    'success' => false,
                    'message' => 'Peminjaman ini sudah diproses.',
                ];
            }

            // 2. Ambil detail alat
            $detail = DB::table('detail_peminjaman')
                ->where('peminjaman_id', $id)
                ->get();

            if ($detail->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'Detail alat pada peminjaman ini kosong.',
                ];
            }

            // 3. Hitung total kebutuhan stok per alat
            $kebutuhan = [];

            foreach ($detail as $item) {
                if (! isset($kebutuhan[$item->alat_id])) {
                    $kebutuhan[$item->alat_id] = 0;
                }

                $kebutuhan[$item->alat_id] += $item->jumlah;
            }

            // 4. Periksa stok seluruh alat terlebih dahulu
            foreach ($kebutuhan as $alatId => $jumlah) {

                $alat = DB::table('alat')
                    ->where('id', $alatId)
                    ->lockForUpdate()
                    ->first();

                if (! $alat) {
                    return [
                        'success' => false,
                        'message' => 'Data alat tidak ditemukan.',
                    ];
                }

                if (! $alat->is_active) {
                    return [
                        'success' => false,
                        'message' => 'Alat "'.$alat->nama_alat.'" sudah dinonaktifkan.',
                    ];
                }

                if ($alat->stok_tersedia < $jumlah) {
                    return [
                        'success' => false,
                        'message' => 'Stok alat "'.$alat->nama_alat.
                            '" tidak mencukupi. Stok tersedia: '.
                            $alat->stok_tersedia.', dibutuhkan: '.$jumlah.'.',
                    ];
                }
            }

            // 5. Kurangi stok setelah semua alat lolos pemeriksaan
            foreach ($kebutuhan as $alatId => $jumlah) {
                DB::table('alat')
                    ->where('id', $alatId)
                    ->decrement('stok_tersedia', $jumlah);
            }

            // 6. Ubah status peminjaman
            DB::table('peminjaman')
                ->where('id', $id)
                ->update([
                    'status' => 'disetujui',
                    'disetujui_oleh' => auth()->id(),
                    'tanggal_disetujui' => now(),
                    'updated_at' => now(),
                ]);

            return [
                'success' => true,
                'message' => 'Peminjaman '.$peminjaman->kode_peminjaman.
                    ' berhasil disetujui dan stok telah diperbarui.',
            ];
        });

        // 7. Tampilkan hasil proses
        return redirect()->back()->with(
            $hasil['success'] ? 'success' : 'error',
            $hasil['message']
        );
    }

    public function tolak(Request $request, $id)
    {
        $request->validate([
            'alasan_penolakan' => 'required|string|max:500',
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.max' => 'Alasan maksimal 500 karakter.',
        ]);

        $hasil = DB::transaction(function () use ($request, $id) {

            // Kunci baris agar tidak bisa ditolak dua kali atau bersamaan dengan persetujuan.
            $peminjaman = DB::table('peminjaman')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $peminjaman) {
                return [
                    'success' => false,
                    'message' => 'Data peminjaman tidak ditemukan.',
                ];
            }

            if ($peminjaman->status !== 'menunggu') {
                return [
                    'success' => false,
                    'message' => 'Peminjaman ini sudah diproses.',
                ];
            }

            DB::table('peminjaman')
                ->where('id', $id)
                ->where('status', 'menunggu')
                ->update([
                    'status' => 'ditolak',
                    'disetujui_oleh' => auth()->id(),
                    'alasan_penolakan' => $request->alasan_penolakan,
                    'tanggal_ditolak' => now(),
                    'updated_at' => now(),
                ]);

            return [
                'success' => true,
                'message' => 'Peminjaman '.$peminjaman->kode_peminjaman.' berhasil ditolak.',
            ];
        });

        return redirect()->back()->with(
            $hasil['success'] ? 'success' : 'error',
            $hasil['message']
        );
    }

    public function store(Request $request)
    {
        // Pastikan hanya peminjam yang dapat mengajukan
        if (auth()->user()->role !== 'peminjam') {
            abort(403, 'Anda tidak memiliki akses untuk mengajukan peminjaman.');
        }

        $request->validate([
            'alat_id' => 'required|integer|exists:alat,id',
            'jumlah' => 'required|integer|min:1',
            'tanggal_pinjam' => 'required|date|after_or_equal:today',
            'tanggal_kembali_rencana' => 'required|date|after_or_equal:tanggal_pinjam',
            'catatan' => 'nullable|string|max:1000',
            'foto_kondisi' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'alat_id.required' => 'Silakan pilih alat yang ingin dipinjam.',
            'alat_id.exists' => 'Alat yang dipilih tidak ditemukan.',
            'jumlah.required' => 'Jumlah alat wajib diisi.',
            'jumlah.min' => 'Jumlah peminjaman minimal 1.',
            'tanggal_pinjam.required' => 'Tanggal pinjam wajib diisi.',
            'tanggal_pinjam.after_or_equal' => 'Tanggal pinjam tidak boleh sebelum hari ini.',
            'tanggal_kembali_rencana.required' => 'Tanggal pengembalian wajib diisi.',
            'tanggal_kembali_rencana.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
            'foto_kondisi.required' => 'Foto kondisi alat wajib diunggah.',
            'foto_kondisi.image' => 'File harus berupa gambar.',
            'foto_kondisi.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto_kondisi.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        try {
            DB::transaction(function () use ($request) {

                // Kunci alat agar stok tidak bentrok saat pengajuan bersamaan
                $alat = DB::table('alat')
                    ->where('id', $request->alat_id)
                    ->lockForUpdate()
                    ->first();

                if (! $alat || ! $alat->is_active) {
                    throw new \RuntimeException('Alat tidak tersedia atau sudah dinonaktifkan.');
                }

                if ($alat->stok_tersedia < $request->jumlah) {
                    throw new \RuntimeException(
                        'Stok '.$alat->nama_alat.
                            ' tidak mencukupi. Tersedia: '.$alat->stok_tersedia
                    );
                }

                // Cegah pengajuan identik yang masih menunggu (klik ganda/retry).
                // Pengajuan dengan tanggal atau jumlah berbeda tetap diperbolehkan.
                $sudahMengajukan = DB::table('peminjaman')
                    ->join('detail_peminjaman', 'detail_peminjaman.peminjaman_id', '=', 'peminjaman.id')
                    ->where('peminjaman.pengguna_id', auth()->id())
                    ->where('peminjaman.status', 'menunggu')
                    ->where('peminjaman.tanggal_pinjam', $request->tanggal_pinjam)
                    ->where('peminjaman.tanggal_kembali_rencana', $request->tanggal_kembali_rencana)
                    ->where('detail_peminjaman.alat_id', $alat->id)
                    ->where('detail_peminjaman.jumlah', $request->jumlah)
                    ->exists();

                if ($sudahMengajukan) {
                    throw new \RuntimeException(
                        'Pengajuan yang sama sudah dikirim dan masih menunggu persetujuan.'
                    );
                }

                // Buat kode peminjaman unik
                do {
                    $kode = 'PJM-'.date('Ymd').'-'.strtoupper(Str::random(5));
                } while (
                    DB::table('peminjaman')
                        ->where('kode_peminjaman', $kode)
                        ->exists()
                );

                $fotoPath = null;
                if ($request->hasFile('foto_kondisi')) {
                    $foto = $request->file('foto_kondisi');
                    $folder = public_path('uploads/peminjaman');
                    if (! is_dir($folder)) {
                        mkdir($folder, 0755, true);
                    }
                    // Ekstensi dari tipe gambar terdeteksi, bukan nama berkas klien.
                    $ekstensi = in_array($foto->extension(), ['jpg', 'jpeg', 'png', 'webp'], true)
                        ? $foto->extension()
                        : 'jpg';
                    $namaFoto = Str::uuid().'.'.$ekstensi;
                    $foto->move($folder, $namaFoto);
                    $fotoPath = 'uploads/peminjaman/'.$namaFoto;
                }

                // Simpan data peminjaman
                $peminjamanId = DB::table('peminjaman')->insertGetId([
                    'kode_peminjaman' => $kode,
                    'pengguna_id' => auth()->id(),
                    'disetujui_oleh' => null,
                    'tanggal_pinjam' => $request->tanggal_pinjam,
                    'tanggal_kembali_rencana' => $request->tanggal_kembali_rencana,
                    'status' => 'menunggu',
                    'catatan' => $request->catatan,
                    'foto_kondisi' => $fotoPath,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Simpan detail alat
                DB::table('detail_peminjaman')->insert([
                    'peminjaman_id' => $peminjamanId,
                    'alat_id' => $alat->id,
                    'jumlah' => $request->jumlah,
                    'catatan' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Stok belum dikurangi.
                // Stok baru dikurangi ketika Admin/Petugas menyetujui.
            });

            return redirect()
                ->route('peminjaman.index')
                ->with('success', 'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan.');
        } catch (\RuntimeException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            // Kesalahan database tidak boleh tampil ke pengguna.
            report($e);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Pengajuan gagal diproses. Silakan coba lagi.');
        }
    }

    public function batalkan($id)
    {
        if (auth()->user()->role !== 'peminjam') {
            abort(403, 'Akses ditolak.');
        }

        try {
            DB::transaction(function () use ($id) {

                $peminjaman = DB::table('peminjaman')
                    ->where('id', $id)
                    ->where('pengguna_id', auth()->id())
                    ->lockForUpdate()
                    ->first();

                if (! $peminjaman) {
                    throw new \RuntimeException('Pengajuan tidak ditemukan.');
                }

                if ($peminjaman->status !== 'menunggu') {
                    throw new \RuntimeException(
                        'Pengajuan tidak dapat dibatalkan karena sudah diproses.'
                    );
                }

                DB::table('peminjaman')
                    ->where('id', $id)
                    ->update([
                        'status' => 'dibatalkan',
                        'updated_at' => now(),
                    ]);
            });

            return redirect()->route('peminjaman.index')
                ->with('success', 'Pengajuan peminjaman berhasil dibatalkan.');
        } catch (\RuntimeException $e) {
            return redirect()->route('peminjaman.index')
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('peminjaman.index')
                ->with('error', 'Pembatalan gagal diproses. Silakan coba lagi.');
        }
    }
}
