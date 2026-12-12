<?php

namespace Tests\Feature;

use App\Exports\LaporanAcaraExport;
use App\Models\Attendance;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use App\Models\TamuUndangan;
use App\Models\User;
use App\Services\LaporanAcaraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/**
 * Laporan per acara: wisudawan, tamu undangan, dan konsumsi dihitung dan ditampilkan bersama.
 */
class LaporanAcaraTest extends TestCase
{
    use RefreshDatabase;

    private GraduationEvent $event;
    private GraduationEvent $lain;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Laporan']);
        $this->event = $this->event('Wisuda XXIII Gelombang II', 'active');
        $this->lain = $this->event('Wisuda XXII Gelombang I', 'completed');

        // Manajemen: 2 wisudawan, 1 hadir (sudah ambil konsumsi pagi dan siang).
        $andi = $this->tiket($this->mahasiswa('1001', 'ANDI HADIR', 'Manajemen'), $this->event, [
            'konsumsi_pagi_at' => now()->setTime(7, 30), 'konsumsi_siang_at' => now()->setTime(12, 5),
        ]);
        $this->scan($andi, 'mahasiswa', now()->setTime(7, 15));
        $this->scan($andi, 'pendamping1', now()->setTime(7, 16));
        $this->tiket($this->mahasiswa('1002', 'BUDI BELUM', 'Manajemen'), $this->event);

        // Teknik Sipil: 1 hadir (baru konsumsi pagi), dan 1 wisudawan hasil sync yang belum punya tiket.
        $citra = $this->tiket($this->mahasiswa('2001', 'CITRA HADIR', 'Teknik Sipil'), $this->event, [
            'konsumsi_pagi_at' => now()->setTime(7, 40),
        ]);
        $this->scan($citra, 'mahasiswa', now()->setTime(7, 35));
        $this->mahasiswa('2002', 'DEDI TANPA TIKET', 'Teknik Sipil', $this->event->id);

        // Acara lain tidak boleh ikut terhitung.
        $this->scan($this->tiket($this->mahasiswa('9001', 'ZAKI ACARA LAIN', 'Akuntansi'), $this->lain), 'mahasiswa', now()->subYear());

