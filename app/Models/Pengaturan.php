<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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

    /**
     * URL logo yang dipakai sidebar, halaman masuk, dan favicon.
     * Kembali ke lambang bawaan bila logo unggahan tidak ada.
     */
    public function logoUrl(): string
    {
        if ($this->logo && Storage::disk('public')->exists($this->logo)) {
            // Versi ikut waktu ubah agar browser tidak memakai favicon lama.
            return asset('storage/'.$this->logo).'?v='.($this->updated_at?->timestamp ?? 0);
        }

        return asset('image/logoi.svg');
    }

    /**
     * MIME type logo aktif untuk atribut type pada favicon.
     */
    public function logoMimeType(): string
    {
        if (! $this->logo || ! Storage::disk('public')->exists($this->logo)) {
            return 'image/svg+xml';
        }

        return match (strtolower(pathinfo($this->logo, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };
    }
}
