<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Satu lembar (sheet) laporan: baris apa adanya, dengan beberapa baris ditebalkan.
 *
 * Teks selalu ditulis sebagai teks, sehingga NPM tidak berubah menjadi angka dan isi yang
 * diawali "=" tidak dijalankan sebagai rumus. Angka 0 tetap ditulis (bukan sel kosong).
 */
class LembarLaporan extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison, WithStyles, WithTitle
{
    /**
     * @param  array<int, array<int, mixed>>  $baris
     * @param  array<int, int>  $barisTebal  nomor baris (mulai dari 1) yang ditebalkan
     */
    public function __construct(private string $judul, private array $baris, private array $barisTebal = [1])
    {
    }

    public function array(): array
    {
        return $this->baris;
    }

    public function title(): string
    {
        return $this->judul;
    }

    public function styles(Worksheet $sheet)
    {
        $gaya = [];

        foreach ($this->barisTebal as $nomor) {
            $gaya[$nomor] = ['font' => ['bold' => true]];
        }

        return $gaya;
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
