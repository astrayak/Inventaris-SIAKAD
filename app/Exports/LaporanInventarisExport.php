<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanInventarisExport implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function collection(): Collection
    {
        $alat = DB::table('alat')
            ->where('is_active', true)
            ->orderBy('nama_alat')
            ->get();

        return $alat->map(function ($item) {
            return [
                'kode_alat' => $item->kode_alat,
                'nama_alat' => $item->nama_alat,
                'kategori_id' => $item->kategori_id,
                'merk' => $item->merk,
                'lokasi' => $item->lokasi,
                'kondisi' => $item->kondisi,
                'stok_total' => $item->stok_total,
                'stok_tersedia' => $item->stok_tersedia,
                'stok_dipinjam' => $item->stok_total - $item->stok_tersedia,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Kode Alat',
            'Nama Alat',
            'ID Kategori',
            'Merk',
            'Lokasi',
            'Kondisi',
            'Stok Total',
            'Stok Tersedia',
            'Stok Dipinjam',
        ];
    }

    public function title(): string
    {
        return 'Laporan Inventaris';
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '2563EB'],
                ],
            ],
        ];
    }
}