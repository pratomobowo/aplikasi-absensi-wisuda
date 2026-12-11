<?php

namespace Tests\Feature;

use App\Models\GraduationEvent;
use App\Models\LayoutWisuda;
use App\Models\Mahasiswa;
use App\Services\DenahKursi;
use App\Services\QRCodeService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Denah3dTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->folder = sys_get_temp_dir().'/denah-uji-'.uniqid();
        mkdir($this->folder);
        $this->app->instance(DenahKursi::class, new DenahKursi($this->folder));
        $this->partialMock(QRCodeService::class, fn ($mock) => $mock->shouldReceive('generateQRCode')->andReturn('data:image/png;base64,QR'));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->folder.'/*') ?: []);
        rmdir($this->folder);

        parent::tearDown();
    }

    public function test_tanpa_berkas_denah_halaman_3d_menulis_belum_tersedia(): void
    {
        $acara = $this->acara();
        LayoutWisuda::create(['graduation_event_id' => $acara->id, 'title' => 'Layout', 'filename' => 'denah.png', 'original_filename' => 'denah.png', 'file_size' => 10]);

        $this->get('/layout-wisuda/3d')->assertOk()
            ->assertSee('Denah 3D belum tersedia')
            ->assertDontSee('vendor/three/three.min.js');

        $this->get('/layout-wisuda')->assertOk()->assertDontSee('Lihat denah 3D');
    }

    public function test_denah_3d_tampil_untuk_acara_publik(): void
    {
        $acara = $this->acara();
        $this->tulisDenah($acara);
        LayoutWisuda::create(['graduation_event_id' => $acara->id, 'title' => 'Layout', 'filename' => 'denah.png', 'original_filename' => 'denah.png', 'file_size' => 10]);

        $this->get('/layout-wisuda/3d')->assertOk()
            ->assertSee('Wisuda Desember')
            ->assertSee('vendor/three/three.min.js', false)
            ->assertSee('js/denah3d.js', false)
            ->assertSee('"SM14"', false);

        $this->get('/layout-wisuda')->assertOk()
            ->assertSee('Lihat denah 3D')
            ->assertSee(route('layout-wisuda.3d'), false);
    }

    public function test_undangan_menautkan_kursi_yang_ada_di_denah(): void
    {
        $acara = $this->acara();
        $this->tulisDenah($acara);

        $ada = $this->undangan($acara, '2115223001', ' sm14 ');
        $this->get(route('invitation.show', $ada))->assertOk()
            ->assertSee(route('layout-wisuda.3d').'#SM14', false);

        $tidak = $this->undangan($acara, '2115223002', 'SI5');
        $this->get(route('invitation.show', $tidak))->assertOk()
            ->assertSee('SI5')
            ->assertDontSee('denah 3D');
    }

    public function test_cari_kursi_lewat_npm(): void
    {
        $acara = $this->acara();
        $this->tulisDenah($acara);
        $this->undangan($acara, '2115223001', 'sm14');
        $this->undangan($acara, '2115223002', 'SI5');
        Mahasiswa::create(['npm' => '2115223003', 'nama' => 'Tanpa Kursi', 'program_studi' => 'Manajemen', 'ipk' => 3.2, 'password' => 'rahasia', 'graduation_event_id' => $acara->id]);
        $lain = GraduationEvent::create(['name' => 'Wisuda Lama', 'date' => now()->subMonths(6)->toDateString(), 'time' => '08:00:00', 'location_name' => 'Gedung', 'location_address' => 'Bandung', 'is_active' => false, 'status' => 'completed']);
        Mahasiswa::create(['npm' => '2115223004', 'nama' => 'Acara Lain', 'program_studi' => 'Manajemen', 'ipk' => 3.2, 'password' => 'rahasia', 'graduation_event_id' => $lain->id, 'nomor_kursi' => 'SM13']);

        $this->getJson('/layout-wisuda/3d/cari?npm=2115223001')->assertOk()
            ->assertJson(['ditemukan' => true, 'nama' => 'Wisudawan 2115223001', 'kode' => 'SM14', 'di_denah' => true])
            ->assertJsonMissingPath('ipk');

        $this->getJson('/layout-wisuda/3d/cari?npm=2115223002')->assertOk()
            ->assertJson(['ditemukan' => true, 'kode' => 'SI5', 'di_denah' => false]);

        $this->getJson('/layout-wisuda/3d/cari?npm=2115223003')->assertOk()
            ->assertJson(['ditemukan' => true, 'kode' => null]);

        $this->getJson('/layout-wisuda/3d/cari?npm=2115223004')->assertOk()
            ->assertJson(['ditemukan' => false]);

        $this->getJson('/layout-wisuda/3d/cari?npm=abc')->assertStatus(422);

        $this->get('/layout-wisuda/3d')->assertSee(str_replace("/", "\\/", route("layout-wisuda.3d.cari")), false);
    }

    private function acara(): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => 'Wisuda Desember', 'date' => now()->addDays(5)->toDateString(), 'time' => '08:00:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung',
            'is_active' => true, 'status' => 'upcoming',
        ]);
    }

    private function tulisDenah(GraduationEvent $acara): void
    {
        file_put_contents($this->folder.'/acara-'.$acara->id.'.json', json_encode([
            'skala' => 0.05, 'pusat' => [940, 540], 'lantai' => [40, 55, 1790, 1030],
            'prodi' => [['SM', 'Manajemen', '#f2d600']],
            'kursi' => [['SM14', 457, 337], ['SM13', 457, 350]],
            'ortu' => [], 'objek' => [], 'alur' => [], 'label' => [],
            'panggung' => ['x1' => 102, 'y1' => 390, 'x2' => 275, 'y2' => 690, 'tinggi' => 1, 'tangga' => [], 'senat' => [], 'podium' => [239, 607]],
        ]));
    }

    private function undangan(GraduationEvent $acara, string $npm, string $kursi): string
    {
        $mahasiswa = Mahasiswa::create([
            'npm' => $npm, 'nama' => 'Wisudawan '.$npm, 'program_studi' => 'Manajemen', 'ipk' => 3.5,
            'password' => 'rahasia', 'graduation_event_id' => $acara->id, 'nomor_kursi' => $kursi,
        ]);

        return app(TicketService::class)->createTicket($mahasiswa, $acara)->magic_link_token;
    }
}
