
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Ubah users menjadi pengguna
        |--------------------------------------------------------------------------
        */

        Schema::rename('users', 'pengguna');

        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('no_induk', 50)->nullable()->unique();
            $table->string('kelas', 100)->nullable();
            $table->string('jabatan', 100)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->boolean('is_active')->default(true);
        });

        /*
        |--------------------------------------------------------------------------
        | 2. Tabel kategori
        |--------------------------------------------------------------------------
        */

        Schema::create('kategori', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kategori', 30)->unique();
            $table->string('nama_kategori', 100);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | 3. Tabel alat
        |--------------------------------------------------------------------------
        */

        Schema::create('alat', function (Blueprint $table) {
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
        | 4. Tabel peminjaman
        |--------------------------------------------------------------------------
        */

        $statusPeminjaman = [
            'menunggu',
            'disetujui',
            'ditolak',
            'dipinjam',
            'selesai',
            'dibatalkan',
        ];

        Schema::create('peminjaman', function (Blueprint $table) use ($statusPeminjaman) {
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

            $table->enum('status', $statusPeminjaman)
                ->default('menunggu');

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
        | 5. Tabel detail_peminjaman
        |--------------------------------------------------------------------------
        */

        Schema::create('detail_peminjaman', function (Blueprint $table) {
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
        | 6. Tabel pengembalian
        |--------------------------------------------------------------------------
        */

        Schema::create('pengembalian', function (Blueprint $table) {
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
        | 7. Tabel detail_pengembalian
        |--------------------------------------------------------------------------
        */

        Schema::create('detail_pengembalian', function (Blueprint $table) {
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
        /*
        |--------------------------------------------------------------------------
        | Hapus tabel dengan urutan berdasarkan relasi foreign key
        |--------------------------------------------------------------------------
        */

        Schema::dropIfExists('detail_pengembalian');
        Schema::dropIfExists('pengembalian');
        Schema::dropIfExists('detail_peminjaman');
        Schema::dropIfExists('peminjaman');
        Schema::dropIfExists('alat');
        Schema::dropIfExists('kategori');

        /*
        |--------------------------------------------------------------------------
        | Kembalikan tabel pengguna menjadi users
        |--------------------------------------------------------------------------
        */

        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropUnique(['no_induk']);

            $table->dropColumn([
                'no_induk',
                'kelas',
                'jabatan',
                'no_hp',
                'alamat',
                'is_active',
            ]);
        });

        Schema::rename('pengguna', 'users');
    }
};
