<?php

namespace App\Livewire\Admin;

use App\Models\PaketDonasi;
use App\Models\ProgramDonasi;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Formulir satu program kado kebermanfaatan beserta daftar paketnya.
 */
class ProgramDonasiForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $programId = null;

    public string $kategori = '';

    public string $nama = '';

    public string $deskripsi = '';

    public bool $aktif = true;

    public int $urutan = 0;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $gambar = null;

    #[Locked]
    public ?string $gambarLama = null;

    public bool $hapusGambar = false;

    /** @var list<array{id: ?int, nama: string, keterangan: string, harga: int|string, aktif: bool}> */
    public array $paket = [];

    public function boot(): void
    {
        // Permintaan Livewire tidak melewati middleware rute admin, jadi diperiksa di sini.
        abort_unless(auth()->user()?->role === 'admin', 403);
    }

    public function mount(?int $programId = null): void
    {
        if ($programId === null) {
            $this->urutan = (int) ProgramDonasi::query()->max('urutan') + 1;
            $this->paket = [$this->paketKosong()];

            return;
        }

        $program = ProgramDonasi::with('paket')->findOrFail($programId);
        $this->programId = $program->id;
        $this->kategori = $program->kategori;
        $this->nama = $program->nama;
        $this->deskripsi = (string) $program->deskripsi;
        $this->aktif = $program->aktif;
        $this->urutan = $program->urutan;
        $this->gambarLama = $program->gambar;
        $this->paket = $program->paket->map(fn (PaketDonasi $p) => [
            'id' => $p->id,
            'nama' => $p->nama,
            'keterangan' => (string) $p->keterangan,
            'harga' => $p->harga,
            'aktif' => $p->aktif,
        ])->all();
    }

    public function tambahPaket(): void
    {
        $this->paket[] = $this->paketKosong();
    }

    public function hapusPaket(int $i): void
    {
        unset($this->paket[$i]);
        $this->paket = array_values($this->paket);
    }

    public function geserPaket(int $i, int $arah): void
    {
        $j = $i + $arah;
        if (isset($this->paket[$i], $this->paket[$j])) {
            [$this->paket[$i], $this->paket[$j]] = [$this->paket[$j], $this->paket[$i]];
        }
    }

    public function simpan()
    {
        $this->validate([
            'kategori' => ['required', 'string', 'max:40'],
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'aktif' => ['boolean'],
            'urutan' => ['integer', 'min:0', 'max:999'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'paket' => ['required', 'array', 'min:1', 'max:30'],
            'paket.*.nama' => ['required', 'string', 'max:120'],
            'paket.*.keterangan' => ['nullable', 'string', 'max:255'],
            'paket.*.harga' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'paket.*.aktif' => ['boolean'],
        ], [
            'paket.required' => 'Tambahkan minimal satu paket.',
            'paket.*.nama.required' => 'Isi nama paket, atau hapus baris ini.',
            'paket.*.harga.required' => 'Isi harga paket.',
            'paket.*.harga.integer' => 'Tulis harga dengan angka saja, tanpa titik.',
            'paket.*.harga.min' => 'Harga paket minimal Rp1.000.',
        ], [
            'gambar' => 'gambar',
            'urutan' => 'urutan',
        ]);

        $gambar = $this->gambarLama;
        if ($this->gambar) {
            $gambar = $this->gambar->store('program-donasi', 'public');
        } elseif ($this->hapusGambar) {
            $gambar = null;
        }

        $program = DB::transaction(function () use ($gambar) {
            $program = $this->programId ? ProgramDonasi::findOrFail($this->programId) : new ProgramDonasi;

            $program->fill([
                'kategori' => trim($this->kategori),
                'nama' => trim($this->nama),
                'deskripsi' => filled($this->deskripsi) ? trim($this->deskripsi) : null,
                'aktif' => $this->aktif,
                'urutan' => $this->urutan,
                'gambar' => $gambar,
            ])->save();

            // Paket lama yang tidak ada lagi di formulir dihapus; riwayat donasi tetap menyimpan nama dan harganya.
            $dipakai = [];
            foreach (array_values($this->paket) as $urutan => $p) {
                $data = [
                    'nama' => trim($p['nama']),
                    'keterangan' => filled($p['keterangan']) ? trim($p['keterangan']) : null,
                    'harga' => (int) $p['harga'],
                    'aktif' => (bool) $p['aktif'],
                    'urutan' => $urutan,
                ];
                $paket = filled($p['id']) ? $program->paket()->whereKey($p['id'])->first() : null;
                if ($paket) {
                    $paket->update($data);
                } else {
                    $paket = $program->paket()->create($data);
                }
                $dipakai[] = $paket->id;
            }
            $program->paket()->whereNotIn('id', $dipakai)->delete();

            return $program;
        });

        if ($this->gambarLama && $gambar !== $this->gambarLama) {
            Storage::disk('public')->delete($this->gambarLama);
        }

        ActivityLogService::log(
            $this->programId ? 'program_donasi_diubah' : 'program_donasi_dibuat',
            'ProgramDonasi',
            $program->id,
            ($this->programId ? 'Mengubah' : 'Membuat').' program kado '.$program->nama,
            null,
            null,
            $program->nama,
        );

        session()->flash('success', 'Program '.$program->nama.' tersimpan.');

        return $this->redirectRoute('admin.program-donasi.index');
    }

    public function render()
    {
        return view('livewire.admin.program-donasi-form');
    }

    /** @return array{id: null, nama: string, keterangan: string, harga: string, aktif: bool} */
    private function paketKosong(): array
    {
        return ['id' => null, 'nama' => '', 'keterangan' => '', 'harga' => '', 'aktif' => true];
    }
}
