<?php

namespace Tests\Feature;

use App\Models\GraduationEvent;
use App\Models\TamuUndangan;
use App\Services\GambarSosial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Tautan yang dibagikan tampil dengan kartu bergambar (Open Graph / Twitter).
 */
class MetaSosialTest extends TestCase
{
    use RefreshDatabase;

    private GambarSosial $gambar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->gambar = app(GambarSosial::class);
    }

    public function test_halaman_depan_memakai_kartu_acara_terdekat(): void
    {
        $acara = $this->acara('Wisuda XXIII Gelombang II');

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.$this->gambar->url($acara).'">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:locale" content="id_ID">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    }

    public function test_tanpa_acara_memakai_kartu_umum(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.$this->gambar->url(null).'">', false);
    }

    public function test_undangan_tamu_memakai_kartu_acaranya(): void
    {
        $acara = $this->acara('Wisuda XXIII Gelombang II');
        $tamu = TamuUndangan::create([
            'graduation_event_id' => $acara->id,
            'nama' => 'Dr. Rina Kartika, M.Si.',
            'kategori' => 'pejabat',
        ]);

        $this->get(route('tamu-invitation.show', ['token' => $tamu->token]))
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Undangan Wisuda XXIII Gelombang II">', false)
            ->assertSee('content="Undangan resmi untuk Dr. Rina Kartika, M.Si. · '.$acara->date->locale('id')->isoFormat('dddd, D MMMM YYYY').' · Harris Hotel"', false)
            ->assertSee('<meta property="og:image" content="'.$this->gambar->url($acara, undangan: true).'">', false);

        $this->assertStringContainsString('/gambar-sosial/'.$acara->id.'-undangan/', $this->gambar->url($acara, undangan: true));
    }

    public function test_versi_gambar_berubah_saat_data_acara_berubah(): void
    {
        $acara = $this->acara('Wisuda XXIII Gelombang II');
        $lama = $this->gambar->versi($acara);

        $acara->update(['location_name' => 'Gedung Baru']);

        $this->assertNotSame($lama, $this->gambar->versi($acara));
        $this->assertNotSame($this->gambar->versi($acara), $this->gambar->versi($acara, undangan: true));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{12}$/', $this->gambar->versi(null));
    }

    public function test_gambar_disajikan_dari_disk_dengan_cache_panjang(): void
    {
        $acara = $this->acara('Wisuda XXIII Gelombang II');
        $path = $this->gambar->path($acara, undangan: true);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, 'jpeg-palsu');

        try {
            $respons = $this->get($this->gambar->url($acara, undangan: true));

            $respons->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $this->assertStringContainsString('immutable', $respons->headers->get('Cache-Control'));
        } finally {
            File::delete($path);
        }
    }

    public function test_versi_atau_acara_yang_salah_ditolak(): void
    {
        $acara = $this->acara('Wisuda XXIII Gelombang II');

        $this->get(route('gambar-sosial', ['acara' => $acara->id, 'versi' => 'aaaaaaaaaaaa']))->assertNotFound();
        $this->get(route('gambar-sosial', ['acara' => 999, 'versi' => $this->gambar->versi($acara)]))->assertNotFound();
        // Versi kartu acara biasa tidak berlaku untuk kartu undangan.
        $this->get(route('gambar-sosial', ['acara' => $acara->id.'-undangan', 'versi' => $this->gambar->versi($acara)]))->assertNotFound();
        $this->get('/gambar-sosial/abc/'.$this->gambar->versi(null))->assertNotFound();
    }

    private function acara(string $nama): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $nama, 'date' => now()->addDays(10)->toDateString(), 'time' => '08:00:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung', 'is_active' => false, 'status' => 'upcoming',
        ]);
    }
}
