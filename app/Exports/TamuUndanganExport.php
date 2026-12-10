<?php

namespace App\Exports;

use App\Models\TamuUndangan;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Daftar tamu beserta tautan undangannya (untuk dibagikan) dan status kehadiran.
 */
class TamuUndanganExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{
    /**
     * @param  \Illuminate\Database\Eloquent\Builder<TamuUndangan>  $query
     */
    public function __construct(private $query)
    {
    }

    public function collection()
    {
        return $this->query->orderBy('kategori')->orderBy('nama')->get()->map(fn (TamuUndangan $tamu) => [
            $tamu->nama,
            $tamu->jabatan,
            $tamu->instansi,
            $tamu->kategori,
            $tamu->kelas_kursi_label,
            $tamu->email,
            $tamu->phone,
            $tamu->catatan,
            $tamu->link,
            $tamu->sudahHadir() ? 'Hadir' : 'Belum hadir',
            $tamu->hadir_at?->format('Y-m-d H:i:s'),
        ]);
    }

    public function headings(): array
    {
        return [...TamuUndanganTemplateExport::HEADINGS, 'link_undangan', 'status', 'waktu_hadir'];
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
