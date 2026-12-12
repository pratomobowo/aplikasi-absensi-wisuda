<?php

namespace App\Services;

use App\Models\GraduationEvent;
use App\Models\TamuUndangan;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * QR dan kehadiran tamu undangan.
 *
 * QR tamu memakai enkripsi yang sama dengan QR wisudawan, dibedakan lewat
 * type = "tamu". Tamu hanya dicatat kehadirannya (satu kali), tanpa konsumsi.
 */
class TamuUndanganService
{
    public const TYPE = 'tamu';

    public const ERROR_NOT_FOUND = 'tamu_not_found';
    public const ERROR_INVALID_EVENT = 'tamu_invalid_event';
    public const ERROR_EVENT_NOT_ACTIVE = 'tamu_event_not_active';
    public const ERROR_DUPLICATE = 'tamu_duplicate';
    public const ERROR_NO_KONSUMSI = 'tamu_no_konsumsi';

    public const MESSAGES = [
        self::ERROR_NOT_FOUND => 'Data tamu undangan tidak ditemukan',
        self::ERROR_INVALID_EVENT => 'QR tamu ini bukan untuk acara tersebut',
        self::ERROR_EVENT_NOT_ACTIVE => 'Acara wisuda belum dimulai atau sudah berakhir',
        self::ERROR_DUPLICATE => 'Tamu ini sudah tercatat hadir',
        self::ERROR_NO_KONSUMSI => 'QR tamu undangan hanya untuk kehadiran, bukan konsumsi',
    ];

    public function __construct(protected QRCodeService $qrCodeService)
    {
    }

    /** Isi QR (terenkripsi) untuk seorang tamu. */
    public function qrPayload(TamuUndangan $tamu): string
    {
        return $this->qrCodeService->encryptQRData([
            'type' => self::TYPE,
            'tamu_id' => $tamu->id,
            'event_id' => $tamu->graduation_event_id,
        ]);
    }

    /** Gambar QR (data URI) untuk ditampilkan di undangan. */
    public function qrImage(TamuUndangan $tamu): string
    {
        // Kode pendek bila ada (QR longgar); QR terenkripsi lama tetap diterima scanner.
        return $this->qrCodeService->generateQRCode($tamu->qr_kode ?: $this->qrPayload($tamu));
    }

    public function isQrTamu(string $qrData): bool
    {
        return $this->decode($qrData) !== null;
    }

    /**
     * Proses hasil scan. Mengembalikan null bila QR ini bukan QR tamu, supaya
     * pemanggil meneruskannya ke alur wisudawan. Bentuk hasil sama dengan
     * AttendanceService::recordAttendance().
     *
     * @return array{success: bool, message: string, data: ?array, reason?: string}|null
     */
    public function scan(string $qrData, ?User $scanner = null): ?array
    {
        $data = $this->decode($qrData);

        if ($data === null) {
            return null;
        }

        $tamu = TamuUndangan::with('graduationEvent')->find((int) ($data['tamu_id'] ?? 0));

        if (! $tamu) {
            return $this->gagal(self::ERROR_NOT_FOUND);
        }

        if ((int) ($data['event_id'] ?? 0) !== (int) $tamu->graduation_event_id) {
            return $this->gagal(self::ERROR_INVALID_EVENT);
        }

        if (! $tamu->graduationEvent || ! $tamu->graduationEvent->is_active) {
            return $this->gagal(self::ERROR_EVENT_NOT_ACTIVE);
        }

        if (! $this->tandaiHadir($tamu, $scanner)) {
            $tamu->refresh();

            return $this->gagal(
                self::ERROR_DUPLICATE,
                "{$tamu->nama} sudah tercatat hadir pukul " . $tamu->hadir_at?->format('H:i')
            );
        }

        Log::info('TamuUndanganService: kehadiran tamu tercatat', [
            'tamu_id' => $tamu->id,
            'event_id' => $tamu->graduation_event_id,
            'scanner_id' => $scanner?->id,
        ]);

        return [
            'success' => true,
            'message' => 'Kehadiran tamu tercatat',
            'data' => [
                // Kunci mengikuti hasil scan wisudawan supaya tampilan scanner tidak perlu dibedakan.
                'mahasiswa_name' => $tamu->nama,
                'npm' => null,
                'ticket_id' => null,
                'role' => self::TYPE,
                'tamu_id' => $tamu->id,
                'keterangan' => implode(' - ', array_filter([$tamu->jabatan, $tamu->instansi])) ?: $tamu->kategori_label,
                'nomor_kursi' => $tamu->kelas_kursi_label,
                'scanned_at' => $tamu->hadir_at->format('Y-m-d H:i:s'),
            ],
        ];
    }

    /**
     * Catat kehadiran (scan atau manual oleh admin). Mengembalikan false bila
     * tamu sudah tercatat hadir. Aman terhadap dua scan yang bersamaan.
     */
    public function tandaiHadir(TamuUndangan $tamu, ?User $oleh = null): bool
    {
        $waktu = now();

        $berubah = TamuUndangan::whereKey($tamu->id)->whereNull('hadir_at')->update([
            'hadir_at' => $waktu,
            'scanned_by' => $oleh?->id,
            'updated_at' => $waktu,
        ]);

        if ($berubah === 1) {
            $tamu->hadir_at = $waktu;
            $tamu->scanned_by = $oleh?->id;
            $tamu->syncOriginal();
        }

        return $berubah === 1;
    }

    public function batalkanHadir(TamuUndangan $tamu): void
    {
        $tamu->forceFill(['hadir_at' => null, 'scanned_by' => null])->save();
    }

    /**
     * @return array{total: int, hadir: int, belum: int, per_kategori: array<string, array{total: int, hadir: int}>}
     */
    public function statistik(GraduationEvent $event): array
    {
        $rows = TamuUndangan::where('graduation_event_id', $event->id)
            ->selectRaw('kategori, count(*) as total, count(hadir_at) as hadir')
            ->groupBy('kategori')
            ->get();

        $perKategori = [];

        foreach ($rows as $row) {
            $perKategori[$row->kategori] = ['total' => (int) $row->total, 'hadir' => (int) $row->hadir];
        }

        $total = array_sum(array_column($perKategori, 'total'));
        $hadir = array_sum(array_column($perKategori, 'hadir'));

        return ['total' => $total, 'hadir' => $hadir, 'belum' => $total - $hadir, 'per_kategori' => $perKategori];
    }

    /** Isi QR bila ini QR tamu yang sah, selain itu null. */
    protected function decode(string $qrData): ?array
    {
        if ($qrData === '' || strlen($qrData) > 1000) {
            return null;
        }

        try {
            $data = $this->qrCodeService->decryptQRData($qrData);
        } catch (\Throwable) {
            return null;
        }

        // QR lama tanpa enkripsi tidak pernah dipakai untuk tamu.
        if (! is_array($data) || ($data['type'] ?? null) !== self::TYPE || ($data['_legacy'] ?? false)) {
            return null;
        }

        return $data;
    }

    protected function gagal(string $kode, ?string $pesan = null): array
    {
        return [
            'success' => false,
            'message' => $pesan ?? self::MESSAGES[$kode],
            'data' => null,
            'reason' => $kode,
        ];
    }
}
