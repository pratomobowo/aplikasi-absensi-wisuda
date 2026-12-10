<?php

namespace App\Exports;

use App\Models\Mahasiswa;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MahasiswaExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting
{
    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Mahasiswa>|null  $query  query yang sudah difilter; null berarti semua mahasiswa
     * @param  int|null  $eventId  acara yang sedang difilter; link undangan diambil dari tiket acara ini
     */
    public function __construct(private $query = null, private ?int $eventId = null)
    {
    }

    /**
     * Link undangan lengkap: tiket acara yang difilter, lalu tiket acara wisudawan itu,
     * lalu tiket terbaru. Kosong bila belum punya tiket.
     */
    private function linkUndangan(Mahasiswa $mahasiswa): string
    {
        $tiket = $mahasiswa->graduationTickets->filter(fn ($t) => ! empty($t->magic_link_token));
        $acara = $this->eventId ?? $mahasiswa->graduation_event_id;

        $pilihan = ($acara ? $tiket->firstWhere('graduation_event_id', $acara) : null)
            ?? ($this->eventId ? null : $tiket->sortByDesc('id')->first());

        return $pilihan ? route('invitation.show', ['token' => $pilihan->magic_link_token]) : '';
    }

    /**
     * Get mahasiswa data collection for export
     *
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return ($this->query ?? Mahasiswa::query())->orderBy('nama', 'asc')
            ->with(['graduationTickets:id,mahasiswa_id,graduation_event_id,magic_link_token', 'susulanDariEvent:id,name'])
            ->get()
            ->map(function ($mahasiswa) {
                return [
                    $mahasiswa->npm,
                    $mahasiswa->nama,
                    $mahasiswa->program_studi,
                    number_format($mahasiswa->ipk, 2, '.', ''),
                    $mahasiswa->yudisium ?? '',
                    $mahasiswa->email ?? '',
                    $mahasiswa->phone ?? '',
                    $mahasiswa->nomor_kursi ?? '',
                    $mahasiswa->judul_skripsi ?? '',
                    $this->linkUndangan($mahasiswa),
                    $mahasiswa->isSusulan() ? 'Susulan dari ' . ($mahasiswa->susulanDariEvent?->name ?? 'periode sebelumnya') : '',
                ];
            });
    }

    /**
     * Define the column headings (sesuai dengan template import)
     *
     * @return array
     */
    public function headings(): array
    {
        return [
            'npm',
            'nama',
            'program_studi',
            'ipk',
            'yudisium',
            'email',
            'phone',
            'nomor_kursi',
            'judul_skripsi',
            'link_undangan',
            'keterangan',
        ];
    }

    /**
     * Apply styles to the worksheet (bold header sesuai template)
     *
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    /**
     * Format columns as text to prevent Excel conversion (sesuai template)
     *
     * @return array
     */
    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT, // NPM column
            'G' => NumberFormat::FORMAT_TEXT, // Phone column
            'H' => NumberFormat::FORMAT_TEXT, // Nomor Kursi column
        ];
    }
}
