<?php

namespace App\Livewire;

use App\Models\Donasi;
use App\Models\GraduationEvent;
use App\Models\PaketDonasi;
use App\Models\ProgramDonasi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Section "Kado kebermanfaatan" di beranda: daftar program dan formulir kirim kado
 * (pilih paket, data pengirim, transfer dengan kode unik, unggah bukti).
 *
 * Nominal selalu dihitung ulang dari harga paket di database saat dikirim;
 * nilai dari browser hanya dipakai sebagai jumlah paket.
 */
class KadoKebermanfaatan extends Component
{
    use WithFileUploads;

    public const MAKS_PER_PAKET = 99;

    public ?int $programId = null;

    /** @var array<int|string, int> id paket => jumlah */
    public array $jumlah = [];

    public int $langkah = 1;

    public string $nama = '';

    public string $email = '';

    public string $noHp = '';

    public bool $tampilkanNama = true;

    public string $ucapan = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $bukti = null;

    #[Locked]
    public ?int $kodeUnik = null;

    #[Locked]
    public ?string $kodeSelesai = null;

    #[Locked]
    public ?int $totalSelesai = null;

    public function mulai(int $programId): void
    {
        $program = $this->programTampil()->firstWhere('id', $programId);
        if (! $program) {
            return;
        }

        // Formulir yang belum selesai tetap tersimpan bila dialog ditutup lalu dibuka lagi untuk program yang sama.
        if ($this->kodeSelesai !== null || $this->programId !== $program->id) {
            $this->kosongkan();
            $this->programId = $program->id;
        }

        $this->dispatch('kado-dibuka');
    }

    public function pilihProgram(int $programId): void
    {
        if ($this->langkah !== 1 || $programId === $this->programId) {
            return;
        }

        if ($this->programTampil()->contains('id', $programId)) {
            $this->programId = $programId;
            $this->jumlah = [];
        }
    }

    public function ubahJumlah(int $paketId, int $selisih): void
    {
        if (! $this->paketProgram()->contains('id', $paketId)) {
            return;
        }

        $baru = max(0, min(self::MAKS_PER_PAKET, (int) ($this->jumlah[$paketId] ?? 0) + ($selisih > 0 ? 1 : -1)));

        if ($baru === 0) {
            unset($this->jumlah[$paketId]);
        } else {
            $this->jumlah[$paketId] = $baru;
        }
    }

    public function keData(): void
    {
        $this->pastikanAdaPaket();
        $this->langkah = 2;
    }

    public function kePembayaran(): void
    {
        $this->pastikanAdaPaket();
        $this->validate($this->aturanData(), $this->pesan(), $this->atribut());

        $this->kodeUnik ??= Donasi::kodeUnikBaru($this->ringkasan()['subtotal']);
        $this->langkah = 3;
    }

    public function kembali(): void
    {
        if ($this->langkah > 1 && $this->langkah < 4) {
            $this->langkah--;
        }
    }

