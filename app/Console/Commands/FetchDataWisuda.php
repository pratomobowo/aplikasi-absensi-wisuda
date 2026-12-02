<?php

namespace App\Console\Commands;

use App\Models\Mahasiswa;
use App\Services\SiakadService;
use App\Services\SiakadSyncService;
use Illuminate\Console\Command;

class FetchDataWisuda extends Command
{
    protected $signature = 'wisuda:fetch
        {--periode= : Periode akademik kelulusan, contoh: 20252}
        {--skip-foto : Lewati download foto}
        {--overwrite-foto : Download ulang foto yang sudah ada}
        {--skip-event : Jangan buat/tautkan acara wisuda dari jadwal SIAKAD}
        {--referensi : Hanya perbarui referensi fakultas dan program studi}
        {--dry-run : Hanya tampilkan ringkasan, tidak menyimpan apa pun}';

    protected $description = 'Ambil data wisudawan (kelulusan, tugas akhir, biodata, referensi, foto) dari API SIAKAD Sevima';

    public function handle(SiakadService $siakad, SiakadSyncService $sync): int
    {
        if ($this->option('referensi')) {
            $hasil = $sync->syncReferensi();
            $this->info("Referensi diperbarui: {$hasil['fakultas']} fakultas, {$hasil['program_studi']} program studi.");

            return Command::SUCCESS;
        }

        $periode = (string) $this->option('periode');

        if (! preg_match('/^\d{5}$/', $periode)) {
            $this->error('Opsi --periode wajib diisi dengan kode periode 5 digit, contoh: --periode=20252');
            $this->line('Periode terbaru di SIAKAD:');

            foreach (array_slice($siakad->fetchPeriode(), 0, 8) as $item) {
                $this->line("  {$item['id']}  {$item['nama']}");
            }

            return Command::FAILURE;
        }

        $this->info("Mengambil data wisudawan periode {$periode} dari SIAKAD...");
        $rows = $siakad->sabar()->fetchWisudawan($periode);

        foreach ($siakad->warnings() as $warning) {
            $this->warn($warning);
        }

        if (empty($rows)) {
            $this->error('Tidak ada data kelulusan untuk periode ini.');

            return Command::FAILURE;
        }

        $ringkasan = $sync->summarize($rows);
        $this->info("Total: {$ringkasan['total']} lulusan ({$ringkasan['new']} baru, {$ringkasan['existing']} sudah ada)");

        foreach ($ringkasan['kelengkapan'] as $label => $jumlah) {
            $this->line("  {$label}: {$jumlah}/{$ringkasan['total']}");
        }

        foreach ($ringkasan['jadwal'] as $jadwal) {
            $acara = $jadwal['event'] ? "acara #{$jadwal['event']->id}" : 'acara baru';
            $this->line("  Jadwal: {$jadwal['nama']} {$jadwal['tanggal']} ({$jadwal['jumlah']} lulusan, {$acara})");
        }

        if ($this->option('dry-run')) {
            return Command::SUCCESS;
        }

        if (! $this->confirm('Lanjut simpan ke database?')) {
            return Command::SUCCESS;
        }

        try {
            $sync->syncReferensi();
        } catch (\Throwable $e) {
            $this->warn('Referensi fakultas/prodi tidak diperbarui: ' . $e->getMessage());
        }

        $bar = $this->output->createProgressBar(count($rows));
        $bar->start();

        $stats = ['created' => 0, 'updated' => 0, 'failed' => 0, 'foto' => 0];

        foreach ($rows as $row) {
            try {
                $mahasiswa = $sync->upsertMahasiswa($row, ! $this->option('skip-event'));
                $stats[$mahasiswa->wasRecentlyCreated ? 'created' : 'updated']++;

                if (! $this->option('skip-foto')
                    && $sync->syncFoto($mahasiswa, (bool) $this->option('overwrite-foto')) === 'downloaded') {
                    $stats['foto']++;
                }
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->newLine();
                $this->warn("Gagal memproses {$row['nim']}: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Selesai! {$stats['created']} baru, {$stats['updated']} diperbarui, {$stats['foto']} foto diunduh, {$stats['failed']} gagal. Total mahasiswa: " . Mahasiswa::count());

        return $stats['failed'] > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
