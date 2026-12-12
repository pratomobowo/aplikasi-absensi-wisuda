<?php

namespace Tests\Feature;

use App\Livewire\AbsenManual;
use App\Models\Attendance;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Halaman absen manual hari-H: cari nama/NPM, data langsung tampil, tandai hadir.
 */
class AbsenManualTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;
    private GraduationEvent $acara;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->petugas = User::factory()->create(['role' => 'scanner', 'name' => 'Petugas Pintu']);
        $this->acara = $this->buatAcara('Wisuda XXIII Gelombang II', aktif: true);
    }

    public function test_petugas_scan_dan_admin_bisa_membuka_halaman(): void
    {
        $this->actingAs($this->petugas)->get('/scanner/manual')->assertOk()->assertSee('Cari nama atau NPM');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/scanner/manual')->assertOk();

        // Menu panel admin: tepat di bawah Scan Absensi.
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Scan Absensi', 'Absen Manual', 'Kehadiran'])
            ->assertSee(route('scanner.manual'));

        // Tautan dari halaman scanner.
        $this->actingAs($this->petugas)->get('/scanner')->assertOk()->assertSee(route('scanner.manual'));
    }

    public function test_tamu_harus_login(): void
    {
        $this->get('/scanner/manual')->assertRedirect();
    }

    public function test_cari_nama_atau_npm_langsung_menampilkan_data(): void
    {
        $this->buatTiket('2113221007', 'Nurjanah Asyari', kursi: 'IF12');
        $this->buatTiket('1111221072', 'Fitria Nur Fazri');
        $lain = $this->buatAcara('Wisuda Lama', aktif: false);
        $this->buatTiket('2113221099', 'Nurjanah Lain', acara: $lain);

        Livewire::actingAs($this->petugas)->test(AbsenManual::class)
            ->set('cari', 'n')
            ->assertSee('Ketik minimal 2 huruf')
            ->set('cari', 'nurjanah')
            ->assertSee('Nurjanah Asyari')
            ->assertSee('2113221007')
            ->assertSee('IF12')
            ->assertSee('Belum hadir')
            ->assertDontSee('Nurjanah Lain') // acara lain tidak ikut
            ->assertDontSee('Fitria')
            ->set('cari', '111122')
            ->assertSee('Fitria Nur Fazri')
            ->assertDontSee('Nurjanah')
            ->set('cari', 'zzzz')
            ->assertSee('Tidak ada wisudawan yang cocok');
    }

    public function test_tandai_hadir_mencatat_sekali_dan_menampilkan_status(): void
    {
        $this->travelTo(today()->setTime(7, 40));
        $tiket = $this->buatTiket('2113221007', 'Nurjanah Asyari');
        $id = $tiket->mahasiswa_id;

        Livewire::actingAs($this->petugas)->test(AbsenManual::class)
            ->set('cari', 'Nurjanah')
            ->call('hadirkan', $id)
            ->assertSet('pesanBerhasil', true)
            ->assertSet('pesan', 'Nurjanah Asyari (2113221007) tercatat hadir pukul 07:40.')
            ->assertSee('Sudah hadir · 07:40')
            ->assertSee('oleh Petugas Pintu')
            ->assertDontSee('Tandai Nurjanah')
            ->call('hadirkan', $id)
            ->assertSet('pesan', 'Nurjanah Asyari sudah tercatat hadir sebelumnya.');

        $this->assertSame(1, Attendance::where('graduation_ticket_id', $tiket->id)->where('role', 'mahasiswa')->count());
        $this->assertSame($this->petugas->id, Attendance::first()->scanned_by);
    }

    public function test_tombol_konsumsi_mencatat_pagi_lalu_siang_dengan_jeda(): void
    {
        config(['scanner.konsumsi_pagi' => true]); // acara dengan jatah pagi dan siang
        $this->travelTo(today()->setTime(9, 0));
        $tiket = $this->buatTiket('2113221007', 'Nurjanah Asyari');
        $id = $tiket->mahasiswa_id;

        $komponen = Livewire::actingAs($this->petugas)->test(AbsenManual::class)
            ->set('cari', '2113221007')
            ->assertSee('Konsumsi pagi')
            ->assertSee('belum ambil')
            ->call('konsumsi', $id)
            ->assertSet('pesanBerhasil', true)
            ->assertSet('pesan', 'Nurjanah Asyari (2113221007) tercatat konsumsi pagi pukul 09:00.')
            ->assertSee('pagi 09:00')
            ->assertSee('Konsumsi siang')
            // Siang belum boleh: masih dalam jeda.
            ->call('konsumsi', $id)
            ->assertSet('pesanBerhasil', false);

        $this->assertNull($tiket->fresh()->konsumsi_siang_at);

        $this->travelTo(today()->setTime(11, 30));
        $komponen->call('konsumsi', $id)
            ->assertSet('pesanBerhasil', true)
            ->assertSet('pesan', 'Nurjanah Asyari (2113221007) tercatat konsumsi siang pukul 11:30.')
            ->assertSee('Konsumsi lengkap');

        $tiket->refresh();
        $this->assertSame($this->petugas->id, $tiket->konsumsi_pagi_by);
        $this->assertSame($this->petugas->id, $tiket->konsumsi_siang_by);
        // Konsumsi tidak mencatat kehadiran.
        $this->assertSame(0, Attendance::count());
    }

    public function test_tombol_konsumsi_satu_jatah(): void
    {
        $this->travelTo(today()->setTime(12, 5));
        $tiket = $this->buatTiket('2113221007', 'Nurjanah Asyari');

        Livewire::actingAs($this->petugas)->test(AbsenManual::class)
            ->set('cari', 'Nurjanah')
            ->assertSee('Konsumsi')
            ->assertDontSee('Konsumsi pagi')
            ->call('konsumsi', $tiket->mahasiswa_id)
            ->assertSet('pesanBerhasil', true)
            ->assertSet('pesan', 'Nurjanah Asyari (2113221007) tercatat konsumsi pukul 12:05.')
            ->assertSee('sudah ambil 12:05')
            ->assertSee('Sudah konsumsi')
            ->call('konsumsi', $tiket->mahasiswa_id)
            ->assertSet('pesanBerhasil', false)
            ->assertSet('pesan', 'Nurjanah Asyari sudah mengambil konsumsi pukul 12:05.');

        $this->assertNull($tiket->fresh()->konsumsi_pagi_at);
        $this->assertNotNull($tiket->fresh()->konsumsi_siang_at);
    }

    public function test_tidak_bisa_menghadirkan_wisudawan_acara_lain(): void
    {
        $lain = $this->buatAcara('Wisuda Lama', aktif: false);
        $tiket = $this->buatTiket('2113221099', 'Wisudawan Lama', acara: $lain);

        Livewire::actingAs($this->petugas)->test(AbsenManual::class)
            ->call('hadirkan', $tiket->mahasiswa_id)
            ->assertSet('pesanBerhasil', false)
            ->call('konsumsi', $tiket->mahasiswa_id)
            ->assertSet('pesanBerhasil', false);

        $this->assertNull($tiket->fresh()->konsumsi_pagi_at);

        $this->assertSame(0, Attendance::count());
    }

    public function test_komponen_menolak_yang_bukan_admin_atau_petugas(): void
    {
        // Wisudawan login lewat guard terpisah, jadi di guard bawaan ia tidak punya peran.
        Livewire::test(AbsenManual::class)->assertForbidden();
    }

    private function buatAcara(string $nama, bool $aktif): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $nama, 'date' => now()->toDateString(), 'time' => '08:00:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung',
            'is_active' => $aktif, 'status' => $aktif ? 'active' : 'upcoming',
        ]);
    }

    private function buatTiket(string $npm, string $nama, ?GraduationEvent $acara = null, ?string $kursi = null): GraduationTicket
    {
        $acara ??= $this->acara;
        $mahasiswa = Mahasiswa::create([
            'npm' => $npm, 'nama' => $nama, 'program_studi' => 'Teknik Informatika', 'ipk' => 3.5,
            'password' => 'rahasia', 'graduation_event_id' => $acara->id, 'nomor_kursi' => $kursi,
        ]);

        return app(TicketService::class)->createTicket($mahasiswa, $acara);
    }
}
