<?php

namespace App\Jobs;

use App\Services\SiakadService;
use App\Services\SiakadSyncService;
use App\Services\SyncOtomatis;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Menyimpan seluruh wisudawan satu periode dari SIAKAD ke database.
 *
 * Data yang sudah diambil saat pratinjau dititipkan di cache (kunci dataKey()).
 * Bila cache itu sudah hilang, job mengambil ulang dari SIAKAD.
 */
class SyncSiakadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 3600;
    public array $backoff = [60, 180, 300];
    public bool $failOnTimeout = true;

    /**
     * @param  array{download_photo?: bool, overwrite_photo?: bool, create_event?: bool, lengkapi?: list<string>}  $options
     */
    public function __construct(
        public string $jobId,
        public string $periode,
        public array $options = [],
    ) {
    }

    public static function dataKey(string $jobId): string
    {
        return "siakad_sync_data_{$jobId}";
    }

    public static function progressKey(string $jobId): string
    {
        return "siakad_sync_{$jobId}";
    }

    public function handle(SiakadService $siakad, SiakadSyncService $sync): void
    {
        $downloadPhoto = (bool) ($this->options['download_photo'] ?? false);
        $overwritePhoto = (bool) ($this->options['overwrite_photo'] ?? false);
        $createEvent = (bool) ($this->options['create_event'] ?? true);

        $stats = ['created' => 0, 'updated' => 0, 'failed' => 0, 'photo_downloaded' => 0];
        $logs = ["[INFO] Periode: {$this->periode}"];

        // Job berjalan di background: boleh menunggu lama bila SIAKAD membatasi request.
        $siakad->sabar();

        $rows = Cache::get(self::dataKey($this->jobId));
        $lengkapi = (array) ($this->options['lengkapi'] ?? []);

        if (! is_array($rows)) {
            $logs[] = '[INFO] Mengambil data dari SIAKAD...';
            $this->updateProgress(0, 0, 'Mengambil data dari SIAKAD...', $stats, $logs);
            $logs = [];

            $rows = $siakad->fetchWisudawan($this->periode);
        } elseif (! empty($lengkapi)) {
            $logs[] = '[INFO] Menyusulkan data pelengkap yang gagal diambil saat pratinjau...';
            $this->updateProgress(0, count($rows), 'Melengkapi data dari SIAKAD...', $stats, $logs);
            $logs = [];

            $rows = $siakad->lengkapi($rows, $this->periode, $lengkapi);

            // Simpan hasilnya supaya percobaan ulang job tidak mengambil lagi dari SIAKAD.
            Cache::put(self::dataKey($this->jobId), $rows, now()->addHours(6));

            if (empty($siakad->sumberGagal())) {
                $logs[] = '[INFO] Data pelengkap berhasil disusulkan';
            }
        }

        foreach ($siakad->warnings() as $warning) {
            $logs[] = "[WARN] {$warning}";
        }

        $total = count($rows);
        $logs[] = "[INFO] Memulai sinkronisasi {$total} wisudawan";
        $logs[] = '[INFO] Foto: ' . ($downloadPhoto ? ($overwritePhoto ? 'unduh ulang semua' : 'hanya yang belum punya foto') : 'tidak diunduh');
        $logs[] = '[INFO] Acara wisuda dari jadwal SIAKAD: ' . ($createEvent ? 'ya' : 'tidak');

        try {
            $referensi = $sync->syncReferensi();
            $logs[] = "[INFO] Referensi diperbarui: {$referensi['fakultas']} fakultas, {$referensi['program_studi']} program studi";
        } catch (\Throwable $e) {
            $logs[] = '[WARN] Referensi fakultas/prodi tidak diperbarui: ' . $e->getMessage();
        }

        $this->updateProgress(0, $total, 'Processing...', $stats, $logs);

        foreach ($rows as $index => $row) {
            $logs = [];
            $nim = $row['nim'] ?? '?';
            $nomor = $index + 1;

            try {
                $mahasiswa = $sync->upsertMahasiswa($row, $createEvent);

                if ($mahasiswa->wasRecentlyCreated) {
                    $stats['created']++;
                    $logs[] = "[CREATE] {$nomor}/{$total} {$nim} - {$mahasiswa->nama}";
                } else {
                    $stats['updated']++;
                    $logs[] = "[UPDATE] {$nomor}/{$total} {$nim} - {$mahasiswa->nama}";
                }

                if (empty($row['judul_skripsi'])) {
                    $logs[] = "[WARN] Judul tugas akhir kosong di SIAKAD untuk {$nim}";
                }

                if ($downloadPhoto) {
                    $hasil = $sync->syncFoto($mahasiswa, $overwritePhoto);

                    if ($hasil === 'downloaded') {
                        $stats['photo_downloaded']++;
                        $logs[] = "[PHOTO] Foto diunduh untuk {$nim}";
                    } elseif ($hasil === 'unavailable') {
                        $logs[] = "[PHOTO] Foto tidak tersedia untuk {$nim}";
                    }
                }
            } catch (\Throwable $e) {
                $stats['failed']++;
                $logs[] = "[ERROR] Gagal memproses {$nim}: {$e->getMessage()}";
                Log::error('Gagal sync mahasiswa: ' . $e->getMessage(), ['nim' => $nim]);
            }

            $this->updateProgress($nomor, $total, 'Processing...', $stats, $logs);
        }

        Cache::forget(self::dataKey($this->jobId));

        SyncOtomatis::catatHasil($this->jobId, true, $stats);

        $this->updateProgress($total, $total, 'Completed', $stats, [
            '[DONE] Sinkronisasi selesai',
            "[SUMMARY] Baru: {$stats['created']} | Update: {$stats['updated']} | Foto: {$stats['photo_downloaded']} | Gagal: {$stats['failed']}",
        ]);
    }

    private function updateProgress(int $current, int $total, string $status, array $stats, array $logs = []): void
    {
        $existing = Cache::get(self::progressKey($this->jobId));
        $allLogs = array_slice(array_merge($existing['logs'] ?? [], $logs), -200);

        Cache::put(self::progressKey($this->jobId), [
            'current' => $current,
            'total' => $total,
            'percentage' => $total > 0 ? round(($current / $total) * 100, 1) : 0,
            'status' => $status,
            'stats' => $stats,
            'logs' => $allLogs,
            'updated_at' => now()->toIso8601String(),
        ], now()->addMinutes(60));
    }

    public function failed(\Throwable $exception): void
    {
        $existing = Cache::get(self::progressKey($this->jobId)) ?? [];
        $logs = $existing['logs'] ?? [];
        $logs[] = '[FATAL] Job gagal: ' . $exception->getMessage();

        Cache::put(self::progressKey($this->jobId), [
            'current' => $existing['current'] ?? 0,
            'total' => $existing['total'] ?? 0,
            'percentage' => $existing['percentage'] ?? 0,
            'status' => 'Failed',
            'stats' => $existing['stats'] ?? [],
            'error' => $exception->getMessage(),
            'logs' => $logs,
            'updated_at' => now()->toIso8601String(),
        ], now()->addMinutes(60));

        SyncOtomatis::catatHasil($this->jobId, false, $existing['stats'] ?? [], $exception->getMessage());

        Log::error('SyncSiakadJob failed', ['job_id' => $this->jobId, 'error' => $exception->getMessage()]);
    }
}
