<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();

            // Identitas sekolah
            $table->string('nama_sekolah')->default('Inventaris Sekolah');
            $table->string('logo')->nullable();
            $table->string('alamat')->nullable();
            $table->string('email')->nullable();
            $table->string('telepon')->nullable();
            $table->string('website')->nullable();

            // Informasi aplikasi
            $table->string('nama_aplikasi')->default('Sistem Inventaris');
            $table->text('deskripsi')->nullable();

            // Pengaturan tambahan
            $table->string('warna_tema')->default('#2563eb');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
    }
};