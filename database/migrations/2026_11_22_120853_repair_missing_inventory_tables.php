<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel yang hilang saja, sehingga migrasi ini aman dijalankan
     * pada database baru maupun database yang sudah memiliki tabelnya.
     */
    public function up(): void
    {
        $buatJikaBelumAda = function (string $tabel, Closure $definisi): void {
            if (! Schema::hasTable($tabel)) {
                Schema::create($tabel, $definisi);
            }
        };

        /*
        |--------------------------------------------------------------------------
        | 1. KATEGORI
        |--------------------------------------------------------------------------
        */

        $buatJikaBelumAda('kategori', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kategori', 30)->unique();
            $table->string('nama_kategori', 100);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | 2. ALAT
        |--------------------------------------------------------------------------
        */

        $buatJikaBelumAda('alat', function (Blueprint $table) {
            $table->id();

            $table->string('kode_alat', 50)->unique();
            $table->string('nama_alat', 150);

            $table->foreignId('kategori_id')
                ->constrained('kategori')
                ->restrictOnDelete();

            $table->string('merk', 100)->nullable();
            $table->text('spesifikasi')->nullable();
            $table->string('lokasi', 150)->nullable();

            $table->enum('kondisi', [
                'baik',
                'rusak_ringan',
                'rusak_berat',
            ])->default('baik');

            $table->unsignedInteger('stok_total')->default(0);
            $table->unsignedInteger('stok_tersedia')->default(0);

            $table->string('foto_alat')->nullable();
            $table->text('keterangan')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('nama_alat');
            $table->index('kondisi');
        });

        /*
        |--------------------------------------------------------------------------
        | 3. PEMINJAMAN
        |--------------------------------------------------------------------------
        */

        $buatJikaBelumAda('peminjaman', function (Blueprint $table) {
            $table->id();

            $table->string('kode_peminjaman', 50)->unique();

            $table->foreignId('pengguna_id')
                ->constrained('pengguna')
                ->restrictOnDelete();

            $table->foreignId('disetujui_oleh')
                ->nullable()
                ->constrained('pengguna')
                ->nullOnDelete();

            $table->date('tanggal_pinjam');
            $table->date('tanggal_kembali_rencana');

            $table->enum('status', [
                'menunggu',
                'disetujui',
                'ditolak',
                'dipinjam',
                'selesai',
                'dibatalkan',
            ])->default('menunggu');

            $table->text('catatan')->nullable();
            $table->text('alasan_penolakan')->nullable();

            $table->timestamp('tanggal_disetujui')->nullable();
            $table->timestamp('tanggal_ditolak')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('tanggal_pinjam');
            $table->index('tanggal_kembali_rencana');
        });

        /*
        |--------------------------------------------------------------------------
        | 4. DETAIL PEMINJAMAN
        |--------------------------------------------------------------------------
        */

        $buatJikaBelumAda('detail_peminjaman', function (Blueprint $table) {
            $table->id();

            $table->foreignId('peminjaman_id')
                ->constrained('peminjaman')
                ->restrictOnDelete();

            $table->foreignId('alat_id')
                ->constrained('alat')
                ->restrictOnDelete();

            $table->unsignedInteger('jumlah');
            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->index('alat_id');
        });

        /*
        |--------------------------------------------------------------------------
        | 5. PENGEMBALIAN
        |--------------------------------------------------------------------------
        */

        $buatJikaBelumAda('pengembalian', function (Blueprint $table) {
            $table->id();

            $table->string('kode_pengembalian', 50)->unique();

            $table->foreignId('peminjaman_id')
                ->constrained('peminjaman')
                ->restrictOnDelete();

            $table->foreignId('diproses_oleh')
                ->nullable()
                ->constrained('pengguna')
                ->nullOnDelete();

            $table->date('tanggal_pengembalian');

            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->index('tanggal_pengembalian');
        });

        /*
        |--------------------------------------------------------------------------
        | 6. DETAIL PENGEMBALIAN
        |--------------------------------------------------------------------------
        */

        $buatJikaBelumAda('detail_pengembalian', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengembalian_id')
                ->constrained('pengembalian')
                ->cascadeOnDelete();

            $table->foreignId('detail_peminjaman_id')
                ->constrained('detail_peminjaman')
                ->restrictOnDelete();

            $table->unsignedInteger('jumlah_dikembalikan');

            $table->enum('kondisi_setelah', [
                'baik',
                'rusak_ringan',
                'rusak_berat',
            ])->default('baik');

            $table->decimal('denda', 12, 2)->default(0);

            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->index('detail_peminjaman_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pengembalian');
        Schema::dropIfExists('pengembalian');
        Schema::dropIfExists('detail_peminjaman');
        Schema::dropIfExists('peminjaman');
        Schema::dropIfExists('alat');
        Schema::dropIfExists('kategori');
    }
};
