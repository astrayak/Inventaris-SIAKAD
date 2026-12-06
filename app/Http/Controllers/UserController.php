<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        // Pencarian pengguna
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('no_induk', 'like', '%'.$search.'%');
            });
        }

        // Filter role
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        // Filter status akun
        if ($request->filled('status')) {
            $query->where('is_active', $request->status);
        }

        // Daftar pengguna
        $pengguna = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Statistik pengguna
        $totalAdmin = User::where('role', 'admin')->count();
        $totalPetugas = User::where('role', 'petugas')->count();
        $totalPeminjam = User::where('role', 'peminjam')->count();
        $totalAktif = User::where('is_active', true)->count();
        $totalNonaktif = User::where('is_active', false)->count();

        return view('users.index', compact(
            'pengguna',
            'totalAdmin',
            'totalPetugas',
            'totalPeminjam',
            'totalAktif',
            'totalNonaktif'
        ));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:pengguna,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'petugas', 'peminjam'])],
            'no_induk' => ['nullable', 'string', 'max:50', 'unique:pengguna,no_induk'],
            'kelas' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:1000'],
        ]);

        User::create([
            ...$validated,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function show(User $user)
    {
        $totalPeminjaman = $user->peminjaman()->count();

        $peminjamanAktif = $user->peminjaman()
            ->whereIn('status', ['disetujui', 'dipinjam'])
            ->count();

        $peminjamanSelesai = $user->peminjaman()
            ->where('status', 'selesai')
            ->count();

        $peminjamanTerakhir = $user->peminjaman()
            ->latest()
            ->take(5)
            ->get();

        return view('users.show', compact(
            'user',
            'totalPeminjaman',
            'peminjamanAktif',
            'peminjamanSelesai',
            'peminjamanTerakhir'
        ));
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                Rule::unique('pengguna', 'email')->ignore($user->id),
            ],
            'role' => ['required', Rule::in(['admin', 'petugas', 'peminjam'])],
            'no_induk' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('pengguna', 'no_induk')->ignore($user->id),
            ],
            'kelas' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        // Cegah admin menurunkan role atau menonaktifkan akunnya sendiri.
        if ($user->id === auth()->id()) {
            $validated['role'] = 'admin';
        }

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        return back()->with('success', 'Status pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        // Jangan menghapus akun yang masih memiliki riwayat peminjaman.
        if ($user->peminjaman()->exists()) {
            return back()->with('error', 'Pengguna memiliki riwayat peminjaman. Nonaktifkan akun jika tidak digunakan.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
