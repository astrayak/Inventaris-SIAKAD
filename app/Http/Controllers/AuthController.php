<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    // CATAT AKTIVITAS LOGIN
    private function catatLogin($user, Request $request)
    {
        DB::table('log_login')->insert([
            'pengguna_id' => $user->id,
            'nama_pengguna' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'ip_address' => $request->ip(),
            'login_at' => now(),
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $credentials['is_active'] = true;

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Bersihkan role lama dari session
            $request->session()->forget('role');

            // CATAT LOGIN BERHASIL
            $this->catatLogin(Auth::user(), $request);

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali!');
        }

        return back()
            ->withErrors([
                'email' => 'Email atau password salah, atau akun Anda tidak aktif.',
            ])
            ->onlyInput('email');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:pengguna,email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'peminjam',
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        // CATAT LOGIN PERTAMA SETELAH REGISTRASI
        $this->catatLogin($user, $request);

        return redirect()->route('dashboard')
            ->with('success', 'Registrasi berhasil. Selamat datang!');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda berhasil keluar.');
    }
}
