<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TamuUndanganTemplateExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize
{
    public const HEADINGS = ['nama', 'jabatan', 'instansi', 'kategori', 'nomor_kursi', 'email', 'phone', 'catatan'];

    public function array(): array
    {
        return [
            ['Dr. H. Contoh Nama, M.Si.', 'Kepala Dinas Pendidikan', 'Pemerintah Provinsi Jawa Barat', 'pejabat', 'VIP-01', 'contoh@example.com', '081234567890', ''],
            ['Prof. Dr. Contoh Senat, M.T.', 'Anggota Senat', 'Universitas Sangga Buana YPKP', 'senat', 'S-05', '', '', ''],
            ['Contoh Mitra, S.E.', 'Direktur', 'PT Mitra Contoh', 'mitra', '', '', '', 'Kolom kategori: pejabat, senat, mitra, atau lainnya'],
        ];
    }

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
