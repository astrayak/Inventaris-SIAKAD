<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Mengisi total denda pada header pengembalian dari rincian alatnya.
     *
     * Sebelumnya controller hanya menyimpan denda pada detail_pengembalian,
     * sehingga halaman riwayat menampilkan Rp 0 untuk transaksi lama.
     */
    public function up(): void
    {
        DB::table('pengembalian')
            ->where('denda', 0)
            ->update([
                'denda' => DB::raw(
                    '(select coalesce(sum(dpg.denda), 0)
                      from detail_pengembalian dpg
                      where dpg.pengembalian_id = pengembalian.id)'
                ),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Perbaikan data tidak dibalik karena nilai awalnya memang tidak benar.
    }
};
