<?php

namespace App\Livewire;

use App\Models\Attendance;
use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use App\Services\AttendanceService;
use App\Services\KonsumsiService;
use App\Services\ScannerCacheService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Absen manual hari-H untuk petugas: cari wisudawan lewat nama atau NPM, datanya langsung
 * tampil, lalu tandai hadir atau konsumsi. Dipakai bila QR undangan tidak terbaca atau tertinggal.
 */
class AbsenManual extends Component
{
    public string $cari = '';

    public ?string $pesan = null;

    public bool $pesanBerhasil = true;

    private const BATAS_HASIL = 20;

    public function boot(): void
    {
        // Permintaan Livewire tidak melewati middleware rute, jadi peran diperiksa di sini.
        abort_unless(in_array(Auth::user()?->role, ['admin', 'scanner'], true), 403);
    }

    public function updatedCari(): void
    {
        $this->pesan = null;
    }

    public function hadirkan(int $mahasiswaId, AttendanceService $layanan): void
    {
        $acara = $this->acara();
        $mahasiswa = $acara
            ? Mahasiswa::where('graduation_event_id', $acara->id)->find($mahasiswaId)
            : null;

        if (! $mahasiswa) {
            $this->pesanBerhasil = false;
            $this->pesan = 'Wisudawan tidak ditemukan di acara ini.';

            return;
        }

        $hasil = $layanan->recordManualAttendance($mahasiswa->npm, $acara->id, Auth::user());
        $tercatatSebelumnya = $hasil['success'] && empty($hasil['data']['recorded_roles'] ?? []);

        $this->pesanBerhasil = $hasil['success'];
        $this->pesan = match (true) {
            $tercatatSebelumnya => "{$mahasiswa->nama} sudah tercatat hadir sebelumnya.",
            $hasil['success'] => "{$mahasiswa->nama} ({$mahasiswa->npm}) tercatat hadir pukul " . now()->format('H:i') . '.',
            default => $hasil['message'],
        };
    }

    /**
     * Konsumsi manual memakai alur yang sama dengan scan QR konsumsi (satu jatah siang, atau
     * pagi lalu siang bila ada jatah pagi), cukup dengan token QR milik tiket wisudawan itu sendiri.
     */
    public function konsumsi(int $mahasiswaId, KonsumsiService $layanan): void
    {
        $acara = $this->acara();
        $mahasiswa = $acara
            ? Mahasiswa::where('graduation_event_id', $acara->id)->find($mahasiswaId)
            : null;
        $tiket = $mahasiswa?->graduationTickets()->where('graduation_event_id', $acara->id)->first();

        if (! $tiket) {
            $this->pesanBerhasil = false;
            $this->pesan = 'Wisudawan atau tiketnya tidak ditemukan di acara ini.';

            return;
        }

        $hasil = $layanan->recordKonsumsi($tiket->qr_token_mahasiswa, Auth::user());

        $this->pesanBerhasil = $hasil['success'];
        $this->pesan = $hasil['success']
            ? "{$mahasiswa->nama} ({$mahasiswa->npm}) tercatat konsumsi"
                . (config('scanner.konsumsi_pagi') ? " {$hasil['data']['type']}" : '') . ' pukul ' . now()->format('H:i') . '.'
            : $hasil['message'];
    }

    private function acara(): ?GraduationEvent
    {
        return ScannerCacheService::getActiveEvent();
    }

    /** @return Collection<int, Mahasiswa> */
    private function hasil(?GraduationEvent $acara, string $kata): Collection
    {
        if (! $acara || mb_strlen($kata) < 2) {
            return collect();
        }

        $kataLike = '%' . addcslashes($kata, '%_\\') . '%';

        return Mahasiswa::query()
            ->where('graduation_event_id', $acara->id)
            ->where(fn ($q) => $q->where('nama', 'like', $kataLike)->orWhere('npm', 'like', $kataLike))
            ->with(['graduationTickets' => fn ($q) => $q->where('graduation_event_id', $acara->id)
                ->with(['attendances' => fn ($a) => $a->where('role', 'mahasiswa')->with('scannedBy:id,name')])])
            ->orderByRaw('CASE WHEN npm = ? THEN 0 WHEN npm LIKE ? THEN 1 ELSE 2 END', [$kata, addcslashes($kata, '%_\\') . '%'])
            ->orderBy('nama')
            ->limit(self::BATAS_HASIL)
            ->get();
    }

    public function render()
    {
        $acara = $this->acara();
        $kata = trim($this->cari);

        $hadir = $acara
            ? Attendance::where('role', 'mahasiswa')
                ->whereHas('graduationTicket', fn ($q) => $q->where('graduation_event_id', $acara->id))
                ->count()
            : 0;

        return view('livewire.absen-manual', [
            'adaPagi' => (bool) config('scanner.konsumsi_pagi'),
            'acara' => $acara,
            'kata' => $kata,
            'hasil' => $this->hasil($acara, $kata),
            'batas' => self::BATAS_HASIL,
            'jumlahHadir' => $hadir,
            'jumlahPeserta' => $acara ? Mahasiswa::where('graduation_event_id', $acara->id)->count() : 0,
        ])->layout('layouts.scanner');
    }
}
