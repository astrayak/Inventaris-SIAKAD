<?php

namespace App\Providers;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
    }
}
