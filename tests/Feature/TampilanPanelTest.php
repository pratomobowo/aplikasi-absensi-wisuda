<?php

namespace Tests\Feature;

use App\Livewire\StudentDashboard;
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

    public function test_login_wisudawan_hanya_lewat_sso(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->get(route('student.login'))->assertOk();
        }

        config(['services.sso.issuer' => 'https://sso.contoh.test', 'services.sso.client_id' => 'id', 'services.sso.client_secret' => 'rahasia']);

        $this->get(route('student.login'))
            ->assertSee('Masuk wisudawan')
            ->assertSee('Masuk dengan SSO USB YPKP')
            ->assertDontSee('id="npm"', false)
            ->assertDontSee('type="password"', false);

        $this->withSession(['sso_error' => 'Akun SSO Anda tidak terdaftar sebagai wisudawan.'])
            ->get(route('student.login'))
            ->assertSee('role="alert"', false)
            ->assertSee('Akun SSO Anda tidak terdaftar sebagai wisudawan.');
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

    private function wisudawan(array $lain = []): Mahasiswa
    {
        return Mahasiswa::create(array_merge([
            'npm' => '2001', 'nama' => 'Sari Wulandari', 'program_studi' => 'Informatika', 'jenjang' => 'S1',
            'ipk' => 3.75, 'password' => 'rahasia-lama', 'password_changed_at' => now(),
        ], $lain));
    }

    public function test_wisudawan_tidak_bisa_mengubah_password_karena_memakai_sso(): void
    {
        $mahasiswa = $this->wisudawan(['password_changed_at' => null]);

        // Login pertama tidak lagi dipaksa ganti password; alamat lama dialihkan ke dashboard.
        $this->actingAs($mahasiswa, 'mahasiswa')->get(route('student.dashboard'))->assertOk();
        $this->actingAs($mahasiswa, 'mahasiswa')->get('/student/change-password')->assertRedirect('/student/dashboard');

        Livewire::actingAs($mahasiswa, 'mahasiswa')
            ->test(StudentDashboard::class)
            ->call('setActiveMenu', 'keamanan')
            ->assertSee('Password mengikuti akun SSO kampus')
            ->assertDontSee('Ubah password');
    }

    public function test_dashboard_wisudawan_hanya_baca_tanpa_upload_atau_hapus_foto(): void
    {
        $mahasiswa = $this->wisudawan(['foto_wisuda' => 'asli.jpg']);
        $komponen = Livewire::actingAs($mahasiswa, 'mahasiswa')->test(StudentDashboard::class);

        foreach (['uploadFoto', 'deleteFoto'] as $aksi) {
            try {
                $komponen->call($aksi);
                $this->fail("Aksi {$aksi} masih bisa dipanggil.");
            } catch (\Livewire\Exceptions\MethodNotFoundException) {
                // Sesuai harapan: aksi sudah tidak ada.
            }
        }

        foreach (['mahasiswa', 'undanganWisuda'] as $properti) {
            try {
                $komponen->set($properti, null);
                $this->fail("Properti {$properti} masih bisa diubah dari browser.");
            } catch (\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException) {
                // Sesuai harapan: properti terkunci.
            }
        }

        $this->assertSame('asli.jpg', $mahasiswa->fresh()->foto_wisuda);
        $this->actingAs($mahasiswa, 'mahasiswa')->get(route('student.dashboard'))->assertOk()
            ->assertDontSee('type="file"', false)
            ->assertDontSee('wire:model="foto"', false);
    }

    public function test_dashboard_wisudawan_bergaya_brand_dan_menu_terjaga(): void
    {
        $mahasiswa = $this->wisudawan();

        $this->actingAs($mahasiswa, 'mahasiswa')->get(route('student.dashboard'))->assertOk()
            ->assertSee('Halo, Sari Wulandari')
            ->assertSee('aria-current="true"', false)
            ->assertSee('Keluar')
            ->assertDontSee('Logout');

        Livewire::actingAs($mahasiswa, 'mahasiswa')
            ->test(StudentDashboard::class)
            ->call('setActiveMenu', 'undangan')
            ->assertSee('Undangan belum tersedia')
            ->call('setActiveMenu', 'tidak-ada')
            ->assertSet('activeMenu', 'undangan');
    }

    public function test_scanner_panitia_berbahasa_indonesia_dan_bisa_diperbesar(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'scanner']))
            ->get(route('scanner'))->assertOk()
            ->assertSee('Mode pindai')
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('Pindaian terakhir')
            ->assertDontSee('user-scalable=no', false)
            ->assertDontSee('Panel admin')
            ->assertDontSee('Last Scanned');
    }
}
