<?php

namespace Tests\Feature;

use App\Livewire\Scanner;
use App\Models\Attendance;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\KonsumsiService;
use App\Services\QRCodeService;
use App\Services\TicketService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Alur hari-H dari sisi petugas: QR di undangan wisudawan dipindai untuk absensi
 * pagi, lalu untuk konsumsi. Menggantikan AttendanceScanning(Simulation)Test lama
 * yang memakai API yang sudah tidak ada.
 */
class HariHScannerTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;
    private GraduationEvent $acara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->petugas = User::factory()->create(['role' => 'scanner']);
        $this->acara = $this->buatAcara('Wisuda XXIII Gelombang II', aktif: true);
    }

    public function test_qr_undangan_mencatat_kehadiran_sekali_saja(): void
    {
        $this->travelTo(today()->setTime(8, 15));
        $tiket = $this->buatTiket('2115221001', 'Wisudawan Satu');

        Livewire::actingAs($this->petugas)->test(Scanner::class)
            ->call('scanQRCode', $tiket->qr_token_mahasiswa)
            ->assertSet('status', 'success')
            ->assertSet('scanResult.mahasiswa_name', 'Wisudawan Satu')
            ->assertSet('scanResult.npm', '2115221001')
            ->assertDispatched('show-scan-notification')
            ->call('doReset')
            ->call('scanQRCode', $tiket->qr_token_mahasiswa)
            // Scan ulang bukan kegagalan: tampil netral dengan nama dan jam hadirnya.
            ->assertSet('status', 'error')
            ->assertSet('sudahTercatat', true)
            ->assertSet('errorMessage', 'Wisudawan Satu sudah tercatat hadir pukul 08:15')
            ->assertDispatched('show-scan-notification', ['type' => 'info', 'message' => 'Wisudawan Satu sudah tercatat hadir pukul 08:15'])
            ->assertSet('scanHistory.1.sudah_tercatat', true)
            ->assertSet('scanHistory.1.message', 'Wisudawan Satu sudah tercatat hadir pukul 08:15')
            ->call('doReset')
            ->assertSet('sudahTercatat', false);

        $this->assertSame(1, Attendance::where('graduation_ticket_id', $tiket->id)->count());
        $this->assertSame($this->petugas->id, Attendance::first()->scanned_by);
    }

    public function test_scan_ditolak_sebelum_acara_diaktifkan_lalu_diterima_setelah_set_aktif(): void
    {
        $this->acara->update(['is_active' => false, 'status' => 'upcoming']);
        $tiket = $this->buatTiket('2115221002', 'Wisudawan Dua');

        $hasil = app(AttendanceService::class)->recordAttendance($tiket->qr_token_mahasiswa, $this->petugas);
        $this->assertFalse($hasil['success']);
        $this->assertSame(AttendanceService::ERROR_EVENT_NOT_ACTIVE, $hasil['reason']);

        // Admin menekan "Jadikan acara aktif" di daftar acara pada pagi hari-H.
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.graduation-events.set-active', $this->acara))->assertRedirect();

        $hasil = app(AttendanceService::class)->recordAttendance($tiket->qr_token_mahasiswa, $this->petugas);
        $this->assertTrue($hasil['success'], $hasil['message']);
    }

    public function test_set_aktif_menonaktifkan_acara_lain_yang_belum_selesai(): void
    {
        $lain = $this->buatAcara('Acara Lain', aktif: false);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.graduation-events.set-active', $lain))->assertRedirect();

        $this->assertTrue($lain->fresh()->is_active);
        $this->assertFalse($this->acara->fresh()->is_active);
    }

    public function test_qr_dari_acara_lain_atau_kadaluarsa_ditolak(): void
    {
        $lama = $this->buatAcara('Wisuda Lama', aktif: false);
        $tiketLama = $this->buatTiket('2115191001', 'Wisudawan Lama', $lama);
        $tiketKadaluarsa = $this->buatTiket('2115221003', 'Wisudawan Tiga');
        $tiketKadaluarsa->update(['expires_at' => now()->subMinute()]);

        $service = app(AttendanceService::class);

        $this->assertSame(AttendanceService::ERROR_EVENT_NOT_ACTIVE, $service->recordAttendance($tiketLama->qr_token_mahasiswa, $this->petugas)['reason']);
        $this->assertSame(AttendanceService::ERROR_TICKET_EXPIRED, $service->recordAttendance($tiketKadaluarsa->qr_token_mahasiswa, $this->petugas)['reason']);
        $this->assertSame(0, Attendance::count());
    }

    public function test_qr_rusak_palsu_atau_dipindah_acara_ditolak(): void
    {
        $tiket = $this->buatTiket('2115221004', 'Wisudawan Empat');
        $qr = app(QRCodeService::class);
        $service = app(AttendanceService::class);

        $palsu = [
            'teks acak' => 'BUKAN-QR-WISUDA',
            'potongan token' => substr($tiket->qr_token_mahasiswa, 0, 40),
            'terlalu panjang' => str_repeat('A', 1200),
            'acara diganti' => $qr->encryptQRData(['ticket_id' => $tiket->id, 'role' => 'mahasiswa', 'event_id' => $this->acara->id + 99]),
            'peran pendamping' => $qr->encryptQRData(['ticket_id' => $tiket->id, 'role' => 'pendamping1', 'event_id' => $this->acara->id]),
            'tiket tidak ada' => $qr->encryptQRData(['ticket_id' => 999999, 'role' => 'mahasiswa', 'event_id' => $this->acara->id]),
        ];

        foreach ($palsu as $jenis => $data) {
            $hasil = $service->recordAttendance($data, $this->petugas);
            $this->assertFalse($hasil['success'], "QR {$jenis} seharusnya ditolak");
            $this->assertNotEmpty($hasil['message']);
        }

        $this->assertSame(0, Attendance::count());
    }

    public function test_database_menolak_absensi_ganda_walau_dua_petugas_scan_bersamaan(): void
    {
        $tiket = $this->buatTiket('2115221005', 'Wisudawan Lima');
        Attendance::create(['graduation_ticket_id' => $tiket->id, 'role' => 'mahasiswa', 'scanned_at' => now()]);

        $this->expectException(QueryException::class);
        Attendance::create(['graduation_ticket_id' => $tiket->id, 'role' => 'mahasiswa', 'scanned_at' => now()]);
    }

    public function test_konsumsi_pagi_lalu_siang_lalu_ditolak(): void
    {
        config(['scanner.konsumsi_pagi' => true]); // acara dengan jatah pagi dan siang
        $this->travelTo(today()->setTime(9, 0));
        $tiket = $this->buatTiket('2115221006', 'Wisudawan Enam');

        $scanner = Livewire::actingAs($this->petugas)->test(Scanner::class)
            ->call('toggleScanMode', 'konsumsi')
            ->assertSet('scanMode', 'konsumsi');

        $scanner->call('scanQRCode', $tiket->qr_token_mahasiswa)->assertSet('status', 'success')->call('doReset');
        $this->assertNotNull($tiket->fresh()->konsumsi_pagi_at);
        $this->assertNull($tiket->fresh()->konsumsi_siang_at);

        // QR yang tertahan di depan kamera tidak boleh langsung memakai jatah siang.
        $this->travel(10)->seconds();
        $scanner->call('scanQRCode', $tiket->qr_token_mahasiswa)
            ->assertSet('status', 'error')
            ->assertSet('sudahTercatat', true)
            ->assertSet('errorMessage', 'Wisudawan Enam sudah mengambil konsumsi pagi pukul 09:00. Jatah siang mulai pukul 10:00.')
            ->assertDispatched('show-scan-notification', ['type' => 'info', 'message' => 'Wisudawan Enam sudah mengambil konsumsi pagi pukul 09:00. Jatah siang mulai pukul 10:00.'])
            ->assertSet('scanHistory.1.sudah_tercatat', true)
            ->assertSet('scanHistory.1.message', 'Wisudawan Enam sudah mengambil konsumsi pagi pukul 09:00. Jatah siang mulai pukul 10:00.')
            ->call('doReset');
        $this->assertNull($tiket->fresh()->konsumsi_siang_at);

        $this->travelTo(today()->setTime(12, 0));
        $scanner->call('scanQRCode', $tiket->qr_token_mahasiswa)->assertSet('status', 'success')->call('doReset');
        $this->assertNotNull($tiket->fresh()->konsumsi_siang_at);

        $scanner->call('scanQRCode', $tiket->qr_token_mahasiswa)->assertSet('status', 'error')->assertSet('sudahTercatat', true);

        // Scan konsumsi tidak ikut mencatat kehadiran.
        $this->assertSame(0, Attendance::count());
        $this->assertSame($this->petugas->id, $tiket->fresh()->konsumsi_pagi_by);
    }

    public function test_konsumsi_satu_jatah_siang_saja(): void
    {
        $this->travelTo(today()->setTime(11, 50));
        $tiket = $this->buatTiket('2115221010', 'Wisudawan Sepuluh');

        Livewire::actingAs($this->petugas)->test(Scanner::class)
            ->call('toggleScanMode', 'konsumsi')
            ->call('scanQRCode', $tiket->qr_token_mahasiswa)
            ->assertSet('status', 'success')
            ->assertDispatched('show-scan-notification', ['type' => 'success', 'message' => '✓ Wisudawan Sepuluh - Konsumsi'])
            ->call('doReset')
            ->call('scanQRCode', $tiket->qr_token_mahasiswa)
            // Scan kedua ditolak netral (sudah ambil), bukan merah.
            ->assertSet('sudahTercatat', true)
            ->assertSet('errorMessage', 'Wisudawan Sepuluh sudah mengambil konsumsi pukul 11:50.');

        $tiket->refresh();
        $this->assertNull($tiket->konsumsi_pagi_at);
        $this->assertNotNull($tiket->konsumsi_siang_at);
        $this->assertSame($this->petugas->id, $tiket->konsumsi_siang_by);
    }

    public function test_jeda_konsumsi_siang_bisa_diatur(): void
    {
        config(['scanner.konsumsi_pagi' => true]); // acara dengan jatah pagi dan siang
        config(['scanner.konsumsi_jeda_menit' => 180]);
        $this->travelTo(today()->setTime(8, 0));
        $tiket = $this->buatTiket('2115221011', 'Wisudawan Sebelas');
        $service = app(KonsumsiService::class);

        $this->assertTrue($service->recordKonsumsi($tiket->qr_token_mahasiswa, $this->petugas)['success']);

        $this->travelTo(today()->setTime(10, 59));
        $this->assertSame(KonsumsiService::ERROR_TERLALU_CEPAT, $service->recordKonsumsi($tiket->qr_token_mahasiswa, $this->petugas)['reason']);

        $this->travelTo(today()->setTime(11, 0));
        $this->assertTrue($service->recordKonsumsi($tiket->qr_token_mahasiswa, $this->petugas)['success']);
    }

    public function test_qr_salah_tetap_tampil_sebagai_gagal(): void
    {
        Livewire::actingAs($this->petugas)->test(Scanner::class)
            ->call('scanQRCode', 'BUKAN-QR-WISUDA')
            ->assertSet('status', 'error')
            ->assertSet('sudahTercatat', false)
            ->assertDispatched('show-scan-notification', fn ($nama, $data) => ($data[0]['type'] ?? null) === 'error');
    }

    public function test_pustaka_pemindai_qr_dimuat_dari_server_sendiri(): void
    {
        $this->actingAs($this->petugas)->get(route('scanner'))
            ->assertOk()
            ->assertSee(asset('js/html5-qrcode-2.3.8.min.js'), false)
            ->assertDontSee('unpkg.com', false);

        $this->assertFileExists(public_path('js/html5-qrcode-2.3.8.min.js'));
    }

    public function test_konsumsi_ditolak_bila_acara_tidak_aktif(): void
    {
        $tiket = $this->buatTiket('2115221007', 'Wisudawan Tujuh');
        $this->acara->update(['is_active' => false, 'status' => 'upcoming']);

        Livewire::actingAs($this->petugas)->test(Scanner::class)
            ->call('toggleScanMode', 'konsumsi')
            ->call('scanQRCode', $tiket->qr_token_mahasiswa)
            ->assertSet('status', 'error');

        $this->assertNull($tiket->fresh()->konsumsi_pagi_at);
    }

    public function test_absen_manual_lewat_npm_bila_qr_bermasalah(): void
    {
        $tiket = $this->buatTiket('2115221008', 'Wisudawan Delapan');
        $service = app(AttendanceService::class);

        $hasil = $service->recordManualAttendance('2115221008', null, $this->petugas);
        $this->assertTrue($hasil['success'], $hasil['message']);
        $this->assertSame(1, Attendance::where('graduation_ticket_id', $tiket->id)->count());

        // Diulang tidak menggandakan, dan NPM yang salah dijelaskan.
        $service->recordManualAttendance('2115221008', null, $this->petugas);
        $this->assertSame(1, Attendance::count());
        $this->assertStringContainsString('tidak ditemukan', $service->recordManualAttendance('0000000000', null, $this->petugas)['message']);

        // Setelah absen manual, QR-nya tercatat sudah hadir.
        $this->assertSame(AttendanceService::ERROR_DUPLICATE, $service->recordAttendance($tiket->qr_token_mahasiswa, $this->petugas)['reason']);
    }

    public function test_antrean_seratus_wisudawan_semua_tercatat_dan_statistik_cocok(): void
    {
        $service = app(AttendanceService::class);
        $tiket = collect(range(1, 100))->map(fn ($i) => $this->buatTiket('21152299' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), "Wisudawan {$i}"));

        $gagal = $tiket->reject(fn ($t) => $service->recordAttendance($t->qr_token_mahasiswa, $this->petugas)['success']);

        $this->assertCount(0, $gagal);
        $this->assertSame(100, Attendance::count());

        $statistik = $service->getStatistics($this->acara);
        $this->assertSame(100, $statistik['total_registered']);
        $this->assertSame(100, $statistik['total_attended']);
    }

    public function test_halaman_scanner_wajib_login_petugas(): void
    {
        $this->get(route('scanner'))->assertRedirect();
        $this->actingAs($this->petugas)->get(route('scanner'))->assertOk()->assertSeeLivewire(Scanner::class);
    }

    public function test_undangan_menampilkan_qr_dari_kode_pendek_tiket(): void
    {
        $tiket = $this->buatTiket('2115221009', 'Wisudawan Sembilan')->refresh();

        // QR undangan berisi kode pendek (longgar); token lama tetap diterima scanner.
        $this->mock(QRCodeService::class, function ($mock) use ($tiket) {
            $mock->shouldReceive('generateQRCode')->once()->with($tiket->qr_kode)->andReturn('data:image/png;base64,QRUJI');
        });

        $this->get(route('invitation.show', $tiket->magic_link_token))
            ->assertOk()
            ->assertSee('Wisudawan Sembilan')
            ->assertSee('data:image/png;base64,QRUJI', false);
    }

    public function test_tiket_berlaku_sepanjang_hari_acara(): void
    {
        $this->travelTo($this->acara->date->copy()->setTime(6, 0));
        $tiket = $this->buatTiket('2115221010', 'Wisudawan Sepuluh');

        $this->travelTo($this->acara->date->copy()->setTime(23, 30));
        $this->assertTrue(app(AttendanceService::class)->recordAttendance($tiket->qr_token_mahasiswa, $this->petugas)['success']);
    }

    private function buatAcara(string $nama, bool $aktif): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $nama, 'date' => now()->toDateString(), 'time' => '08:00:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung',
            'is_active' => $aktif, 'status' => $aktif ? 'active' : 'upcoming',
        ]);
    }

    private function buatTiket(string $npm, string $nama, ?GraduationEvent $acara = null): GraduationTicket
    {
        $acara ??= $this->acara;
        $mahasiswa = Mahasiswa::create([
            'npm' => $npm, 'nama' => $nama, 'program_studi' => 'Teknik Mesin', 'ipk' => 3.5,
            'password' => 'rahasia', 'graduation_event_id' => $acara->id,
        ]);

        return app(TicketService::class)->createTicket($mahasiswa, $acara);
    }
}
