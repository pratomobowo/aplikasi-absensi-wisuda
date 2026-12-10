<?php

namespace Tests\Feature;

use App\Exports\TamuUndanganExport;
use App\Exports\TamuUndanganTemplateExport;
use App\Livewire\Scanner;
use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use App\Models\TamuUndangan;
use App\Models\User;
use App\Services\QRCodeService;
use App\Services\TamuUndanganService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/**
 * Tamu undangan resmi: data, undangan, dan QR terpisah dari wisudawan;
 * QR hanya untuk kehadiran dan berlaku satu kali.
 */
class TamuUndanganTest extends TestCase
{
    use RefreshDatabase;

    private GraduationEvent $event;
    private TamuUndangan $tamu;
    private TamuUndanganService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->event = $this->event('Wisuda ke-23', true);
        $this->tamu = TamuUndangan::create([
            'graduation_event_id' => $this->event->id,
            'nama' => 'Dr. Rina Kartika, M.Si.',
            'jabatan' => 'Kepala Dinas Pendidikan',
            'instansi' => 'Pemprov Jawa Barat',
            'kategori' => 'pejabat',
            'kelas_kursi' => 'vvip',
        ]);
        $this->service = app(TamuUndanganService::class);
    }

    // ------------------------------------------------------------------
    // Scan kehadiran
    // ------------------------------------------------------------------

    public function test_guest_qr_records_attendance_once(): void
    {
        $scanner = User::factory()->create(['role' => 'scanner']);
        $qr = $this->service->qrPayload($this->tamu);

        $this->assertLessThanOrEqual(1000, strlen($qr)); // batas panjang QR di scanner

        $hasil = $this->service->scan($qr, $scanner);

        $this->assertTrue($hasil['success']);
        $this->assertSame('Dr. Rina Kartika, M.Si.', $hasil['data']['mahasiswa_name']);
        $this->assertSame('tamu', $hasil['data']['role']);
        $this->assertNotNull($this->tamu->fresh()->hadir_at);
        $this->assertSame($scanner->id, $this->tamu->fresh()->scanned_by);

        $kedua = $this->service->scan($qr, $scanner);

        $this->assertFalse($kedua['success']);
        $this->assertSame(TamuUndanganService::ERROR_DUPLICATE, $kedua['reason']);
        $this->assertStringContainsString('sudah tercatat hadir', $kedua['message']);
    }

    public function test_guest_qr_is_rejected_when_event_is_not_active_or_guest_is_gone(): void
    {
        $this->event->update(['is_active' => false]);
        $qr = $this->service->qrPayload($this->tamu);

        $this->assertSame(TamuUndanganService::ERROR_EVENT_NOT_ACTIVE, $this->service->scan($qr)['reason']);
        $this->assertNull($this->tamu->fresh()->hadir_at);

        $this->tamu->delete();
        $this->assertSame(TamuUndanganService::ERROR_NOT_FOUND, $this->service->scan($qr)['reason']);
    }

    public function test_tampered_event_and_non_guest_codes_are_not_accepted(): void
    {
        $qrCode = app(QRCodeService::class);

        $palsu = $qrCode->encryptQRData(['type' => 'tamu', 'tamu_id' => $this->tamu->id, 'event_id' => 9999]);
        $this->assertSame(TamuUndanganService::ERROR_INVALID_EVENT, $this->service->scan($palsu)['reason']);

        // QR wisudawan dan teks sembarang bukan urusan service tamu.
        $this->assertNull($this->service->scan($qrCode->encryptQRData(['ticket_id' => 1, 'role' => 'mahasiswa', 'event_id' => 1])));
        $this->assertNull($this->service->scan('bukan-qr'));
        $this->assertNull($this->service->scan(base64_encode(json_encode(['type' => 'tamu', 'tamu_id' => $this->tamu->id, 'event_id' => $this->event->id]))));
        $this->assertNull($this->tamu->fresh()->hadir_at);
    }

    public function test_scanner_accepts_guest_qr_for_attendance_but_not_for_konsumsi(): void
    {
        $scanner = User::factory()->create(['role' => 'scanner']);
        $qr = $this->service->qrPayload($this->tamu);

        Livewire::actingAs($scanner)->test(Scanner::class)
            ->set('scanMode', 'konsumsi')
            ->call('scanQRCode', $qr)
            ->assertSet('status', 'error')
            ->assertSet('errorMessage', TamuUndanganService::MESSAGES[TamuUndanganService::ERROR_NO_KONSUMSI]);

        $this->assertNull($this->tamu->fresh()->hadir_at);

        Livewire::actingAs($scanner)->test(Scanner::class)
            ->call('scanQRCode', $qr)
            ->assertSet('status', 'success')
            ->assertSet('scanResult.role', 'tamu')
            ->assertSet('scanResult.mahasiswa_name', 'Dr. Rina Kartika, M.Si.')
            ->assertSee('Tamu Undangan')
            ->call('doReset')
            ->call('scanQRCode', $qr)
            ->assertSet('status', 'error');

        $this->assertNotNull($this->tamu->fresh()->hadir_at);
    }

    // ------------------------------------------------------------------
    // Halaman undangan tamu
    // ------------------------------------------------------------------

    public function test_guest_invitation_page_has_no_student_fields(): void
    {
        $this->get(route('tamu-invitation.show', ['token' => $this->tamu->token]))
            ->assertOk()
            ->assertSee('Kepada Yth.')
            ->assertSee('Dr. Rina Kartika, M.Si.')
            ->assertSee('Kepala Dinas Pendidikan')
            ->assertSee('Pemprov Jawa Barat')
            ->assertSee('Area VVIP')
            ->assertSee('QR Code Kehadiran')
            ->assertSee('class="kehadiran dua-sisi"', false)
            ->assertSee('Unduh undangan')
            ->assertDontSee('Unduh undangan (PDF)')
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertDontSee('NPM')
            ->assertDontSee('Program Studi')
            ->assertDontSee('Konsumsi');
    }

    public function test_invalid_guest_links_are_rejected(): void
    {
        $this->get('/undangan-tamu/' . str_repeat('x', 64))->assertNotFound();
        $this->get('/undangan-tamu/pendek')->assertNotFound();

        // Token undangan wisudawan dan tamu tidak saling berlaku.
        $this->get('/invitation/' . $this->tamu->token)->assertSee('tidak valid');
    }

    // ------------------------------------------------------------------
    // Admin
    // ------------------------------------------------------------------

    public function test_admin_can_manage_guests_per_event(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $lain = $this->event('Wisuda lama', false, 'completed');
        TamuUndangan::create(['graduation_event_id' => $lain->id, 'nama' => 'Tamu Acara Lama', 'kategori' => 'mitra']);

        $this->actingAs($admin)->get(route('admin.tamu-undangan.index', ['graduation_event_id' => $this->event->id]))
            ->assertOk()
            ->assertSee('Dr. Rina Kartika, M.Si.')
            ->assertDontSee('Tamu Acara Lama');

        $this->actingAs($admin)->get(route('admin.tamu-undangan.create'))->assertOk();

        $this->actingAs($admin)->post(route('admin.tamu-undangan.store'), [
            'graduation_event_id' => $this->event->id, 'nama' => 'Prof. Senat Baru', 'kategori' => 'senat',
        ])->assertRedirect();

        $baru = TamuUndangan::where('nama', 'Prof. Senat Baru')->sole();
        $this->assertSame(64, strlen($baru->token));
        $this->assertNotSame($this->tamu->token, $baru->token);

        $this->actingAs($admin)->get(route('admin.tamu-undangan.edit', $baru))->assertOk()->assertSee('Prof. Senat Baru');

        $this->actingAs($admin)->put(route('admin.tamu-undangan.update', $baru), [
            'graduation_event_id' => $this->event->id, 'nama' => 'Prof. Senat Baru', 'kategori' => 'senat', 'kelas_kursi' => 'vip',
        ])->assertRedirect();
        $this->assertSame('vip', $baru->fresh()->kelas_kursi);

        // Kelas kursi hanya VVIP atau VIP; tamu tidak diberi nomor kursi.
        $this->actingAs($admin)->put(route('admin.tamu-undangan.update', $baru), [
            'graduation_event_id' => $this->event->id, 'nama' => 'Prof. Senat Baru', 'kategori' => 'senat', 'kelas_kursi' => 'A-12',
        ])->assertSessionHasErrors('kelas_kursi');
        $this->assertSame('vip', $baru->fresh()->kelas_kursi);

        // Kehadiran manual lalu dibatalkan.
        $this->actingAs($admin)->post(route('admin.tamu-undangan.hadir', $baru))->assertRedirect();
        $this->assertNotNull($baru->fresh()->hadir_at);
        $this->actingAs($admin)->post(route('admin.tamu-undangan.hadir', $baru), ['batal' => 1])->assertRedirect();
        $this->assertNull($baru->fresh()->hadir_at);

        $this->actingAs($admin)->delete(route('admin.tamu-undangan.destroy', $baru))->assertRedirect();
        $this->assertNull(TamuUndangan::find($baru->id));
        $this->get('/undangan-tamu/' . $baru->token)->assertNotFound();

        // Kategori di luar daftar dan token dari input ditolak/diabaikan.
        $this->actingAs($admin)->post(route('admin.tamu-undangan.store'), [
            'graduation_event_id' => $this->event->id, 'nama' => 'X', 'kategori' => 'mahasiswa',
        ])->assertSessionHasErrors('kategori');
    }

    public function test_guest_pages_require_admin(): void
    {
        $this->get(route('admin.tamu-undangan.index'))->assertRedirect();

        $scanner = User::factory()->create(['role' => 'scanner']);
        $status = $this->actingAs($scanner)->get(route('admin.tamu-undangan.index'))->status();
        $this->assertContains($status, [302, 403]);
    }

    public function test_excel_import_creates_then_updates_without_duplicating(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $file = fn () => UploadedFile::fake()->createWithContent(
            'tamu.xlsx',
            Excel::raw(new TamuUndanganTemplateExport, \Maatwebsite\Excel\Excel::XLSX)
        );

        $this->actingAs($admin)->post(route('admin.tamu-undangan.import'), [
            'file' => $file(), 'graduation_event_id' => $this->event->id,
        ])->assertRedirect()->assertSessionHas('success', 'Import selesai: 3 tamu baru, 0 diperbarui.');

        $this->assertSame(4, TamuUndangan::where('graduation_event_id', $this->event->id)->count());

        $pejabat = TamuUndangan::where('nama', 'Dr. H. Contoh Nama, M.Si.')->sole();
        $this->assertSame('pejabat', $pejabat->kategori);
        $this->assertSame('vvip', $pejabat->kelas_kursi);
        $this->assertSame('081234567890', $pejabat->phone);
        $token = $pejabat->token;

        // Import ulang file yang sama: tidak ada data ganda, tautan lama tetap berlaku.
        $this->actingAs($admin)->post(route('admin.tamu-undangan.import'), [
            'file' => $file(), 'graduation_event_id' => $this->event->id,
        ])->assertSessionHas('success', 'Import selesai: 0 tamu baru, 3 diperbarui.');

        $this->assertSame(4, TamuUndangan::count());
        $this->assertSame($token, $pejabat->fresh()->token);
    }

    public function test_export_contains_invitation_links_and_attendance(): void
    {
        $this->service->tandaiHadir($this->tamu);

        $rows = (new TamuUndanganExport(TamuUndangan::where('graduation_event_id', $this->event->id)))->collection();

        $this->assertCount(1, $rows);
        $this->assertSame($this->tamu->link, $rows[0][8]);
        $this->assertSame('Hadir', $rows[0][9]);
    }

    public function test_guests_stay_out_of_student_data(): void
    {
        $this->assertSame(0, Mahasiswa::count());
        $this->assertSame(['total' => 1, 'hadir' => 0, 'belum' => 1, 'per_kategori' => ['pejabat' => ['total' => 1, 'hadir' => 0]]], $this->service->statistik($this->event));
        $this->assertSame('lainnya', TamuUndangan::normalisasiKategori('VIP'));
        $this->assertSame('senat', TamuUndangan::normalisasiKategori(' Senat '));
    }

    private function event(string $name, bool $active, string $status = 'active'): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $name, 'date' => now()->addDays(11)->toDateString(), 'time' => '08:00:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung', 'is_active' => $active, 'status' => $status,
        ]);
    }

    public function test_seat_class_is_shown_on_invitation_and_normalized_on_import(): void
    {
        $this->get('/undangan-tamu/' . $this->tamu->token)->assertOk()->assertSee('Area VVIP')->assertDontSee('Nomor kursi');

        $this->tamu->update(['kelas_kursi' => null]);
        $this->get('/undangan-tamu/' . $this->tamu->token)->assertOk()->assertSee('Diarahkan panitia');

        $this->assertSame('vip', TamuUndangan::normalisasiKelasKursi(' Vip '));
        $this->assertSame('vvip', TamuUndangan::normalisasiKelasKursi('VVIP'));
        $this->assertNull(TamuUndangan::normalisasiKelasKursi(''));
        $this->assertFalse(TamuUndangan::normalisasiKelasKursi('A-12'));

        $import = new \App\Imports\TamuUndanganImport($this->event->id);
        $import->collection(collect([
            collect(['nama' => 'Tamu Satu', 'kategori' => 'mitra', 'kelas_kursi' => 'vip']),
            collect(['nama' => 'Tamu Dua', 'kategori' => 'mitra', 'kelas_kursi' => 'Baris 3']),
        ]));

        $this->assertSame('vip', TamuUndangan::where('nama', 'Tamu Satu')->value('kelas_kursi'));
        $this->assertNull(TamuUndangan::where('nama', 'Tamu Dua')->value('kelas_kursi'));
        $this->assertCount(1, $import->gagal);
        $this->assertStringContainsString('kelas kursi "Baris 3" tidak dikenal', $import->gagal[0]);
    }

    public function test_guest_arrival_time_can_differ_from_event_time(): void
    {
        $url = '/undangan-tamu/' . $this->tamu->token;

        // Belum diatur: tamu mengikuti jam acara.
        $this->get($url)->assertOk()->assertSee('Waktu hadir')->assertSee('08.00 WIB');

        $admin = User::factory()->create(['role' => 'admin']);
        $data = [
            'name' => $this->event->name, 'date' => $this->event->date->toDateString(), 'time' => '08:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung', 'status' => 'active',
        ];

        $this->actingAs($admin)->put(route('admin.graduation-events.update', $this->event), $data + ['waktu_tamu' => '25:00'])
            ->assertSessionHasErrors('waktu_tamu');

        $this->actingAs($admin)->put(route('admin.graduation-events.update', $this->event), $data + ['waktu_tamu' => '09:30'])
            ->assertSessionHasNoErrors();
        $this->assertSame('09:30', $this->event->fresh()->waktu_tamu->format('H:i'));
        $this->assertSame('08:00', $this->event->fresh()->time->format('H:i'));

        $this->get($url)->assertOk()->assertSee('09.30 WIB')->assertDontSee('08.00 WIB');
        $this->actingAs($admin)->get(route('admin.graduation-events.edit', $this->event))->assertOk()->assertSee('value="09:30"', false);

        // Dikosongkan lagi: kembali ke jam acara.
        $this->actingAs($admin)->put(route('admin.graduation-events.update', $this->event), $data + ['waktu_tamu' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($this->event->fresh()->waktu_tamu);
        $this->get($url)->assertSee('08.00 WIB');
    }

    public function test_end_times_for_students_and_guests(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $data = [
            'name' => $this->event->name, 'date' => $this->event->date->toDateString(), 'time' => '06:30',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung', 'status' => 'active',
        ];
        // Form selalu mengirim ketiga isian jam; yang dikosongkan terkirim sebagai string kosong.
        $kosong = ['waktu_selesai' => '', 'waktu_tamu' => '', 'waktu_tamu_selesai' => ''];
        $simpan = fn (array $tambahan) => $this->actingAs($admin)->put(route('admin.graduation-events.update', $this->event), $tambahan + $kosong + $data);

        // Jam selesai harus setelah jam mulai masing-masing.
        $simpan(['waktu_selesai' => '06:00'])->assertSessionHasErrors('waktu_selesai');
        $simpan(['waktu_tamu' => '08:00', 'waktu_tamu_selesai' => '07:30'])->assertSessionHasErrors('waktu_tamu_selesai');

        $simpan(['waktu_selesai' => '12:00', 'waktu_tamu' => '08:00', 'waktu_tamu_selesai' => '11:30'])->assertSessionHasNoErrors();
        $acara = $this->event->fresh();
        $this->assertSame("06.30\u{2013}12.00", $acara->jamAcara());
        $this->assertSame("08.00\u{2013}11.30", $acara->jamHadirTamu());
        $this->get('/undangan-tamu/' . $this->tamu->token)->assertSee("08.00\u{2013}11.30 WIB");
        $this->actingAs($admin)->get(route('admin.graduation-events.edit', $this->event))
            ->assertSee('value="12:00"', false)->assertSee('value="11:30"', false);

        // Jam tamu kosong: ikut jam acara, termasuk jam selesainya.
        $simpan(['waktu_selesai' => '12:00'])->assertSessionHasNoErrors();
        $this->assertSame("06.30\u{2013}12.00", $this->event->fresh()->jamHadirTamu());

        // Tanpa jam selesai: hanya jam mulai.
        $simpan([])->assertSessionHasNoErrors();
        $this->assertSame('06.30', $this->event->fresh()->jamAcara());
    }
}
