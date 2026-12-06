<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function updateFoto(Request $request)
    {
        $request->validate([
            'foto_profil' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'foto_profil.required' => 'Silakan pilih foto terlebih dahulu.',
            'foto_profil.image' => 'File harus berupa gambar.',
            'foto_profil.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto_profil.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $pengguna = auth()->user();

        // Simpan foto baru terlebih dahulu
        $fotoBaru = $request->file('foto_profil')
            ->store('foto-profil', 'public');

        // Hapus foto lama setelah foto baru berhasil tersimpan
        if ($pengguna->foto_profil) {
            Storage::disk('public')->delete($pengguna->foto_profil);
        }

        $pengguna->foto_profil = $fotoBaru;
        $pengguna->save();

        return redirect()
            ->route('profil.index')
            ->with('success', 'Foto profil berhasil diperbarui!');
    }

    public function index()
    {
        $pengguna = Auth::user();

        return view('profil.index', compact('pengguna'));
    }

    public function update(Request $request)
    {
        $pengguna = Auth::user();

        // Perubahan email adalah perubahan identitas sensitif: wajib verifikasi
        // password saat ini agar sesi yang dibajak tidak bisa mengganti email.
        $emailBerubah = $request->input('email') !== $pengguna->email;

        // VALIDASI SEMUA DATA
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('pengguna', 'email')->ignore($pengguna->id),
            ],

            'no_induk' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('pengguna', 'no_induk')->ignore($pengguna->id),
            ],
            'kelas' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:1000'],

            // Validasi foto profil
            'foto_profil' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

            'current_password' => [Rule::requiredIf($emailBerubah), 'current_password'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'no_induk.unique' => 'Nomor induk sudah digunakan oleh akun lain.',
            'current_password.required' => 'Masukkan password saat ini untuk mengubah email.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'foto_profil.image' => 'File harus berupa gambar.',
            'foto_profil.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto_profil.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        // UPDATE DATA PROFIL
        $pengguna->name = $validated['name'];
        $pengguna->email = $validated['email'];
        $pengguna->no_induk = $validated['no_induk'] ?? null;
        $pengguna->kelas = $validated['kelas'] ?? null;
        $pengguna->jabatan = $validated['jabatan'] ?? null;
        $pengguna->no_hp = $validated['no_hp'] ?? null;
        $pengguna->alamat = $validated['alamat'] ?? null;

        // UPLOAD FOTO PROFIL
        if ($request->hasFile('foto_profil')) {

            // Simpan foto baru terlebih dahulu
            $fotoBaru = $request->file('foto_profil')
                ->store('foto-profil', 'public');

            // Hapus foto lama setelah foto baru berhasil tersimpan
            if ($pengguna->foto_profil) {
                Storage::disk('public')->delete($pengguna->foto_profil);
            }

            // Simpan path foto baru
            $pengguna->foto_profil = $fotoBaru;
        }

        // SIMPAN PERUBAHAN
        $pengguna->save();

        return redirect()
            ->route('profil.index')
            ->with('success', 'Profil berhasil diperbarui.');
    }
}
