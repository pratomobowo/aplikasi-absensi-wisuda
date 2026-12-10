<?php

namespace App\Services;

use App\Jobs\PreviewSiakadJob;
use App\Jobs\SyncSiakadJob;
use App\Models\GraduationEvent;
use App\Models\Pengaturan;
use Cron\CronExpression;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sync SIAKAD terjadwal: SIAKAD tidak memberi tahu perubahan data, jadi aplikasi
 * mengambil ulang data periode yang dipilih admin secara berkala (lihat JADWAL).
 * Isinya sama dengan sync massal manual: data akademik, biodata, dan foto baru
 * atau foto yang diganti mahasiswa di SIFORTER (tanpa menimpa paksa).
 */
class SyncOtomatis
{
    /** Setiap 3 jam pukul 06.00–21.00 WIB. */
    public const JADWAL = '0 6-21/3 * * *';

    public const AKTIF = 'sync_otomatis_aktif';
    public const PERIODE = 'sync_otomatis_periode';
    public const TERAKHIR = 'sync_otomatis_terakhir';
    public const HASIL = 'sync_otomatis_hasil';

    public const AWALAN_JOB = 'otomatis-';

    /**
     * @return array{aktif: bool, periode: ?string, terakhir: ?array, hasil: ?array, berikutnya: Carbon, jam: list<string>}
     */
    public static function status(): array
    {
        $p = Pengaturan::ambil([self::AKTIF, self::PERIODE, self::TERAKHIR, self::HASIL]);
        $cron = new CronExpression(self::JADWAL);
        $berikutnya = Carbon::instance($cron->getNextRunDate(now()));

        // Jam-jam jalan dalam sehari, untuk ditampilkan ke admin ("06.00, 09.00, …").
        $jam = collect(range(0, 23))
            ->map(fn (int $j) => today()->setTime($j, 0))
            ->filter(fn (Carbon $waktu) => $cron->isDue($waktu))
            ->map(fn (Carbon $waktu) => $waktu->format('H.i'))
            ->values()
            ->all();

        return [
            'aktif' => $p[self::AKTIF] === '1',
            'periode' => $p[self::PERIODE],
            'terakhir' => $p[self::TERAKHIR] ? json_decode($p[self::TERAKHIR], true) : null,
            'hasil' => $p[self::HASIL] ? json_decode($p[self::HASIL], true) : null,
            'berikutnya' => $berikutnya,
            'jam' => $jam,
        ];
    }

    /** Alasan sync otomatis tidak dijalankan sekarang; null bila boleh jalan. */
    public static function alasanLewati(): ?string
    {
        $status = self::status();

        if (! $status['aktif']) {
            return 'Sync otomatis dimatikan';
        }

        if (! $status['periode']) {
            return 'Periode belum diatur';
        }

        // Hari pelaksanaan: data dibekukan supaya tidak berubah di tengah acara dan server fokus ke scanner.
        if (GraduationEvent::where('status', 'active')->whereDate('date', today())->exists()) {
            return 'Hari pelaksanaan wisuda';
        }

        $berjalan = DB::table('jobs')
            ->where(fn ($q) => $q->where('payload', 'like', '%SyncSiakadJob%')->orWhere('payload', 'like', '%PreviewSiakadJob%'))
            ->exists();

        if ($berjalan) {
            return 'Sync atau pratinjau lain sedang berjalan';
        }

        return null;
    }

    /** @return array{dijalankan: bool, pesan: string, job_id: ?string} */
    public static function jalankan(): array
    {
        $alasan = self::alasanLewati();
        $jobId = null;

        if ($alasan === null) {
            $periode = self::status()['periode'];
            $jobId = self::AWALAN_JOB . Str::uuid();

            SyncSiakadJob::dispatch($jobId, $periode, [
                'download_photo' => true,
                'overwrite_photo' => false,
                'create_event' => true,
            ]);
        }

        $hasil = [
            'dijalankan' => $alasan === null,
            'pesan' => $alasan ?? 'Sync periode ' . self::status()['periode'] . ' dimulai',
            'job_id' => $jobId,
        ];

        Pengaturan::simpan([self::TERAKHIR => json_encode($hasil + ['waktu' => now()->toIso8601String()])]);

        return $hasil;
    }

    /** Dipanggil SyncSiakadJob saat sync otomatis selesai atau gagal. */
    public static function catatHasil(string $jobId, bool $berhasil, array $stats = [], ?string $galat = null): void
    {
        if (! str_starts_with($jobId, self::AWALAN_JOB)) {
            return;
        }

        Pengaturan::simpan([self::HASIL => json_encode([
            'job_id' => $jobId,
            'berhasil' => $berhasil,
            'stats' => $stats,
            'galat' => $galat ? Str::limit($galat, 200) : null,
            'selesai' => now()->toIso8601String(),
        ])]);
    }
}