        $this->tamu('Dr. Rina Kartika', 'pejabat', now()->setTime(8, 0));
        $this->tamu('Prof. Senat Satu', 'senat');
        $this->tamu('PT Mitra Jaya', 'mitra', now()->setTime(8, 10));
        $this->tamu('Ikatan Alumni', 'lainnya');
        TamuUndangan::create(['graduation_event_id' => $this->lain->id, 'nama' => 'Tamu Acara Lain', 'kategori' => 'mitra']);
    }

    public function test_ringkasan_menghitung_wisudawan_tamu_dan_konsumsi_per_acara(): void
    {
        $r = app(LaporanAcaraService::class)->ringkasan($this->event);

        $this->assertSame(['total' => 4, 'hadir' => 2, 'belum' => 2, 'persen' => 50.0], $r['wisudawan']);
        $this->assertSame(4, $r['tamu']['total']);
        $this->assertSame(2, $r['tamu']['hadir']);
        $this->assertSame(2, $r['tamu']['belum']);
        $this->assertSame(['pejabat', 'senat', 'mitra', 'lainnya'], array_keys($r['tamu']['per_kategori']));
        $this->assertSame(['label' => 'Senat', 'total' => 1, 'hadir' => 0], $r['tamu']['per_kategori']['senat']);
        $this->assertSame(['label' => 'Lainnya', 'total' => 1, 'hadir' => 0], $r['tamu']['per_kategori']['lainnya']);
        $this->assertSame(['total' => 4, 'pagi' => 2, 'siang' => 1, 'belum_pagi' => 2, 'belum_siang' => 3, 'ada_pagi' => true], $r['konsumsi']);
        $this->assertSame(1, $r['pendamping']);
        $this->assertSame(['total' => 0, 'hadir' => 0], $r['arsip']);

        $this->assertSame([
            ['program_studi' => 'Manajemen', 'jenjang' => 'S1', 'total' => 2, 'hadir' => 1, 'belum' => 1, 'persen' => 50.0],
            ['program_studi' => 'Teknik Sipil', 'jenjang' => 'S1', 'total' => 2, 'hadir' => 1, 'belum' => 1, 'persen' => 50.0],
        ], $r['prodi']->all());
    }

    public function test_tiket_arsip_tanpa_data_wisudawan_tetap_dihitung(): void
    {
        // Tiket lama yang data wisudawannya sudah dihapus (mahasiswa_id tidak lagi menunjuk siapa pun).
        \DB::statement('PRAGMA defer_foreign_keys = ON');
        $yatim = GraduationTicket::create([
            'mahasiswa_id' => 999999, 'graduation_event_id' => $this->lain->id,
            'magic_link_token' => 'token-yatim', 'qr_token_mahasiswa' => 'qr-yatim',
            'expires_at' => now()->addMonth(), 'konsumsi_pagi_at' => now(), 'archived_at' => now(),
        ]);
        $this->scan($yatim, 'mahasiswa', now()->subYear(), ['archived_at' => now()]);

        $r = app(LaporanAcaraService::class)->ringkasan($this->lain);

        $this->assertSame(['total' => 1, 'hadir' => 1], $r['arsip']);
        $this->assertSame(['total' => 2, 'hadir' => 2, 'belum' => 0, 'persen' => 100.0], $r['wisudawan']);
        $this->assertSame(1, $r['konsumsi']['pagi']);
        $this->assertCount(1, $r['prodi']);
    }

    public function test_halaman_laporan_menampilkan_ringkasan_dan_daftar_wisudawan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['graduation_event_id' => $this->event->id]))
            ->assertOk()
            ->assertSee('Laporan Acara')
            ->assertSee('Wisuda XXIII Gelombang II')
            ->assertSee('Kehadiran Wisudawan per Program Studi')
            ->assertSee('ANDI HADIR')
            ->assertSee('DEDI TANPA TIKET')
            ->assertDontSee('ZAKI ACARA LAIN')
            ->assertDontSee('Dr. Rina Kartika');
    }

    public function test_saringan_hadir_dan_belum_hadir_wisudawan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['graduation_event_id' => $this->event->id, 'status' => 'hadir']))
            ->assertOk()
            ->assertSee('ANDI HADIR')
            ->assertSee('CITRA HADIR')
            ->assertDontSee('BUDI BELUM')
            ->assertDontSee('DEDI TANPA TIKET');

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['graduation_event_id' => $this->event->id, 'status' => 'belum', 'prodi' => 'Teknik Sipil']))
            ->assertOk()
            ->assertSee('DEDI TANPA TIKET')
            ->assertDontSee('BUDI BELUM')
            ->assertDontSee('CITRA HADIR');
    }

    public function test_tab_tamu_menampilkan_tamu_acara_dengan_saringan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['graduation_event_id' => $this->event->id, 'tab' => 'tamu', 'status' => 'belum']))
            ->assertOk()
            ->assertSee('Prof. Senat Satu')
            ->assertDontSee('Dr. Rina Kartika')
            ->assertDontSee('Tamu Acara Lain')
            ->assertDontSee('ANDI HADIR');
    }

    public function test_export_excel_berisi_empat_lembar(): void
    {
        $export = new LaporanAcaraExport(app(LaporanAcaraService::class)->susun($this->event));
        $lembar = collect($export->sheets())->keyBy(fn ($sheet) => $sheet->title());

        $this->assertSame(['Rekap', 'Wisudawan', 'Tamu', 'Konsumsi'], $lembar->keys()->all());

        $wisudawan = $lembar['Wisudawan']->array();
        $this->assertCount(5, $wisudawan);
        $this->assertSame([1, '1001', 'ANDI HADIR', 'Manajemen', 'S1', null, 'Hadir'], array_slice($wisudawan[1], 0, 7));
        $this->assertSame('Belum hadir', $wisudawan[2][6]);

        $tamu = $lembar['Tamu']->array();
        $this->assertCount(5, $tamu);
        $this->assertSame('Dr. Rina Kartika', $tamu[1][1]);
        $this->assertSame('Hadir', $tamu[1][6]);

        $konsumsi = $lembar['Konsumsi']->array();
        $this->assertSame(['Sudah', 'Sudah'], [$konsumsi[1][4], $konsumsi[1][6]]);
        $this->assertSame(['Sudah', 'Belum'], [$konsumsi[3][4], $konsumsi[3][6]]);

        $rekap = collect($lembar['Rekap']->array());
        $this->assertContains(['Jumlah wisudawan', 4], $rekap->all());
        $this->assertContains(['Diundang', 4], $rekap->all());
        $this->assertContains(['Konsumsi pagi', 2, 2], $rekap->all());
        $this->assertContains(['Manajemen', 'S1', 2, 1, 1, 50.0], $rekap->all());
    }

    public function test_unduh_excel_lewat_halaman_admin(): void
    {
        Excel::fake();
        $this->freezeTime();

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.export', ['graduation_event_id' => $this->event->id]))
            ->assertOk();

        Excel::assertDownloaded(
            'Laporan-wisuda-xxiii-gelombang-ii-'.now()->format('Y-m-d-His').'.xlsx',
            fn (LaporanAcaraExport $export) => count($export->sheets()) === 4
        );
    }

    public function test_berkas_excel_benar_benar_bisa_dibuat(): void
    {
        $isi = Excel::raw(new LaporanAcaraExport(app(LaporanAcaraService::class)->susun($this->event)), \Maatwebsite\Excel\Excel::XLSX);
        $berkas = tempnam(sys_get_temp_dir(), 'laporan').'.xlsx';
        file_put_contents($berkas, $isi);

        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($berkas);
        unlink($berkas);

        $this->assertSame(['Rekap', 'Wisudawan', 'Tamu', 'Konsumsi'], $buku->getSheetNames());
        // NPM tetap teks, bukan angka.
        $this->assertSame('1001', $buku->getSheetByName('Wisudawan')->getCell('B2')->getValue());
        $this->assertSame('s', $buku->getSheetByName('Wisudawan')->getCell('B2')->getDataType());
        // Angka tetap angka, supaya bisa dijumlahkan di Excel.
        $this->assertSame('Jumlah wisudawan', $buku->getSheetByName('Rekap')->getCell('A8')->getValue());
        $this->assertEquals(4, $buku->getSheetByName('Rekap')->getCell('B8')->getValue());
        $this->assertSame('n', $buku->getSheetByName('Rekap')->getCell('B8')->getDataType());
        $this->assertTrue($buku->getSheetByName('Rekap')->getStyle('A7')->getFont()->getBold());
        $this->assertFalse($buku->getSheetByName('Rekap')->getStyle('A8')->getFont()->getBold());
    }

    public function test_tampilan_pdf_memuat_ringkasan_dan_daftar_tamu(): void
    {
        $data = app(LaporanAcaraService::class)->susun($this->event);

        $ringkas = view('pdf.laporan-acara', $data + ['denganDaftarWisudawan' => false, 'dicetakOleh' => 'Admin Laporan'])->render();
        $this->assertStringContainsString('Laporan Kehadiran', $ringkas);
        $this->assertStringContainsString('Kehadiran Wisudawan per Program Studi', $ringkas);
        $this->assertStringContainsString('Dr. Rina Kartika', $ringkas);
        $this->assertStringContainsString('oleh Admin Laporan', $ringkas);
        $this->assertStringNotContainsString('ANDI HADIR', $ringkas);

        $lengkap = view('pdf.laporan-acara', $data + ['denganDaftarWisudawan' => true, 'dicetakOleh' => null])->render();
        $this->assertStringContainsString('Daftar Wisudawan', $lengkap);
        $this->assertStringContainsString('ANDI HADIR', $lengkap);
    }

    public function test_laporan_hanya_untuk_admin(): void
    {
        $scanner = User::factory()->create(['role' => 'scanner']);

        foreach (['admin.laporan.index', 'admin.laporan.export', 'admin.laporan.pdf'] as $rute) {
            $this->get(route($rute, ['graduation_event_id' => $this->event->id]))->assertRedirect();
            $this->actingAs($scanner)->get(route($rute, ['graduation_event_id' => $this->event->id]))->assertStatus(403);
            auth()->logout();
        }
    }

    public function test_dashboard_menampilkan_angka_tamu_per_acara(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Tamu undangan:', '2', 'hadir dari', '4', 'diundang'])
            ->assertSee(route('admin.laporan.index', ['graduation_event_id' => $this->event->id]));
    }

    public function test_log_kehadiran_memuat_tamu_berlabel_tamu(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertSee('ANDI HADIR')
            ->assertSee('Dr. Rina Kartika')
            ->assertSee('PT Mitra Jaya')
            ->assertDontSee('Prof. Senat Satu')
            // Terbaru di atas: tamu 08.10, tamu 08.00, lalu scan wisudawan 07.35 dan 07.15.
            ->assertSeeInOrder(['PT Mitra Jaya', 'Dr. Rina Kartika', 'CITRA HADIR', 'ANDI HADIR']);
    }

    public function test_log_kehadiran_bisa_disaring_per_role_dan_nama(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.attendance.index', ['role' => 'tamu']))
            ->assertOk()
            ->assertSee('Dr. Rina Kartika')
            ->assertDontSee('ANDI HADIR');

        $this->actingAs($this->admin)
            ->get(route('admin.attendance.index', ['role' => 'mahasiswa']))
            ->assertOk()
            ->assertSee('ANDI HADIR')
            ->assertDontSee('Dr. Rina Kartika');

        $this->actingAs($this->admin)
            ->get(route('admin.attendance.index', ['search' => 'Mitra', 'graduation_event_id' => $this->event->id]))
            ->assertOk()
            ->assertSee('PT Mitra Jaya')
            ->assertDontSee('ANDI HADIR')
            ->assertDontSee('Dr. Rina Kartika');
    }

    public function test_kehadiran_tamu_bisa_dibatalkan_dari_log(): void
    {
        $tamu = TamuUndangan::where('nama', 'Dr. Rina Kartika')->first();

        $this->actingAs($this->admin)
            ->from(route('admin.attendance.index'))
            ->post(route('admin.tamu-undangan.hadir', $tamu), ['batal' => 1])
            ->assertRedirect(route('admin.attendance.index'));

        $this->assertNull($tamu->fresh()->hadir_at);
    }

    private function event(string $name, string $status): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $name, 'date' => now()->toDateString(), 'time' => '08:00:00', 'location_name' => 'Harris Hotel',
            'location_address' => 'Bandung', 'is_active' => $status === 'active', 'status' => $status,
        ]);
    }

    private function mahasiswa(string $npm, string $nama, string $prodi, ?int $eventId = null): Mahasiswa
    {
        return Mahasiswa::create([
            'npm' => $npm, 'nama' => $nama, 'program_studi' => $prodi, 'jenjang' => 'S1', 'ipk' => 3.5,
            'password' => 'rahasia', 'graduation_event_id' => $eventId,
        ]);
    }

    private function tiket(Mahasiswa $mahasiswa, GraduationEvent $event, array $extra = []): GraduationTicket
    {
        return GraduationTicket::create($extra + [
            'mahasiswa_id' => $mahasiswa->id,
            'graduation_event_id' => $event->id,
            'magic_link_token' => 'token-'.$mahasiswa->npm,
            'qr_token_mahasiswa' => 'qr-'.$mahasiswa->npm,
            'expires_at' => now()->addMonth(),
        ]);
    }

    private function scan(GraduationTicket $tiket, string $role, $waktu, array $extra = []): Attendance
    {
        return Attendance::create($extra + [
            'graduation_ticket_id' => $tiket->id, 'role' => $role, 'scanned_by' => $this->admin->id, 'scanned_at' => $waktu,
        ]);
    }

    private function tamu(string $nama, string $kategori, $hadir = null): TamuUndangan
    {
        $tamu = TamuUndangan::create(['graduation_event_id' => $this->event->id, 'nama' => $nama, 'kategori' => $kategori]);

        if ($hadir) {
            $tamu->forceFill(['hadir_at' => $hadir, 'scanned_by' => $this->admin->id])->save();
        }

        return $tamu;
    }
}
