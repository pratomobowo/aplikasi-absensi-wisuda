<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use App\Models\TamuUndangan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Laporan satu acara wisuda: wisudawan, tamu undangan, dan konsumsi dalam satu tempat.
 *
 * Laporan memuat seluruh data acara, termasuk yang sudah diarsipkan, supaya angka acara
 * yang sudah selesai tetap bisa dilihat.
 */
class LaporanAcaraService
{
    public function __construct(protected TamuUndanganService $tamuService)
    {
    }

    /**
     * Wisudawan peserta acara beserta waktu hadir dan waktu ambil konsumsi di acara itu.
     *
     * @return Builder<Mahasiswa>
     */
    public function wisudawanQuery(GraduationEvent $event): Builder
    {
        $tiket = fn () => GraduationTicket::query()
            ->whereColumn('graduation_tickets.mahasiswa_id', 'mahasiswa.id')
            ->where('graduation_tickets.graduation_event_id', $event->id);

        return Mahasiswa::query()
            ->pesertaAcara($event)
            ->select('mahasiswa.*')
            ->addSelect([
                'hadir_at' => Attendance::query()
                    ->selectRaw('min(attendances.scanned_at)')
                    ->join('graduation_tickets', 'graduation_tickets.id', '=', 'attendances.graduation_ticket_id')
                    ->whereColumn('graduation_tickets.mahasiswa_id', 'mahasiswa.id')
                    ->where('graduation_tickets.graduation_event_id', $event->id)
                    ->where('attendances.role', 'mahasiswa'),
                'konsumsi_pagi_at' => $tiket()->selectRaw('min(graduation_tickets.konsumsi_pagi_at)'),
                'konsumsi_siang_at' => $tiket()->selectRaw('min(graduation_tickets.konsumsi_siang_at)'),
            ])
            ->withCasts([
                'hadir_at' => 'datetime',
                'konsumsi_pagi_at' => 'datetime',
                'konsumsi_siang_at' => 'datetime',
            ]);
    }

    /**
     * Daftar wisudawan dengan saringan halaman laporan (status hadir, program studi, pencarian).
     *
     * @param  array{status?: ?string, prodi?: ?string, search?: ?string}  $filter
     * @return Builder<Mahasiswa>
     */
    public function wisudawanTersaring(GraduationEvent $event, array $filter = []): Builder
    {
        $query = $this->wisudawanQuery($event);

        $hadir = fn ($tiket) => $tiket
            ->where('graduation_event_id', $event->id)
            ->whereHas('attendances', fn ($a) => $a->where('role', 'mahasiswa'));

        match ($filter['status'] ?? null) {
            'hadir' => $query->whereHas('graduationTickets', $hadir),
            'belum' => $query->whereDoesntHave('graduationTickets', $hadir),
            default => null,
        };

        if (filled($filter['prodi'] ?? null)) {
            $query->where('program_studi', $filter['prodi']);
        }

        if (filled($filter['search'] ?? null)) {
            $cari = '%'.$filter['search'].'%';
            $query->where(fn ($q) => $q->where('nama', 'like', $cari)->orWhere('npm', 'like', $cari));
        }

        return $query->orderBy('program_studi')->orderBy('nama');
    }

    /**
     * Daftar tamu undangan acara dengan saringan status hadir dan pencarian.
     *
     * @param  array{status?: ?string, search?: ?string}  $filter
     * @return Builder<TamuUndangan>
     */
    public function tamuTersaring(GraduationEvent $event, array $filter = []): Builder
    {
        $query = TamuUndangan::with('scanner')->where('graduation_event_id', $event->id);

        match ($filter['status'] ?? null) {
            'hadir' => $query->whereNotNull('hadir_at'),
            'belum' => $query->whereNull('hadir_at'),
            default => null,
        };

        if (filled($filter['search'] ?? null)) {
            $cari = '%'.$filter['search'].'%';
            $query->where(fn ($q) => $q->where('nama', 'like', $cari)
                ->orWhere('jabatan', 'like', $cari)
                ->orWhere('instansi', 'like', $cari));
        }

        // Urutan kategori mengikuti daftar resminya (pejabat lebih dulu), bukan abjad.
        $kategori = array_keys(TamuUndangan::KATEGORI);
        $urutan = 'case kategori '.implode(' ', array_map(fn ($i) => "when ? then {$i}", array_keys($kategori))).' else '.count($kategori).' end';

        return $query->orderByRaw($urutan, $kategori)->orderBy('nama');
    }

