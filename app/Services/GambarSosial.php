<?php

namespace App\Services;

use App\Models\GraduationEvent;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Spatie\Browsershot\Browsershot;
use Throwable;

/**
 * Gambar pratinjau tautan (Open Graph) 1200x630 bergaya brand, satu per acara.
 *
 * Gambar dibuat sekali lewat Browsershot lalu disimpan; versinya ikut berubah bila data acara
 * atau desain berubah, sehingga WhatsApp dan media sosial lain memuat gambar yang baru.
 * Tautan undangan memakai varian kartu berlabel "Undangan".
 */
class GambarSosial
{
    /** Naikkan bila template resources/views/gambar-sosial/kartu.blade.php diubah. */
    private const DESAIN = '2';

    public const LEBAR = 1200;
    public const TINGGI = 630;

    /** Segmen URL dan nama berkas: "umum", "{id}", atau "{id}-undangan". */
    public function kunci(?GraduationEvent $acara, bool $undangan = false): string
    {
        if (! $acara) {
            return 'umum';
        }

        return $acara->id.($undangan ? '-undangan' : '');
    }

    public function versi(?GraduationEvent $acara, bool $undangan = false): string
    {
        return substr(sha1(json_encode([
            self::DESAIN,
            $this->kunci($acara, $undangan),
            $acara?->name,
            $acara?->date?->toDateString(),
            $acara?->location_name,
        ])), 0, 12);
    }

    public function url(?GraduationEvent $acara, bool $undangan = false): string
    {
        return route('gambar-sosial', [
            'acara' => $this->kunci($acara, $undangan),
            'versi' => $this->versi($acara, $undangan),
        ]);
    }

    public function path(?GraduationEvent $acara, bool $undangan = false): string
    {
        return storage_path('app/gambar-sosial/'.$this->kunci($acara, $undangan).'-'.$this->versi($acara, $undangan).'.jpg');
    }

    /**
     * Buat gambar setelah respons terkirim bila belum ada. Orang yang membuka halaman sebelum
     * membagikannya sudah menyiapkan gambar, sehingga perayap WhatsApp tidak perlu menunggu.
     */
    public function siapkan(?GraduationEvent $acara, bool $undangan = false): void
    {
        if (app()->runningUnitTests() || is_file($this->path($acara, $undangan))) {
            return;
        }

        app()->terminating(function () use ($acara, $undangan) {
            try {
                $this->buat($acara, $undangan);
            } catch (Throwable $e) {
                Log::warning('Gambar pratinjau tautan gagal disiapkan', ['acara' => $acara?->id, 'galat' => $e->getMessage()]);
            }
        });
    }

    /** Pastikan gambar ada di disk, lalu kembalikan path-nya. */
    public function buat(?GraduationEvent $acara, bool $undangan = false): string
    {
        $path = $this->path($acara, $undangan);
        if (is_file($path)) {
            return $path;
        }

        File::ensureDirectoryExists(dirname($path));

        $html = view('gambar-sosial.kartu', [
            'acara' => $acara,
            'undangan' => $undangan && $acara,
            'logo' => $this->dataUri('logo-ewisuda-putih.png'),
            'segel' => $this->dataUri('images/logo-sanggabuana-putih.png'),
        ])->render();

        // Tulis ke berkas sementara dulu supaya permintaan lain tidak pernah membaca gambar setengah jadi.
        $sementara = $path.'.'.getmypid().'.tmp.jpg';
        Browsershot::html($html)
            ->noSandbox()
            ->windowSize(self::LEBAR, self::TINGGI)
            ->setScreenshotType('jpeg', 88)
            ->waitUntilNetworkIdle()
            ->timeout(60)
            ->save($sementara);

        rename($sementara, $path);

        return $path;
    }

    private function dataUri(string $berkasPublik): string
    {
        return 'data:image/png;base64,'.base64_encode(File::get(public_path($berkasPublik)));
    }
}
