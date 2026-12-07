<?php

namespace App\Jobs;

use App\Services\SiakadService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Mengambil seluruh wisudawan satu periode dari SIAKAD untuk pratinjau.
 *
 * Berjalan di background supaya halaman admin tidak menunggu puluhan detik dan
 * tidak putus di tengah jalan. Hasilnya dititipkan di cache (dataKey()) untuk
 * ditampilkan di halaman pratinjau dan dipakai lagi oleh SyncSiakadJob, sehingga
 * data tidak diambil dua kali dari SIAKAD.
 */
class PreviewSiakadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Berapa lama hasil pratinjau disimpan sebelum harus diambil ulang (menit). */
    public const TTL_MENIT = 30;

    /** Batas waktu pengambilan data; SIAKAD yang sedang membatasi request tidak ditunggu tanpa akhir. */
    public const BATAS_DETIK = 240;

    public int $tries = 1;
    public int $timeout = 300;

    public function __construct(
        public string $jobId,
        public int $userId,
        public string $periode,
    ) {
    }

    /** Hasil pratinjau milik satu admin untuk satu periode. */
    public static function dataKey(int $userId, string $periode): string
    {
        return "siakad_preview_{$userId}_{$periode}";
    }

    /** Status satu pratinjau (queued, running, done, failed). */
    public static function statusKey(string $jobId): string
    {
        return "siakad_preview_job_{$jobId}";
    }

    /** Pratinjau yang sedang berjalan untuk admin dan periode ini, supaya klik ulang tidak memulai yang baru. */
    public static function aktifKey(int $userId, string $periode): string
    {
        return "siakad_preview_aktif_{$userId}_{$periode}";
    }

    public static function status(string $jobId): ?array
    {
        $status = Cache::get(self::statusKey($jobId));

        return is_array($status) ? $status : null;
    }

    /**
     * Catat status pratinjau; kolom yang tidak disebut dipertahankan.
     */
    public static function tulisStatus(string $jobId, array $data): void
    {
        $status = array_merge(self::status($jobId) ?? [], $data, ['updated_at' => now()->toIso8601String()]);
        $total = (int) ($status['total'] ?? 0);
        $status['percentage'] = $status['status'] === 'done' ? 100 : ($total > 0 ? (int) floor(($status['selesai'] ?? 0) / $total * 100) : 0);

        Cache::put(self::statusKey($jobId), $status, now()->addMinutes(self::TTL_MENIT + 30));
    }

    public function handle(SiakadService $siakad): void
    {
        $mulai = microtime(true);

        self::tulisStatus($this->jobId, ['status' => 'running', 'pesan' => 'Mengambil data dari SIAKAD…', 'mulai_at' => now()->toIso8601String()]);

        try {
            $rows = $siakad->within(self::BATAS_DETIK)
                ->onProgress(fn (int $selesai, int $total) => self::tulisStatus($this->jobId, [
                    'pesan' => 'Mengambil data dari SIAKAD…',
                    'selesai' => $selesai,
                    'total' => $total,
                ]))
                ->fetchWisudawan($this->periode);
        } catch (\Throwable $e) {
            $this->gagal('Gagal mengambil data: ' . $e->getMessage());

            return;
        }

        if (empty($rows)) {
            $this->gagal('Tidak ada data kelulusan di SIAKAD untuk periode ' . $this->periode);

            return;
        }

        $durasi = round(microtime(true) - $mulai, 1);

        Cache::put(self::dataKey($this->userId, $this->periode), [
            'rows' => $rows,
            'missing' => $siakad->sumberGagal(),
            'warnings' => $siakad->warnings(),
            'diambil_at' => now()->toIso8601String(),
            'durasi' => $durasi,
        ], now()->addMinutes(self::TTL_MENIT));

        self::tulisStatus($this->jobId, ['status' => 'done', 'pesan' => 'Selesai', 'durasi' => $durasi]);
        Cache::forget(self::aktifKey($this->userId, $this->periode));

        Log::info('[SIAKAD] pratinjau selesai', ['periode' => $this->periode, 'jumlah' => count($rows), 'detik' => $durasi]);
    }

    public function failed(\Throwable $exception): void
    {
        $this->gagal('Gagal mengambil data: ' . $exception->getMessage());
    }

    private function gagal(string $pesan): void
    {
        self::tulisStatus($this->jobId, ['status' => 'failed', 'pesan' => $pesan]);
        Cache::forget(self::aktifKey($this->userId, $this->periode));

        Log::warning('[SIAKAD] pratinjau gagal', ['periode' => $this->periode, 'error' => $pesan]);
    }
}