    /**
     * Angka ringkasan dan rekap per program studi untuk satu acara.
     *
     * @param  Collection<int, Mahasiswa>|null  $wisudawan  hasil wisudawanQuery() bila sudah dimuat
     * @return array{
     *     wisudawan: array{total: int, hadir: int, belum: int, persen: float},
     *     tamu: array{total: int, hadir: int, belum: int, persen: float, per_kategori: array<string, array{label: string, total: int, hadir: int}>},
     *     konsumsi: array{total: int, pagi: int, siang: int, belum_pagi: int, belum_siang: int, ada_pagi: bool},
     *     pendamping: int,
     *     arsip: array{total: int, hadir: int},
     *     prodi: Collection<int, array{program_studi: string, jenjang: ?string, total: int, hadir: int, belum: int, persen: float}>
     * }
     */
    public function ringkasan(GraduationEvent $event, ?Collection $wisudawan = null): array
    {
        $wisudawan ??= $this->wisudawanQuery($event)->get();

        // Tiket lama yang data wisudawannya sudah dihapus: tetap dihitung, tetapi tanpa nama.
        $arsip = GraduationTicket::where('graduation_event_id', $event->id)->whereDoesntHave('mahasiswa');
        $arsipTotal = (clone $arsip)->count();
        $arsipHadir = $arsipTotal
            ? (clone $arsip)->whereHas('attendances', fn ($a) => $a->where('role', 'mahasiswa'))->count()
            : 0;
        $arsipPagi = $arsipTotal ? (clone $arsip)->whereNotNull('konsumsi_pagi_at')->count() : 0;
        $arsipSiang = $arsipTotal ? (clone $arsip)->whereNotNull('konsumsi_siang_at')->count() : 0;

        $total = $wisudawan->count() + $arsipTotal;
        $hadir = $wisudawan->whereNotNull('hadir_at')->count() + $arsipHadir;
        $pagi = $wisudawan->whereNotNull('konsumsi_pagi_at')->count() + $arsipPagi;
        $siang = $wisudawan->whereNotNull('konsumsi_siang_at')->count() + $arsipSiang;

        $tamu = $this->tamuService->statistik($event);
        $perKategori = [];

        foreach (TamuUndangan::KATEGORI as $kunci => $label) {
            if (isset($tamu['per_kategori'][$kunci])) {
                // Di laporan, kategori "lainnya" ditulis "Lainnya" supaya tidak rancu dengan judul "Tamu undangan".
                $perKategori[$kunci] = ['label' => $kunci === 'lainnya' ? 'Lainnya' : $label] + $tamu['per_kategori'][$kunci];
            }
        }

        return [
            'wisudawan' => [
                'total' => $total,
                'hadir' => $hadir,
                'belum' => $total - $hadir,
                'persen' => self::persen($hadir, $total),
            ],
            'tamu' => [
                'total' => $tamu['total'],
                'hadir' => $tamu['hadir'],
                'belum' => $tamu['belum'],
                'persen' => self::persen($tamu['hadir'], $tamu['total']),
                'per_kategori' => $perKategori,
            ],
            'konsumsi' => [
                'total' => $total,
                'pagi' => $pagi,
                'siang' => $siang,
                'belum_pagi' => $total - $pagi,
                'belum_siang' => $total - $siang,
                // Tanpa jatah pagi (dan tanpa data pagi), konsumsi ditampilkan sebagai satu jatah.
                'ada_pagi' => (bool) config('scanner.konsumsi_pagi') || $pagi > 0,
            ],
            'pendamping' => Attendance::whereIn('role', ['pendamping1', 'pendamping2'])
                ->whereHas('graduationTicket', fn ($t) => $t->where('graduation_event_id', $event->id))
                ->count(),
            'arsip' => ['total' => $arsipTotal, 'hadir' => $arsipHadir],
            'prodi' => $this->rekapProdi($wisudawan),
        ];
    }

    /**
     * Semua bahan laporan (untuk Excel dan PDF).
     *
     * @return array{event: GraduationEvent, ringkasan: array, wisudawan: Collection<int, Mahasiswa>, tamu: Collection<int, TamuUndangan>}
     */
    public function susun(GraduationEvent $event): array
    {
        $wisudawan = $this->wisudawanQuery($event)->orderBy('program_studi')->orderBy('nama')->get();

        return [
            'event' => $event,
            'ringkasan' => $this->ringkasan($event, $wisudawan),
            'wisudawan' => $wisudawan,
            'tamu' => $this->tamuTersaring($event)->get(),
        ];
    }

    /**
     * @param  Collection<int, Mahasiswa>  $wisudawan
     * @return Collection<int, array{program_studi: string, jenjang: ?string, total: int, hadir: int, belum: int, persen: float}>
     */
    protected function rekapProdi(Collection $wisudawan): Collection
    {
        return $wisudawan
            ->groupBy(fn (Mahasiswa $m) => ($m->program_studi ?: 'Tanpa program studi').'|'.$m->jenjang)
            ->map(function (Collection $kelompok) {
                $total = $kelompok->count();
                $hadir = $kelompok->whereNotNull('hadir_at')->count();

                return [
                    'program_studi' => $kelompok->first()->program_studi ?: 'Tanpa program studi',
                    'jenjang' => $kelompok->first()->jenjang ?: null,
                    'total' => $total,
                    'hadir' => $hadir,
                    'belum' => $total - $hadir,
                    'persen' => self::persen($hadir, $total),
                ];
            })
            ->sortBy([['program_studi', 'asc'], ['jenjang', 'asc']])
            ->values();
    }

    public static function persen(int $bagian, int $total): float
    {
        return $total > 0 ? round($bagian / $total * 100, 1) : 0.0;
    }
}