    public function kirim(): void
    {
        abort_unless(Donasi::dibuka(), 404);

        $this->pastikanAdaPaket();
        $this->validate($this->aturanData() + [
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], $this->pesan(), $this->atribut());

        if ($this->kodeUnik === null) {
            $this->langkah = 3;
            $this->kodeUnik = Donasi::kodeUnikBaru($this->ringkasan()['subtotal']);

            return;
        }

        $kunciBatas = 'kado-kebermanfaatan:'.request()->ip();
        if (RateLimiter::tooManyAttempts($kunciBatas, 5)) {
            throw ValidationException::withMessages([
                'bukti' => 'Terlalu banyak kiriman dari jaringan ini. Coba lagi dalam '.ceil(RateLimiter::availableIn($kunciBatas) / 60).' menit.',
            ]);
        }
        RateLimiter::hit($kunciBatas, 600);

        $ringkasan = $this->ringkasan();
        $kode = Donasi::kodeBaru();
        $path = $this->bukti->storeAs('donasi-bukti', $kode.'.'.$this->bukti->extension(), 'local');

        $donasi = DB::transaction(function () use ($ringkasan, $kode, $path) {
            $donasi = Donasi::create([
                'kode' => $kode,
                'program_donasi_id' => $this->programId,
                'graduation_event_id' => GraduationEvent::publik()?->id,
                'nama' => trim($this->nama),
                'email' => filled($this->email) ? trim($this->email) : null,
                'no_hp' => filled($this->noHp) ? trim($this->noHp) : null,
                'tampilkan_nama' => $this->tampilkanNama,
                'ucapan' => filled($this->ucapan) ? trim($this->ucapan) : null,
                'subtotal' => $ringkasan['subtotal'],
                'kode_unik' => $this->kodeUnik,
                'total' => $ringkasan['subtotal'] + $this->kodeUnik,
                'bukti_path' => $path,
                'status' => Donasi::MENUNGGU,
            ]);

            foreach ($ringkasan['item'] as $item) {
                $donasi->item()->create([
                    'paket_donasi_id' => $item['paket']->id,
                    'nama_paket' => $item['paket']->nama,
                    'harga' => $item['paket']->harga,
                    'jumlah' => $item['jumlah'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            return $donasi;
        });

        $this->kodeSelesai = $donasi->kode;
        $this->totalSelesai = $donasi->total;
        $this->bukti = null;
        $this->langkah = 4;
    }

    public function render()
    {
        $dibuka = Donasi::dibuka();
        $program = $dibuka ? $this->programTampil() : collect();

        if (! $dibuka || $program->isEmpty()) {
            return view('livewire.kado-kebermanfaatan', ['dibuka' => false]);
        }

        $terkumpul = Donasi::query()->diterima()
            ->selectRaw('program_donasi_id, SUM(total) as jumlah')
            ->groupBy('program_donasi_id')
            ->pluck('jumlah', 'program_donasi_id');

        return view('livewire.kado-kebermanfaatan', [
            'dibuka' => true,
            'daftarProgram' => $program,
            'terkumpul' => $terkumpul,
            'totalTerkumpul' => (int) $terkumpul->sum(),
            'jumlahDonatur' => Donasi::query()->diterima()->count(),
            'ucapanTerbaru' => Donasi::query()->diterima()
                ->whereNotNull('ucapan')->where('ucapan_tampil', true)
                ->with('program:id,nama')
                ->latest('diverifikasi_at')->limit(6)->get(),
            'programAktif' => $program->firstWhere('id', $this->programId),
            'ringkasan' => $this->ringkasan(),
            'rekening' => Donasi::rekening(),
        ]);
    }

    /** @return Collection<int, ProgramDonasi> */
    private function programTampil(): Collection
    {
        return once(fn () => ProgramDonasi::query()->tampil()->with('paketAktif')->get());
    }

    /** @return Collection<int, PaketDonasi> */
    private function paketProgram(): Collection
    {
        return $this->programTampil()->firstWhere('id', $this->programId)?->paketAktif ?? collect();
    }

    /** @return array{item: list<array{paket: PaketDonasi, jumlah: int, subtotal: int}>, subtotal: int} */
    private function ringkasan(): array
    {
        $item = [];
        foreach ($this->paketProgram() as $paket) {
            $jumlah = max(0, min(self::MAKS_PER_PAKET, (int) ($this->jumlah[$paket->id] ?? 0)));
            if ($jumlah > 0) {
                $item[] = ['paket' => $paket, 'jumlah' => $jumlah, 'subtotal' => $jumlah * $paket->harga];
            }
        }

        return ['item' => $item, 'subtotal' => array_sum(array_column($item, 'subtotal'))];
    }

    private function pastikanAdaPaket(): void
    {
        if ($this->ringkasan()['subtotal'] <= 0) {
            $this->langkah = 1;

            throw ValidationException::withMessages(['jumlah' => 'Pilih minimal satu paket kado.']);
        }
    }

    private function kosongkan(): void
    {
        $this->reset(['programId', 'jumlah', 'langkah', 'nama', 'email', 'noHp', 'tampilkanNama', 'ucapan', 'bukti', 'kodeUnik', 'kodeSelesai', 'totalSelesai']);
        $this->resetValidation();
    }

    private function aturanData(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'noHp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'tampilkanNama' => ['boolean'],
            'ucapan' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function pesan(): array
    {
        return [
            'nama.required' => 'Isi nama pengirim.',
            'noHp.regex' => 'Tulis nomor WhatsApp dengan angka, misalnya 0812 3456 7890.',
            'bukti.required' => 'Unggah bukti transfer.',
            'bukti.mimes' => 'Bukti transfer harus berupa JPG, PNG, WEBP, atau PDF.',
            'bukti.max' => 'Ukuran bukti transfer maksimal 5 MB.',
        ];
    }

    private function atribut(): array
    {
        return ['nama' => 'nama', 'email' => 'email', 'noHp' => 'nomor WhatsApp', 'ucapan' => 'ucapan', 'bukti' => 'bukti transfer'];
    }
}
