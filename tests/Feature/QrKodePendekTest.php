<?php

namespace Tests\Feature;

use App\Livewire\Scanner;
use App\Models\Attendance;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use App\Models\TamuUndangan;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\QRCodeService;
use App\Services\TamuUndanganService;
use App\Services\TicketService;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * QR undangan memakai kode pendek supaya longgar dan mudah dipindai,
 * sementara QR lama (token terenkripsi) yang sudah terunduh tetap berlaku.
 */
class QrKodePendekTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;
    private GraduationEvent $acara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->petugas = User::factory()->create(['role' => 'scanner']);
        $this->acara = GraduationEvent::create([
            'name' => 'Wisuda XXIII Gelombang II', 'date' => now()->toDateString(), 'time' => '06:30:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung',
            'is_active' => true, 'status' => 'active',
        ]);
    }

    public function test_tiket_dan_tamu_baru_mendapat_kode_pendek_yang_longgar(): void
    {
        $tiket = $this->buatTiket('2115221001', 'Wisudawan Satu');
        $tamu = $this->buatTamu();

        $this->assertMatchesRegularExpression('/^W-[A-HJ-NP-Z2-9]{16}$/', $tiket->qr_kode);
        $this->assertMatchesRegularExpression('/^T-[A-HJ-NP-Z2-9]{16}$/', $tamu->qr_kode);
        $this->assertNotEmpty($tiket->qr_token_mahasiswa, 'token lama tetap dibuat');

        // QR versi 2 (25x25 modul) dengan koreksi error Q; QR lama versi 13 (69x69).
        $qr = Encoder::encode($tiket->qr_kode, ErrorCorrectionLevel::Q(), Encoder::DEFAULT_BYTE_MODE_ECODING);
        $this->assertSame(2, $qr->getVersion()->getVersionNumber());
    }

    public function test_kode_baru_dan_token_lama_sama_sama_mencatat_kehadiran(): void
    {
        $this->travelTo(today()->setTime(7, 5));
        $baru = $this->buatTiket('2115221002', 'Pakai QR Baru');
        $lama = $this->buatTiket('2115221003', 'Pakai QR Lama');

        Livewire::actingAs($this->petugas)->test(Scanner::class)
            ->call('scanQRCode', $baru->qr_kode)
            ->assertSet('status', 'success')
            ->assertSet('scanResult.mahasiswa_name', 'Pakai QR Baru')
            ->call('doReset')
            ->call('scanQRCode', $lama->qr_token_mahasiswa)
            ->assertSet('status', 'success')
            ->assertSet('scanResult.mahasiswa_name', 'Pakai QR Lama')
            ->call('doReset')
            // Orang yang sama memindai QR lama setelah QR baru: tetap dianggap sudah hadir.
            ->call('scanQRCode', $baru->qr_token_mahasiswa)
            ->assertSet('sudahTercatat', true)
            ->assertSet('errorMessage', 'Pakai QR Baru sudah tercatat hadir pukul 07:05');

        $this->assertSame(1, Attendance::where('graduation_ticket_id', $baru->id)->count());
        $this->assertSame(1, Attendance::where('graduation_ticket_id', $lama->id)->count());
    }

    public function test_kode_baru_dan_token_lama_untuk_konsumsi_satu_jatah(): void
    {
        $this->travelTo(today()->setTime(11, 50));
        $tiket = $this->buatTiket('2115221004', 'Wisudawan Empat');

        Livewire::actingAs($this->petugas)->test(Scanner::class)
            ->call('toggleScanMode', 'konsumsi')
            ->call('scanQRCode', $tiket->qr_kode)
            ->assertSet('status', 'success')
            ->call('doReset')
            ->call('scanQRCode', $tiket->qr_token_mahasiswa)
            ->assertSet('sudahTercatat', true)
            ->assertSet('errorMessage', 'Wisudawan Empat sudah mengambil konsumsi pukul 11:50.');

        $this->assertNotNull($tiket->refresh()->konsumsi_siang_at);
    }

    public function test_kode_tamu_baru_dan_lama_diterima_dan_tidak_berlaku_untuk_konsumsi(): void
    {
        $tamu = $this->buatTamu();
        $service = app(TamuUndanganService::class);

        $this->assertTrue($service->scan($tamu->qr_kode, $this->petugas)['success']);
        $this->assertSame(TamuUndanganService::ERROR_DUPLICATE, $service->scan($service->qrPayload($tamu))['reason']);

        Livewire::actingAs($this->petugas)->test(Scanner::class)
            ->call('toggleScanMode', 'konsumsi')
            ->call('scanQRCode', $tamu->qr_kode)
            ->assertSet('status', 'error')
            ->assertSet('errorMessage', TamuUndanganService::MESSAGES[TamuUndanganService::ERROR_NO_KONSUMSI]);
    }

    public function test_kode_tidak_dikenal_atau_salah_jenis_ditolak(): void
    {
        $tiket = $this->buatTiket('2115221005', 'Wisudawan Lima');
        $tamu = $this->buatTamu();
        $attendance = app(AttendanceService::class);
        $tamuService = app(TamuUndanganService::class);

        $this->assertFalse($attendance->recordAttendance('W-AAAAAAAAAAAAAAAA', $this->petugas)['success']);
        $this->assertNull($tamuService->scan('T-AAAAAAAAAAAAAAAA'));
        // Kode wisudawan bukan QR tamu, kode tamu tidak bisa dipakai absen wisudawan.
        $this->assertNull($tamuService->scan($tiket->qr_kode));
        $this->assertFalse($attendance->recordAttendance($tamu->qr_kode, $this->petugas)['success']);
        // Huruf kecil / spasi tidak dicocokkan longgar.
        $this->assertFalse($attendance->recordAttendance(strtolower($tiket->qr_kode), $this->petugas)['success']);
        $this->assertSame(0, Attendance::count());
    }

    public function test_undangan_menampilkan_qr_dari_kode_pendek(): void
    {
        $qr = app(QRCodeService::class);
        $tiket = $this->buatTiket('2115221006', 'Wisudawan Enam');
        $tamu = $this->buatTamu();

        $this->get(route('invitation.show', $tiket->magic_link_token))
            ->assertOk()
            ->assertSee($qr->generateQRCode($tiket->qr_kode), false);

        $this->get(route('tamu-invitation.show', $tamu->token))
            ->assertOk()
            ->assertSee($qr->generateQRCode($tamu->qr_kode), false);
    }

    public function test_tiket_tanpa_kode_tetap_menampilkan_qr_lama(): void
    {
        $tiket = $this->buatTiket('2115221007', 'Wisudawan Tujuh');
        GraduationTicket::whereKey($tiket->id)->update(['qr_kode' => null]);
        $tiket->refresh();

        $this->assertSame($tiket->qr_token_mahasiswa, $tiket->isiQr());
    }

    private function buatTiket(string $npm, string $nama): GraduationTicket
    {
        $mahasiswa = Mahasiswa::create([
            'npm' => $npm, 'nama' => $nama, 'program_studi' => 'Teknik Mesin', 'ipk' => 3.5,
            'password' => 'rahasia', 'graduation_event_id' => $this->acara->id,
        ]);

        return app(TicketService::class)->createTicket($mahasiswa, $this->acara)->refresh();
    }

    private function buatTamu(): TamuUndangan
    {
        return TamuUndangan::create([
            'graduation_event_id' => $this->acara->id, 'nama' => 'Dr. Rina Kartika, M.Si.',
            'jabatan' => 'Kepala Dinas', 'instansi' => 'Pemprov Jawa Barat',
            'kategori' => 'pejabat', 'kelas_kursi' => 'vvip',
        ])->refresh();
    }
}
