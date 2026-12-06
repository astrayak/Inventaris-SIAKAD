<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventarisController extends Controller
{
    // HALAMAN DAFTAR INVENTARIS
    public function index(Request $request)
    {
        $totalAlat = DB::table('alat')->count();
        $totalStok = DB::table('alat')->sum('stok_total');
        $stokTersedia = DB::table('alat')->sum('stok_tersedia');

        $alatBaik = DB::table('alat')
            ->where('kondisi', 'baik')
            ->count();

        $alatRusak = DB::table('alat')
            ->whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])
            ->count();

        $kategori = DB::table('kategori')
            ->orderBy('nama_kategori')
            ->get();

        $query = DB::table('alat')
            ->leftJoin('kategori', 'alat.kategori_id', '=', 'kategori.id')
            ->select('alat.*', 'kategori.nama_kategori');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('alat.nama_alat', 'like', "%{$search}%")
                    ->orWhere('alat.kode_alat', 'like', "%{$search}%")
                    ->orWhere('alat.merk', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kondisi')) {
            $query->where('alat.kondisi', $request->kondisi);
        }

        if ($request->filled('kategori')) {
            $query->where('alat.kategori_id', $request->kategori);
        }

        if ($request->filled('stok')) {
            if ($request->stok === 'tersedia') {
                $query->where('alat.stok_tersedia', '>', 0);
            } elseif ($request->stok === 'habis') {
                $query->where('alat.stok_tersedia', '<=', 0);
            }
        }

        $inventaris = $query
            ->orderByDesc('alat.created_at')
            ->paginate(10)
            ->withQueryString();

        return view('inventaris.index', compact(
            'inventaris',
            'kategori',
            'totalAlat',
            'totalStok',
            'stokTersedia',
            'alatBaik',
            'alatRusak'
        ));
    }

    // HALAMAN FORM TAMBAH ALAT
    public function create()
    {
        $kategori = DB::table('kategori')
            ->where('is_active', 1)
            ->orderBy('nama_kategori')
            ->get();

        return view('inventaris.create', compact('kategori'));
    }

    // SIMPAN ALAT BARU
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_alat' => 'required|string|max:50|unique:alat,kode_alat',
            'nama_alat' => 'required|string|max:150',
            'kategori_id' => 'required|exists:kategori,id',
            'merk' => 'nullable|string|max:100',
            'spesifikasi' => 'nullable|string',
            'lokasi' => 'nullable|string|max:255',
            'kondisi' => 'required|in:baik,rusak_ringan,rusak_berat',
            'stok_total' => 'required|integer|min:0',
            'foto_alat' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'keterangan' => 'nullable|string',
        ], [
            'kode_alat.required' => 'Kode alat wajib diisi.',
            'kode_alat.unique' => 'Kode alat sudah digunakan.',
            'nama_alat.required' => 'Nama alat wajib diisi.',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori tidak valid.',
            'kondisi.required' => 'Kondisi alat wajib dipilih.',
            'stok_total.required' => 'Jumlah stok wajib diisi.',
            'stok_total.min' => 'Stok tidak boleh kurang dari 0.',
            'foto_alat.image' => 'File harus berupa gambar.',
            'foto_alat.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        // STOK AWAL SAMA DENGAN STOK TOTAL
        $fotoPath = null;

        if ($request->hasFile('foto_alat')) {
            $foto = $request->file('foto_alat');
            $folder = public_path('uploads/alat');

            if (! is_dir($folder)) {
                mkdir($folder, 0755, true);
            }

            // Ekstensi mengikuti hasil deteksi tipe gambar, bukan nama dari klien,
            // agar file unggahan di folder publik tidak pernah berekstensi skrip.
            $ekstensi = in_array($foto->extension(), ['jpg', 'jpeg', 'png', 'webp'], true)
                ? $foto->extension()
                : 'jpg';
            $namaFoto = Str::uuid().'.'.$ekstensi;
            $foto->move($folder, $namaFoto);

            $fotoPath = 'uploads/alat/'.$namaFoto;
        }

        DB::table('alat')->insert([
            'kode_alat' => $validated['kode_alat'],
            'nama_alat' => $validated['nama_alat'],
            'kategori_id' => $validated['kategori_id'],
            'merk' => $validated['merk'] ?? null,
            'spesifikasi' => $validated['spesifikasi'] ?? null,
            'lokasi' => $validated['lokasi'] ?? null,
            'kondisi' => $validated['kondisi'],
            'stok_total' => $validated['stok_total'],
            'stok_tersedia' => $validated['stok_total'],
            'foto_alat' => $fotoPath,
            'keterangan' => $validated['keterangan'] ?? null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('inventaris.index')
            ->with('success', 'Alat berhasil ditambahkan ke inventaris.');
    }

    // DETAIL BARANG
    public function show($id)
    {
        $alat = DB::table('alat')
            ->leftJoin('kategori', 'alat.kategori_id', '=', 'kategori.id')
            ->select('alat.*', 'kategori.nama_kategori')
            ->where('alat.id', $id)
            ->first();

        if (! $alat) {
            abort(404, 'Data alat tidak ditemukan.');
        }

        $peminjamanTerakhir = DB::table('detail_peminjaman as dp')
            ->join('peminjaman as p', 'p.id', '=', 'dp.peminjaman_id')
            ->join('pengguna as u', 'u.id', '=', 'p.pengguna_id')
            ->where('dp.alat_id', $id)
            ->select(
                'p.kode_peminjaman',
                'p.status',
                'p.tanggal_pinjam',
                'p.tanggal_kembali_rencana',
                'u.name as nama_peminjam',
                'dp.jumlah'
            )
            ->orderByDesc('p.id')
            ->limit(5)
            ->get();

        $riwayatStok = DB::table('pengelolaan_stok')
            ->where('alat_id', $id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('inventaris.show', compact('alat', 'peminjamanTerakhir', 'riwayatStok'));
    }

    // HALAMAN FORM EDIT ALAT
    public function edit(int $id): View
    {
        $alat = DB::table('alat')->where('id', $id)->first();

        if (! $alat) {
            abort(404, 'Data alat tidak ditemukan.');
        }

        $kategori = DB::table('kategori')
            ->orderBy('nama_kategori')
            ->get();

        return view('inventaris.create', compact('alat', 'kategori'));
    }

    // PERBARUI DATA ALAT
    public function update(Request $request, int $id): RedirectResponse
    {
        $alat = DB::table('alat')->where('id', $id)->first();

        if (! $alat) {
            abort(404, 'Data alat tidak ditemukan.');
        }

        $validated = $request->validate([
            'kode_alat' => 'required|string|max:50|unique:alat,kode_alat,'.$id,
            'nama_alat' => 'required|string|max:150',
            'kategori_id' => 'required|exists:kategori,id',
            'merk' => 'nullable|string|max:100',
            'spesifikasi' => 'nullable|string',
            'lokasi' => 'nullable|string|max:255',
            'kondisi' => 'required|in:baik,rusak_ringan,rusak_berat',
            'stok_total' => 'required|integer|min:0',
            'foto_alat' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'keterangan' => 'nullable|string',
        ], [
            'kode_alat.required' => 'Kode alat wajib diisi.',
            'kode_alat.unique' => 'Kode alat sudah digunakan.',
            'nama_alat.required' => 'Nama alat wajib diisi.',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori tidak valid.',
            'kondisi.required' => 'Kondisi alat wajib dipilih.',
            'stok_total.required' => 'Jumlah stok wajib diisi.',
            'stok_total.min' => 'Stok tidak boleh kurang dari 0.',
            'foto_alat.image' => 'File harus berupa gambar.',
            'foto_alat.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $dipinjam = max(0, (int) $alat->stok_total - (int) $alat->stok_tersedia);

        // Stok total tidak boleh turun di bawah unit yang masih dipinjam/ditangani,
        // agar stok tersedia tidak pernah menjadi angka semu.
        if ((int) $validated['stok_total'] < $dipinjam) {
            throw ValidationException::withMessages([
                'stok_total' => 'Stok total tidak boleh kurang dari '.$dipinjam.
                    ' unit yang masih dipinjam atau dalam penanganan.',
            ]);
        }

        $stokTersedia = (int) $validated['stok_total'] - $dipinjam;
        $fotoPath = $alat->foto_alat;

        if ($request->hasFile('foto_alat')) {
            $foto = $request->file('foto_alat');
            $folder = public_path('uploads/alat');

            if (! is_dir($folder)) {
                mkdir($folder, 0755, true);
            }

            // Ekstensi mengikuti hasil deteksi tipe gambar, bukan nama dari klien,
            // agar file unggahan di folder publik tidak pernah berekstensi skrip.
            $ekstensi = in_array($foto->extension(), ['jpg', 'jpeg', 'png', 'webp'], true)
                ? $foto->extension()
                : 'jpg';
            $namaFoto = Str::uuid().'.'.$ekstensi;
            $foto->move($folder, $namaFoto);

            if ($alat->foto_alat && str_starts_with($alat->foto_alat, 'uploads/alat/')) {
                $fotoLama = public_path($alat->foto_alat);
                if (is_file($fotoLama)) {
                    unlink($fotoLama);
                }
            }

            $fotoPath = 'uploads/alat/'.$namaFoto;
        }

        DB::table('alat')->where('id', $id)->update([
            'kode_alat' => $validated['kode_alat'],
            'nama_alat' => $validated['nama_alat'],
            'kategori_id' => $validated['kategori_id'],
            'merk' => $validated['merk'] ?? null,
            'spesifikasi' => $validated['spesifikasi'] ?? null,
            'lokasi' => $validated['lokasi'] ?? null,
            'kondisi' => $validated['kondisi'],
            'stok_total' => $validated['stok_total'],
            'stok_tersedia' => $stokTersedia,
            'foto_alat' => $fotoPath,
            'keterangan' => $validated['keterangan'] ?? null,
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('inventaris.index')
            ->with('success', 'Data alat berhasil diperbarui.');
    }

    // HAPUS ALAT
    public function destroy(int $id): RedirectResponse
    {
        $alat = DB::table('alat')->where('id', $id)->first();

        if (! $alat) {
            abort(404, 'Data alat tidak ditemukan.');
        }

        $masihDigunakan = DB::table('detail_peminjaman')->where('alat_id', $id)->exists()
            || DB::table('pengelolaan_stok')->where('alat_id', $id)->exists();

        if ($masihDigunakan) {
            return redirect()
                ->route('inventaris.index')
                ->with('error', 'Alat tidak dapat dihapus karena masih memiliki riwayat peminjaman atau pengelolaan stok.');
        }

        if ($alat->foto_alat && str_starts_with($alat->foto_alat, 'uploads/alat/')) {
            $foto = public_path($alat->foto_alat);
            if (is_file($foto)) {
                unlink($foto);
            }
        }

        DB::table('alat')->where('id', $id)->delete();

        return redirect()
            ->route('inventaris.index')
            ->with('success', 'Alat berhasil dihapus dari inventaris.');
    }
}
