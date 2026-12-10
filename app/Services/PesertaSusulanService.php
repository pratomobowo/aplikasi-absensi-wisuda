<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Peserta susulan: lulusan yang di SIAKAD terdaftar di periode wisuda sebelumnya
 * (periodenya tidak boleh diubah) tetapi mengikuti acara wisuda yang lebih baru.
 */
class PesertaSusulanService
{
    /** Data SIAKAD hasil pengecekan dipakai lagi saat admin menyimpan, supaya tidak meminta ulang. */
    private const CACHE_MENIT = 15;

    public function __construct(
        private SiakadService $siakad,
        private SiakadSyncService $sync,
        private TicketService $tiket,
    ) {
    }

    /**
     * Acara yang bisa menerima peserta susulan: belum selesai dan belum lewat.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, GraduationEvent>
     */
    public static function acaraTujuan()
    {
        return GraduationEvent::where('status', '!=', 'completed')
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->get();
    }

    /**
     * Periksa apakah NIM boleh menjadi peserta susulan di acara tujuan.
     *
     * @return array{nim: string, row: ?array, mahasiswa: ?Mahasiswa, asal: ?GraduationEvent, masalah: ?string}
     */
    public function periksa(string $nim, GraduationEvent $tujuan, bool $pakaiCache = false): array
    {
        $kunci = 'susulan:siakad:' . $nim;
        $row = $pakaiCache ? Cache::get($kunci) : null;

        if (! is_array($row)) {
            $row = $this->siakad->fetchWisudawanByNim($nim);

            if ($row) {
                Cache::put($kunci, $row, now()->addMinutes(self::CACHE_MENIT));
            }
        }

        $hasil = ['nim' => $nim, 'row' => $row, 'mahasiswa' => Mahasiswa::where('npm', $nim)->first(), 'asal' => null, 'masalah' => null];

        if (! $row) {
            $hasil['masalah'] = 'NIM ini tidak ditemukan di data kelulusan SIAKAD.';

            return $hasil;
        }

        $mahasiswa = $hasil['mahasiswa'];
        $asal = $this->sync->findEvent($row['wisuda'] ?? []);

        if (! $asal && $mahasiswa?->graduation_event_id && $mahasiswa->graduation_event_id !== $tujuan->id) {
            $asal = $mahasiswa->graduationEvent;
        }

        $hasil['asal'] = $asal;

        if ($asal?->id === $tujuan->id) {
            $hasil['masalah'] = "Di SIAKAD wisudawan ini memang terdaftar di {$tujuan->name}. Tidak perlu susulan, cukup Sync per NIM.";
        } elseif ($mahasiswa && $mahasiswa->graduation_event_id === $tujuan->id
            && $mahasiswa->graduationTickets()->where('graduation_event_id', $tujuan->id)->exists()) {
            $hasil['masalah'] = "Sudah terdaftar dan sudah punya tiket di {$tujuan->name}.";
        } elseif ($mahasiswa && ($hadir = $this->kehadiran($mahasiswa))) {
            $hasil['masalah'] = 'Sudah tercatat hadir sebagai wisudawan di ' . $hadir->graduationTicket->graduationEvent->name
                . ' (' . $hadir->scanned_at?->locale('id')->isoFormat('D MMMM YYYY') . '), jadi tidak bisa diwisuda lagi.';
        }

        return $hasil;
    }

    /**
     * Daftarkan sebagai peserta susulan: data diperbarui dari SIAKAD, acara dipindah,
     * tiket acara tujuan dibuat, lalu foto diambil dari SIFORTER bila belum ada.
     */
    public function daftarkan(string $nim, GraduationEvent $tujuan, string $alasan, string $oleh): Mahasiswa
    {
        $cek = $this->periksa($nim, $tujuan, pakaiCache: true);

        if ($cek['masalah']) {
            throw new RuntimeException($cek['masalah']);
        }

        $mahasiswa = DB::transaction(function () use ($cek, $tujuan, $alasan, $oleh) {
            $mahasiswa = $this->sync->upsertMahasiswa($cek['row'], createEvent: false);
            $acaraLama = $mahasiswa->graduation_event_id;

            $mahasiswa->graduation_event_id = $tujuan->id;
            $mahasiswa->susulan_at = now();
            $mahasiswa->susulan_dari_event_id = $cek['asal']?->id;
            $mahasiswa->susulan_oleh = mb_substr($oleh, 0, 100);
            $mahasiswa->susulan_alasan = mb_substr($alasan, 0, 255);
            $mahasiswa->save();

            if (! GraduationTicket::where('mahasiswa_id', $mahasiswa->id)->where('graduation_event_id', $tujuan->id)->exists()) {
                $this->tiket->createTicket($mahasiswa, $tujuan);
            }

            ActivityLogService::log('update', 'Mahasiswa', $mahasiswa->id,
                "Peserta susulan: {$mahasiswa->npm} dipindah ke {$tujuan->name}. Alasan: {$alasan}",
                ['graduation_event_id' => $acaraLama], ['graduation_event_id' => $tujuan->id, 'susulan_dari_event_id' => $cek['asal']?->id],
                $mahasiswa->nama);

            return $mahasiswa;
        });

        Cache::forget('susulan:siakad:' . $nim);

        if (! $mahasiswa->hasFotoWisuda()) {
            try {
                $this->sync->syncFoto($mahasiswa);
            } catch (\Throwable $e) {
                // Foto bisa menyusul lewat sync berikutnya; pendaftaran tetap jalan.
                Log::warning('Peserta susulan: foto gagal diambil', ['nim' => $mahasiswa->npm, 'error' => $e->getMessage()]);
            }
        }

        return $mahasiswa->fresh();
    }

    /** Kehadiran wisudawan (bukan pendamping) di acara mana pun. */
    private function kehadiran(Mahasiswa $mahasiswa): ?Attendance
    {
        return Attendance::with('graduationTicket.graduationEvent')
            ->where('role', 'mahasiswa')
            ->whereHas('graduationTicket', fn ($q) => $q->where('mahasiswa_id', $mahasiswa->id))
            ->orderBy('scanned_at')
            ->first();
    }
}
