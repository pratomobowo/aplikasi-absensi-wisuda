<?php

namespace App\Exports;

use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use App\Models\TamuUndangan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Events\BeforeWriting;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * Laporan satu acara wisuda dalam satu berkas: Rekap, Wisudawan, Tamu, dan Konsumsi.
 */
class LaporanAcaraExport implements WithEvents, WithMultipleSheets
{
    private const WAKTU = 'Y-m-d H:i:s';

    /**
     * @param  array{event: GraduationEvent, ringkasan: array, wisudawan: Collection<int, Mahasiswa>, tamu: Collection<int, TamuUndangan>}  $laporan
     *                                                                                                                                      hasil LaporanAcaraService::susun()
     */
    public function __construct(private array $laporan)
    {
    }

    public function sheets(): array
    {
        return [
            $this->rekap(),
            $this->wisudawan(),
            $this->tamu(),
            $this->konsumsi(),
        ];
    }

    /**
     * Lembar-lembarnya memasang pengikat nilai sendiri (teks tetap teks). Pengikat itu berlaku
     * global, jadi dikembalikan ke bawaan begitu semua sel selesai diisi.
     */
    public function registerEvents(): array
    {
        return [
            BeforeWriting::class => fn () => Cell::setValueBinder(
                app(config('excel.value_binder.default', DefaultValueBinder::class))
            ),
        ];
    }

