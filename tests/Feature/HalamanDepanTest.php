<?php

namespace Tests\Feature;

use App\Models\GraduationEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HalamanDepanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_menampilkan_acara_terdekat_yang_belum_lewat(): void
    {
        $this->acara('Wisuda XXII Gelombang I', now()->subMonths(6), 'completed');
        $dekat = $this->acara('Wisuda XXIII Gelombang II', now()->addDays(10), 'upcoming');
        $this->acara('Wisuda XXIV Gelombang I', now()->addDays(200), 'upcoming');

        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('Wisuda berikutnya')
            ->assertSee('Wisuda XXIII Gelombang II')
            ->assertSee($dekat->date->locale('id')->isoFormat('D MMMM YYYY'))
            ->assertSee('10 hari lagi')
            ->assertSee('08.00 WIB')
            ->assertSee('Harris Hotel')
            ->assertDontSee('Wisuda XXIV Gelombang I')
            ->assertDontSee('Wisuda XXII Gelombang I');
    }

    public function test_acara_hari_ini_masih_ditampilkan(): void
    {
        $this->acara('Wisuda Hari Ini', now(), 'active');

        $this->get('/')->assertOk()->assertSee('Wisuda Hari Ini')->assertSee('Hari ini');
    }

    public function test_tanpa_acara_mendatang_tampil_umum(): void
    {
        $this->acara('Wisuda Lama', now()->subDays(3), 'active');
        $this->acara('Wisuda Ditutup', now()->addDays(5), 'completed');

        $this->get('/')
            ->assertOk()
            ->assertSee('Wisuda Universitas Sangga Buana YPKP')
            ->assertDontSee('Wisuda berikutnya')
            ->assertDontSee('Wisuda Lama')
            ->assertDontSee('Wisuda Ditutup');
    }

    public function test_tidak_ada_tautan_mati_dan_tombol_punya_nama(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('href="#"', false)
            ->assertSee('aria-label="Buka menu"', false)
            ->assertSee('aria-label="Tutup menu"', false)
            ->assertSee('Lewati ke konten')
            ->assertSee(url('/student/login'), false)
            ->assertSee(url('/data-wisudawan'), false);
    }

    public function test_admin_yang_sudah_masuk_diarahkan_ke_dashboard_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('Buka panel admin')
            ->assertDontSee('href="'.url('/admin').'"', false);

        // Alamat lama /admin tidak lagi memantul ke halaman depan.
        $this->actingAs($admin)->get('/admin')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_petugas_scan_yang_sudah_masuk_diarahkan_ke_scanner(): void
    {
        $petugas = User::factory()->create(['role' => 'scanner']);

        $this->actingAs($petugas)->get('/')
            ->assertOk()
            ->assertSee('href="'.route('scanner').'"', false)
            ->assertSee('Buka scanner')
            ->assertDontSee('Panel admin');

        $this->actingAs($petugas)->get('/admin')->assertRedirect(route('scanner'));
    }

    public function test_tamu_yang_membuka_admin_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    private function acara(string $nama, $tanggal, string $status): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $nama, 'date' => $tanggal->toDateString(), 'time' => '08:00:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung',
            'is_active' => $status === 'active', 'status' => $status,
        ]);
    }
}
