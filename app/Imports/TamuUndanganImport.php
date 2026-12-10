<?php

namespace App\Imports;

use App\Models\TamuUndangan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import tamu undangan dari Excel ke satu acara wisuda.
 * Tamu dengan nama dan instansi yang sama di acara itu diperbarui, bukan digandakan,
 * sehingga file yang sama aman diimport ulang (QR dan tautan lama tetap berlaku).
 */
class TamuUndanganImport implements ToCollection, WithHeadingRow
{
    public int $dibuat = 0;
    public int $diperbarui = 0;

    /** @var list<string> */
    public array $gagal = [];

    public function __construct(private int $graduationEventId)
    {
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $baris = $index + 2; // baris 1 adalah judul kolom
            $nama = $this->teks($row['nama'] ?? null);

            if ($nama === null) {
                // Baris kosong dilewati diam-diam; baris berisi tanpa nama dilaporkan.
                if ($row->filter(fn ($v) => $this->teks($v) !== null)->isNotEmpty()) {
                    $this->gagal[] = "Baris {$baris}: kolom nama kosong";
                }

                continue;
            }

            $email = $this->teks($row['email'] ?? null);

            if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->gagal[] = "Baris {$baris}: email \"{$email}\" tidak valid, dikosongkan";
                $email = null;
            }

            $instansi = $this->teks($row['instansi'] ?? null);
            $kelasIsian = $this->teks($row['kelas_kursi'] ?? null);
            $kelas = TamuUndangan::normalisasiKelasKursi($kelasIsian);

            if ($kelas === false) {
                $this->gagal[] = "Baris {$baris}: kelas kursi \"{$kelasIsian}\" tidak dikenal (isi VVIP atau VIP), dikosongkan";
                $kelas = null;
            }

            $tamu = TamuUndangan::where('graduation_event_id', $this->graduationEventId)
                ->where('nama', $nama)
                ->where(fn ($q) => $instansi === null ? $q->whereNull('instansi') : $q->where('instansi', $instansi))
                ->first() ?? new TamuUndangan(['graduation_event_id' => $this->graduationEventId]);

            $tamu->exists ? $this->diperbarui++ : $this->dibuat++;

            $tamu->fill([
                'nama' => $nama,
                'jabatan' => $this->teks($row['jabatan'] ?? null),
                'instansi' => $instansi,
                'kategori' => TamuUndangan::normalisasiKategori($this->teks($row['kategori'] ?? null)),
                'kelas_kursi' => $kelas,
                'email' => $email,
                'phone' => $this->teks($row['phone'] ?? null, 20),
                'catatan' => $this->teks($row['catatan'] ?? null),
            ])->save();
        }
    }

    private function teks(mixed $value, int $max = 255): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : mb_substr($text, 0, $max);
    }
}
