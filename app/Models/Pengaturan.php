<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'nama_sekolah',
        'logo',
        'alamat',
        'email',
        'telepon',
        'website',
        'nama_aplikasi',
        'deskripsi',
        'warna_tema',
        'denda_per_hari',
    ];
}
