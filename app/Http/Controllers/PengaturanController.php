<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class PengaturanController extends Controller
{
    /**
     * Menampilkan halaman pengaturan
     */
    public function index()
    {
        $pengaturan = Pengaturan::first();

        // Buat data default jika tabel masih kosong
        if (! $pengaturan) {
            $pengaturan = Pengaturan::create([
                'nama_sekolah' => 'Inventaris Sekolah',
                'nama_aplikasi' => 'Sistem Inventaris',
                'warna_tema' => '#2563eb',
                'denda_per_hari' => 1000,
            ]);
        }

        return view('pengaturan.index', compact('pengaturan'));
    }

    /**
     * Menyimpan perubahan pengaturan
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_sekolah' => 'required|string|max:255',
            'nama_aplikasi' => 'required|string|max:255',
            'alamat' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'telepon' => 'nullable|string|max:30',
            'website' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
            'warna_tema' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'denda_per_hari' => 'required|integer|min:0|max:1000000',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'warna_tema.regex' => 'Warna tema harus berupa kode hex, contoh #1746C5.',
        ]);

        $pengaturan = Pengaturan::first();

        if (! $pengaturan) {
            $pengaturan = new Pengaturan;
        }

        // Hanya kolom yang lolos validasi yang disimpan.
        $data = Arr::except($validated, ['logo']);

        // Upload logo baru jika tersedia
        if ($request->hasFile('logo')) {
            if ($pengaturan->logo && Storage::disk('public')->exists($pengaturan->logo)) {
                Storage::disk('public')->delete($pengaturan->logo);
            }

            $data['logo'] = $request->file('logo')
                ->store('logo-sekolah', 'public');
        }

        $pengaturan->fill($data);
        $pengaturan->save();

        return redirect()
            ->route('pengaturan.index')
            ->with('success', 'Pengaturan berhasil diperbarui.');
    }
}
