<?php

namespace App\Livewire\Admin;

use App\Models\GraduationEvent;
use Closure;
use Livewire\Component;

/**
 * Konten halaman publik satu acara: susunan acara, tautan rundown, dan video dress code.
 */
class KontenAcara extends Component
{
    public int $eventId;

    /** @var list<array{judul: string, langkah: list<array{judul: string, keterangan: string, sorotan: bool}>}> */
    public array $susunan = [];

    public string $rundownUrl = '';

    public string $videoUrl = '';

    /** Nama acara asal salinan susunan, bila acara ini belum punya susunan sendiri. */
    public ?string $disalinDari = null;

    public function boot(): void
    {
        // Permintaan Livewire tidak melewati middleware rute admin, jadi diperiksa di sini.
        abort_unless(auth()->user()?->role === 'admin', 403);
    }

    public function mount(int $eventId): void
    {
        $acara = GraduationEvent::findOrFail($eventId);

        $this->eventId = $acara->id;
        $this->rundownUrl = (string) $acara->rundown_url;
        $this->videoUrl = (string) $acara->video_dresscode_url;
        $susunan = $acara->susunan();

        if ($susunan === []) {
            // Susunan acara jarang berubah, jadi acara baru mulai dari salinan acara terakhir.
            $sumber = GraduationEvent::query()
                ->whereKeyNot($acara->id)
                ->whereNotNull('susunan_acara')
                ->orderByDesc('date')
                ->get()
                ->first(fn (GraduationEvent $e) => $e->susunan() !== []);

            if ($sumber) {
                $susunan = $sumber->susunan();
                $this->disalinDari = $sumber->name;
            }
        }

        $this->susunan = array_map(fn ($b) => [
            'judul' => $b['judul'],
            'langkah' => array_map(fn ($l) => [
                'waktu' => (string) $l['waktu'],
                'judul' => $l['judul'],
                'keterangan' => (string) $l['keterangan'],
                'sorotan' => $l['sorotan'],
            ], $b['langkah']),
        ], $susunan);
    }

    public function tambahBagian(): void
    {
        $this->susunan[] = ['judul' => '', 'langkah' => [$this->langkahKosong()]];
    }

    public function hapusBagian(int $b): void
    {
        unset($this->susunan[$b]);
        $this->susunan = array_values($this->susunan);
    }

    public function geserBagian(int $b, int $arah): void
    {
        $this->susunan = $this->tukar($this->susunan, $b, $b + $arah);
    }

    public function tambahLangkah(int $b): void
    {
        $this->susunan[$b]['langkah'][] = $this->langkahKosong();
    }

    public function hapusLangkah(int $b, int $l): void
    {
        unset($this->susunan[$b]['langkah'][$l]);
        $this->susunan[$b]['langkah'] = array_values($this->susunan[$b]['langkah']);
    }

    public function geserLangkah(int $b, int $l, int $arah): void
    {
        $this->susunan[$b]['langkah'] = $this->tukar($this->susunan[$b]['langkah'], $l, $l + $arah);
    }

    public function simpan(): void
    {
        $this->validate([
            'susunan' => ['array', 'max:20'],
            'susunan.*.judul' => ['required', 'string', 'max:120'],
            'susunan.*.langkah' => ['required', 'array', 'min:1', 'max:40'],
            'susunan.*.langkah.*.judul' => ['required', 'string', 'max:160'],
            'susunan.*.langkah.*.waktu' => ['nullable', 'string', 'max:30'],
            'susunan.*.langkah.*.keterangan' => ['nullable', 'string', 'max:255'],
            'susunan.*.langkah.*.sorotan' => ['boolean'],
            'rundownUrl' => ['nullable', 'url', 'max:2048'],
            'videoUrl' => ['nullable', 'url', 'max:2048', function (string $atribut, mixed $nilai, Closure $gagal) {
                if (filled($nilai) && GraduationEvent::bacaVideo($nilai) === null) {
                    $gagal('Gunakan tautan video Google Drive (drive.google.com/file/d/…) atau YouTube.');
                }
            }],
        ], [
            'susunan.*.judul.required' => 'Isi judul bagian.',
            'susunan.*.langkah.required' => 'Bagian ini belum punya langkah.',
            'susunan.*.langkah.*.judul.required' => 'Isi nama langkah, atau hapus langkah ini.',
        ], [
            'rundownUrl' => 'tautan rundown',
            'videoUrl' => 'tautan video',
        ]);

        $acara = GraduationEvent::findOrFail($this->eventId);
        $acara->update([
            'susunan_acara' => $this->susunan === [] ? null : $this->susunan,
            'rundown_url' => filled($this->rundownUrl) ? trim($this->rundownUrl) : null,
            'video_dresscode_url' => filled($this->videoUrl) ? trim($this->videoUrl) : null,
        ]);

        $this->disalinDari = null;
        session()->flash('konten_tersimpan', 'Konten publik '.$acara->name.' tersimpan.');
    }

    public function render()
    {
        return view('livewire.admin.konten-acara');
    }

    /** @return array{waktu: string, judul: string, keterangan: string, sorotan: bool} */
    private function langkahKosong(): array
    {
        return ['waktu' => '', 'judul' => '', 'keterangan' => '', 'sorotan' => false];
    }

    private function tukar(array $daftar, int $a, int $b): array
    {
        if (isset($daftar[$a], $daftar[$b])) {
            [$daftar[$a], $daftar[$b]] = [$daftar[$b], $daftar[$a]];
        }

        return array_values($daftar);
    }
}
