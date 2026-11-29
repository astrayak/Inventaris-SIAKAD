<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KategoriController extends Controller
{
    // DAFTAR KATEGORI
    public function index(Request $request)
    {
        $query = DB::table('kategori')
            ->leftJoin('alat', 'kategori.id', '=', 'alat.kategori_id')
            ->select(
                'kategori.*',
                DB::raw('COUNT(alat.id) as total_barang')
            )
            ->groupBy(
                'kategori.id',
                'kategori.kode_kategori',
                'kategori.nama_kategori',
                'kategori.deskripsi',
                'kategori.is_active',
                'kategori.created_at',
                'kategori.updated_at'
            );

        // SEARCH
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('kategori.nama_kategori', 'like', "%{$search}%")
                    ->orWhere('kategori.kode_kategori', 'like', "%{$search}%");
            });
        }

        $kategori = $query
            ->orderBy('kategori.nama_kategori')
            ->paginate(10)
            ->withQueryString();

        $totalKategori = DB::table('kategori')->count();

        $totalBarang = DB::table('alat')->count();

        $kategoriAktif = DB::table('kategori')
            ->where('is_active', 1)
            ->count();

        return view('kategori.index', compact(
            'kategori',
            'totalKategori',
            'totalBarang',
            'kategoriAktif'
        ));
    }

    // FORM TAMBAAH KATEGORI
    public function create()
    {
        return redirect()->route('kategori.index');
    }

    // SIMPAN KATEGORI
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_kategori' => 'required|string|max:50|unique:kategori,kode_kategori',
            'nama_kategori' => 'required|string|max:100|unique:kategori,nama_kategori',
            'deskripsi' => 'nullable|string|max:500',
        ], [
            'kode_kategori.required' => 'Kode kategori wajib diisi.',
            'kode_kategori.unique' => 'Kode kategori sudah digunakan.',
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        DB::table('kategori')->insert([
            'kode_kategori' => $validated['kode_kategori'],
            'nama_kategori' => $validated['nama_kategori'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    // FORM EDIT KATEGORI
    public function edit($id)
    {
        return redirect()->route('kategori.index');
    }

    // UPDATE KATEGORI
    public function update(Request $request, $id)
    {
        $kategori = DB::table('kategori')
            ->where('id', $id)
            ->first();

        if (!$kategori) {
            abort(404);
        }

        $validated = $request->validate([
            'kode_kategori' => 'required|string|max:50|unique:kategori,kode_kategori,' . $id,
            'nama_kategori' => 'required|string|max:100|unique:kategori,nama_kategori,' . $id,
            'deskripsi' => 'nullable|string|max:500',
        ]);

        DB::table('kategori')
            ->where('id', $id)
            ->update([
                'kode_kategori' => $validated['kode_kategori'],
                'nama_kategori' => $validated['nama_kategori'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    // HAPUS KATEGORI
    public function destroy($id)
    {
        $kategori = DB::table('kategori')
            ->where('id', $id)
            ->first();

        if (!$kategori) {
            abort(404);
        }

        // Cegah kategori dihapus jika masih digunakan oleh alat
        $jumlahAlat = DB::table('alat')
            ->where('kategori_id', $id)
            ->count();

        if ($jumlahAlat > 0) {
            return redirect()
                ->route('kategori.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh barang inventaris.');
        }

        DB::table('kategori')
            ->where('id', $id)
            ->delete();

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }
}