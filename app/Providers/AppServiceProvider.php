<?php

namespace App\Providers;

use App\Models\Pengaturan;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view): void {
            $view->with('sekolah', once(fn () => Pengaturan::query()->first()));
        });

        Gate::define('manage-inventaris', function ($user): bool {
            return in_array($user->role, ['admin', 'petugas'], true);
        });

        /*
        |--------------------------------------------------------------------------
        | Batas percobaan login
        |--------------------------------------------------------------------------
        | Dihitung per kombinasi email + IP, bukan per IP saja, agar satu jaringan
        | sekolah (satu IP publik) tidak mengunci semua pengguna lain.
        */
        RateLimiter::for('login', function (Request $request): Limit {
            $email = Str::lower(trim((string) $request->input('email')));

            return Limit::perMinute(6)->by($email.'|'.$request->ip());
        });

        /*
        |--------------------------------------------------------------------------
        | Batas pembuatan akun
        |--------------------------------------------------------------------------
        | Pendaftaran terbuka untuk umum, jadi dibatasi per alamat IP agar satu
        | sumber tidak dapat membanjiri tabel pengguna dengan akun palsu.
        */
        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });
    }
}
