<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengelolaan_stok', function (Blueprint $table) {
            $table->id();

            // Barang yang sedang dikelola
            $table->foreignId('alat_id')
                ->constrained('alat')
                ->cascadeOnDelete();

            // Asal barang dari proses pengembalian
            $table->foreignId('detail_pengembalian_id')
                ->nullable()
                ->constrained('detail_pengembalian')
                ->nullOnDelete();

            // Jumlah barang yang ditangani
            $table->unsignedInteger('jumlah');

            // Kondisi barang saat masuk pengelolaan
            $table->enum('kondisi_awal', [
                'rusak_ringan',
                'rusak_berat'
            ]);

            // Status proses pengelolaan
            $table->enum('status_penanganan', [
                'menunggu',
                'dalam_perbaikan',
                'selesai',
                'dibuang'
            ])->default('menunggu');

            // Keputusan petugas
            $table->enum('keputusan', [
                'perbaiki',
                'ubah_rusak_berat',
                'buang'
            ])->nullable();

            // Catatan pengelolaan
            $table->text('catatan')->nullable();

            // Petugas yang menangani
            $table->foreignId('diproses_oleh')
                ->nullable()
                ->constrained('pengguna')
                ->nullOnDelete();

            // Waktu penyelesaian
            $table->timestamp('tanggal_selesai')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengelolaan_stok');
    }
};