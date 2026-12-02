<?php

namespace App\Livewire\Admin;

use App\Exceptions\SiakadException;
use App\Models\GraduationEvent;
use App\Models\Panitia;
use App\Services\SiakadService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Cari mahasiswa, dosen, atau tendik di SIAKAD lalu tambahkan sebagai panitia sebuah acara.
 */
class TambahPanitia extends Component
{
    public int $eventId;

    public string $jenis = 'mahasiswa';

    public string $kata = '';

    public string $peran = 'scanner';

    public string $tugas = '';

    /** @var list<array{jenis: string, nomor_induk: string, nidn: ?string, nama: string, email: ?string, unit: ?string, status: ?string}> */
    public array $hasil = [];

    public bool $sudahCari = false;

    public ?string $galat = null;

    public function boot(): void
    {
        // Permintaan Livewire tidak melewati middleware rute admin, jadi diperiksa di sini.
        abort_unless(auth()->user()?->role === 'admin', 403);
    }

    public function mount(int $eventId): void
    {
        $this->eventId = $eventId;
    }

    public function updatedJenis(): void
    {
        $this->reset('hasil', 'sudahCari', 'galat');
    }

    public function cari(): void
    {
        $this->validate([
            'jenis' => ['required', Rule::in(array_keys(Panitia::JENIS))],
            'kata' => ['required', 'string', 'min:3', 'max:100'],
        ], [], ['kata' => 'kata kunci', 'jenis' => 'jenis']);

        $this->reset('hasil', 'galat');
        $kata = trim($this->kata);

        try {
            // Hasil yang sama disimpan 10 menit: API SIAKAD membatasi jumlah request.
            $this->hasil = Cache::remember(
                'panitia-cari:' . $this->jenis . ':' . md5(mb_strtolower($kata)),
                600,
                fn () => app(SiakadService::class)->within(20)->cariCivitas($this->jenis, $kata)
            );
        } catch (SiakadException $e) {
            $this->galat = $e->getMessage();
        }

        $this->sudahCari = true;
    }

    public function tambah(int $indeks)
    {
        $this->validate([
            'peran' => ['required', Rule::in(array_keys(Panitia::PERAN))],
            'tugas' => ['nullable', 'string', 'max:255'],
        ]);

        $orang = $this->hasil[$indeks] ?? null;
        $event = GraduationEvent::find($this->eventId);

        if (! $orang || ! $event || ! isset(Panitia::JENIS[$orang['jenis'] ?? ''])) {
            $this->galat = 'Data tidak ditemukan. Ulangi pencarian.';

            return null;
        }

        $panitia = Panitia::updateOrCreate(
            [
                'graduation_event_id' => $event->id,
                'jenis' => $orang['jenis'],
                'nomor_induk' => $orang['nomor_induk'],
            ],
            [
                'nidn' => $orang['nidn'] ?? null,
                'nama' => $orang['nama'],
                'email' => $orang['email'] ?? null,
                'unit' => $orang['unit'] ?? null,
                'peran' => $this->peran,
                'tugas' => trim($this->tugas) ?: null,
            ]
        );

        session()->flash('success', $panitia->wasRecentlyCreated
            ? "{$panitia->nama} ditambahkan sebagai panitia ({$panitia->peran_label})."
            : "{$panitia->nama} sudah terdaftar; perannya diperbarui menjadi {$panitia->peran_label}.");

        return $this->redirect(route('admin.panitia.index', ['graduation_event_id' => $event->id]));
    }

    /** @return list<string> nomor induk yang sudah menjadi panitia acara ini, untuk jenis terpilih */
    public function terdaftar(): array
    {
        return Panitia::where('graduation_event_id', $this->eventId)
            ->where('jenis', $this->jenis)
            ->pluck('nomor_induk')
            ->all();
    }

    public function render()
    {
        return view('livewire.admin.tambah-panitia', ['terdaftar' => $this->terdaftar()]);
    }
}
