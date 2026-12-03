<?php

namespace Tests\Feature;

use App\Livewire\StudentLogin;
use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TampilanPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_halaman_login_wisudawan_tidak_dibatasi_saat_dibuka_berulang(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->get(route('student.login'))->assertOk();
        }

        $this->get(route('student.login'))
            ->assertSee('Masuk wisudawan')
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('aria-label="Tampilkan password"', false)
            ->assertDontSee('Ingat saya selama 30 hari');
    }

    public function test_galat_login_wisudawan_tertaut_ke_isiannya(): void
    {
        Livewire::test(StudentLogin::class)
            ->call('login')
            ->assertHasErrors(['npm', 'password'])
            ->assertSeeHtml('aria-invalid="true" aria-describedby="npm-galat"')
            ->assertSeeHtml('id="npm-galat"');
    }

    public function test_login_admin_berbahasa_indonesia_dan_galat_tertaut(): void
    {
        User::factory()->create(['email' => 'admin@contoh.test', 'password' => bcrypt('benar'), 'role' => 'admin']);

        $this->get(route('admin.login'))->assertOk()
            ->assertSee('Masuk panel admin')
            ->assertSee('autocomplete="username"', false)
            ->assertDontSee('Remember me');

        $this->from(route('admin.login'))
            ->post(route('admin.login'), ['email' => 'admin@contoh.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau password salah. Periksa lagi lalu coba masuk kembali.']);

        $this->get(route('admin.login'))
            ->assertSee('Email atau password salah.')
            ->assertSee('aria-invalid="true" aria-describedby="email-galat"', false);
    }

    public function test_dashboard_menunjukkan_pekerjaan_yang_tersisa_per_acara(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $acara = GraduationEvent::create([
            'name' => 'Wisuda Desember', 'date' => now()->addDays(10)->toDateString(), 'time' => '08:00:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung', 'is_active' => false, 'status' => 'upcoming',
        ]);
        foreach (['1001', '1002', '1003'] as $npm) {
            Mahasiswa::create([
                'npm' => $npm, 'nama' => 'Wisudawan '.$npm, 'program_studi' => 'Informatika', 'jenjang' => 'S1',
                'ipk' => 3.5, 'password' => 'rahasia', 'graduation_event_id' => $acara->id,
            ]);
        }

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('Wisuda Desember')
            ->assertSee('Belum ada acara yang aktif')
            ->assertSee('3 wisudawan belum punya tiket undangan.')
            ->assertSee('Acara ini belum aktif.')
            ->assertSeeInOrder(['Tiket undangan', '0', 'dari 3 wisudawan'])
            ->assertSee('aria-current="page"', false)
            ->assertSee('Lewati ke konten')
            ->assertDontSee('Logout');
    }
}
