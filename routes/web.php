<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventarisController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengelolaanStokController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.process');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:register')
        ->name('register.process');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    /*
    |--------------------------------------------------------------------------
    | Profil dan riwayat pribadi
    |--------------------------------------------------------------------------
    */
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/foto', [ProfilController::class, 'updateFoto'])->name('profil.foto.update');
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');

    /*
    |--------------------------------------------------------------------------
    | Inventaris
    | Semua pengguna dapat melihat daftar dan detail alat, sedangkan
    | penambahan dan perubahan data hanya untuk admin dan petugas.
    |--------------------------------------------------------------------------
    */
    Route::get('/inventaris', [InventarisController::class, 'index'])->name('inventaris.index');
    Route::get('/inventaris/{id}', [InventarisController::class, 'show'])->whereNumber('id')->name('inventaris.show');

    Route::middleware('can:manage-inventaris')->group(function () {
        Route::get('/inventaris/create', [InventarisController::class, 'create'])->name('inventaris.create');
        Route::post('/inventaris', [InventarisController::class, 'store'])->name('inventaris.store');
        Route::get('/inventaris/{id}/edit', [InventarisController::class, 'edit'])->whereNumber('id')->name('inventaris.edit');
        Route::put('/inventaris/{id}', [InventarisController::class, 'update'])->whereNumber('id')->name('inventaris.update');
        Route::delete('/inventaris/{id}', [InventarisController::class, 'destroy'])->whereNumber('id')->name('inventaris.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Kategori (hanya admin dan petugas)
    |--------------------------------------------------------------------------
    */
    Route::middleware('can:manage-inventaris')->group(function () {
        Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
        Route::get('/kategori/create', [KategoriController::class, 'create'])->name('kategori.create');
        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::get('/kategori/{id}/edit', [KategoriController::class, 'edit'])->whereNumber('id')->name('kategori.edit');
        Route::put('/kategori/{id}', [KategoriController::class, 'update'])->whereNumber('id')->name('kategori.update');
        Route::delete('/kategori/{id}', [KategoriController::class, 'destroy'])->whereNumber('id')->name('kategori.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Peminjaman
    | Peminjam mengajukan dan membatalkan pengajuannya sendiri, sedangkan
    | persetujuan dan penolakan hanya untuk admin dan petugas.
    |--------------------------------------------------------------------------
    */
    Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::post('/peminjaman/ajukan', [PeminjamanController::class, 'store'])->name('peminjaman.store');
    Route::post('/peminjaman/{id}/batalkan', [PeminjamanController::class, 'batalkan'])->whereNumber('id')->name('peminjaman.batalkan');

    Route::middleware('can:manage-inventaris')->group(function () {
        Route::post('/peminjaman/{id}/setujui', [PeminjamanController::class, 'setujui'])->whereNumber('id')->name('peminjaman.setujui');
        Route::post('/peminjaman/{id}/tolak', [PeminjamanController::class, 'tolak'])->whereNumber('id')->name('peminjaman.tolak');
    });

    /*
    |--------------------------------------------------------------------------
    | Pengembalian (hanya admin dan petugas)
    |--------------------------------------------------------------------------
    */
    Route::middleware('can:manage-inventaris')->group(function () {
        Route::get('/pengembalian', [PengembalianController::class, 'index'])->name('pengembalian.index');
        Route::get('/peminjaman/{id}/pengembalian', [PengembalianController::class, 'create'])->whereNumber('id')->name('peminjaman.pengembalian');
        Route::post('/peminjaman/{id}/pengembalian', [PengembalianController::class, 'store'])->whereNumber('id')->name('peminjaman.pengembalian.store');
    });

    /*
    |--------------------------------------------------------------------------
    | Pengelolaan stok (hanya admin dan petugas)
    |--------------------------------------------------------------------------
    */
    Route::middleware('can:manage-inventaris')->group(function () {
        Route::get('/pengelolaan-stok', [PengelolaanStokController::class, 'index'])->name('pengelolaan-stok.index');
        Route::post('/pengelolaan-stok/{id}/mulai-perbaikan', [PengelolaanStokController::class, 'mulaiPerbaikan'])->whereNumber('id')->name('pengelolaan-stok.mulai-perbaikan');
        Route::post('/pengelolaan-stok/{id}/selesai-perbaikan', [PengelolaanStokController::class, 'selesaiPerbaikan'])->whereNumber('id')->name('pengelolaan-stok.selesai-perbaikan');
        Route::post('/pengelolaan-stok/{id}/ubah-rusak-berat', [PengelolaanStokController::class, 'ubahRusakBerat'])->whereNumber('id')->name('pengelolaan-stok.ubah-rusak-berat');
    });

    /*
    |--------------------------------------------------------------------------
    | Administrasi (admin)
    |--------------------------------------------------------------------------
    */
    Route::middleware('admin')->group(function () {
        Route::resource('users', UserController::class);
        Route::post('/users/{user}/status', [UserController::class, 'toggleStatus'])
            ->name('users.status');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export-excel', [LaporanController::class, 'exportExcel'])->name('laporan.exportExcel');

        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    });
});