    private function rekap(): LembarLaporan
    {
        /** @var GraduationEvent $event */
        $event = $this->laporan['event'];
        $r = $this->laporan['ringkasan'];

        $baris = [];
        $tebal = [];
        $judul = function (array $isi) use (&$baris, &$tebal) {
            $baris[] = $isi;
            $tebal[] = count($baris);
        };

        $judul(['Laporan Acara Wisuda']);
        $baris[] = ['Acara', $event->name];
        $baris[] = ['Tanggal', $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY')];
        $baris[] = ['Tempat', $event->location_name];
        $baris[] = ['Dibuat pada', now()->format(self::WAKTU)];
        $baris[] = [null];

        $judul(['Wisudawan']);
        $baris[] = ['Jumlah wisudawan', $r['wisudawan']['total']];
        $baris[] = ['Hadir', $r['wisudawan']['hadir']];
        $baris[] = ['Belum hadir', $r['wisudawan']['belum']];
        $baris[] = ['Persentase hadir (%)', $r['wisudawan']['persen']];

        if ($r['pendamping'] > 0) {
            $baris[] = ['Scan pendamping', $r['pendamping']];
        }

        if ($r['arsip']['total'] > 0) {
            $baris[] = ['Catatan', $r['arsip']['total'].' tiket arsip tanpa data wisudawan ikut dihitung di angka di atas, tetapi tidak ada di daftar nama.'];
        }

        $baris[] = [null];

        $judul(['Tamu Undangan']);
        $baris[] = ['Diundang', $r['tamu']['total']];
        $baris[] = ['Hadir', $r['tamu']['hadir']];
        $baris[] = ['Belum hadir', $r['tamu']['belum']];
        $baris[] = ['Persentase hadir (%)', $r['tamu']['persen']];

        if ($r['tamu']['per_kategori']) {
            $baris[] = [null];
            $judul(['Kategori tamu', 'Diundang', 'Hadir', 'Belum hadir']);

            foreach ($r['tamu']['per_kategori'] as $kategori) {
                $baris[] = [$kategori['label'], $kategori['total'], $kategori['hadir'], $kategori['total'] - $kategori['hadir']];
            }
        }

        $baris[] = [null];

        $judul(['Konsumsi', 'Sudah ambil', 'Belum ambil']);
        if ($r['konsumsi']['ada_pagi']) {
            $baris[] = ['Konsumsi pagi', $r['konsumsi']['pagi'], $r['konsumsi']['belum_pagi']];
        }
        $baris[] = [$r['konsumsi']['ada_pagi'] ? 'Konsumsi siang' : 'Konsumsi', $r['konsumsi']['siang'], $r['konsumsi']['belum_siang']];
        $baris[] = [null];

        $judul(['Program studi', 'Jenjang', 'Wisudawan', 'Hadir', 'Belum hadir', 'Persentase hadir (%)']);

        foreach ($r['prodi'] as $prodi) {
            $baris[] = [$prodi['program_studi'], $prodi['jenjang'], $prodi['total'], $prodi['hadir'], $prodi['belum'], $prodi['persen']];
        }

        $daftar = $this->laporan['wisudawan'];
        $hadir = $daftar->whereNotNull('hadir_at')->count();
        $judul(['Jumlah', null, $daftar->count(), $hadir, $daftar->count() - $hadir, \App\Services\LaporanAcaraService::persen($hadir, $daftar->count())]);

        return new LembarLaporan('Rekap', $baris, $tebal);
    }

    private function wisudawan(): LembarLaporan
    {
        $baris = [['No', 'NPM', 'Nama', 'Program studi', 'Jenjang', 'Nomor kursi', 'Kehadiran', 'Waktu hadir']];

        foreach ($this->laporan['wisudawan']->values() as $i => $m) {
            $baris[] = [
                $i + 1,
                (string) $m->npm,
                $m->nama,
                $m->program_studi,
                $m->jenjang,
                $m->nomor_kursi !== null ? (string) $m->nomor_kursi : null,
                $m->hadir_at ? 'Hadir' : 'Belum hadir',
                $m->hadir_at?->format(self::WAKTU),
            ];
        }

        return new LembarLaporan('Wisudawan', $baris);
    }

    private function tamu(): LembarLaporan
    {
        $baris = [['No', 'Nama', 'Jabatan', 'Instansi', 'Kategori', 'Kelas kursi', 'Kehadiran', 'Waktu hadir', 'Dicatat oleh']];

        foreach ($this->laporan['tamu']->values() as $i => $tamu) {
            $baris[] = [
                $i + 1,
                $tamu->nama,
                $tamu->jabatan,
                $tamu->instansi,
                $tamu->kategori_label,
                $tamu->kelas_kursi_label,
                $tamu->sudahHadir() ? 'Hadir' : 'Belum hadir',
                $tamu->hadir_at?->format(self::WAKTU),
                $tamu->sudahHadir() ? ($tamu->scanner?->name ?? '-') : null,
            ];
        }

        return new LembarLaporan('Tamu', $baris);
    }

    private function konsumsi(): LembarLaporan
    {
        $adaPagi = $this->laporan['ringkasan']['konsumsi']['ada_pagi'] ?? true;
        $baris = [$adaPagi
            ? ['No', 'NPM', 'Nama', 'Program studi', 'Konsumsi pagi', 'Waktu ambil pagi', 'Konsumsi siang', 'Waktu ambil siang']
            : ['No', 'NPM', 'Nama', 'Program studi', 'Konsumsi', 'Waktu ambil']];

        foreach ($this->laporan['wisudawan']->values() as $i => $m) {
            if (! $adaPagi) {
                $baris[] = [
                    $i + 1,
                    (string) $m->npm,
                    $m->nama,
                    $m->program_studi,
                    $m->konsumsi_siang_at ? 'Sudah' : 'Belum',
                    $m->konsumsi_siang_at?->format(self::WAKTU),
                ];

                continue;
            }

            $baris[] = [
                $i + 1,
                (string) $m->npm,
                $m->nama,
                $m->program_studi,
                $m->konsumsi_pagi_at ? 'Sudah' : 'Belum',
                $m->konsumsi_pagi_at?->format(self::WAKTU),
                $m->konsumsi_siang_at ? 'Sudah' : 'Belum',
                $m->konsumsi_siang_at?->format(self::WAKTU),
            ];
        }

        return new LembarLaporan('Konsumsi', $baris);
    }
}
