<?php

namespace Tests\Feature;

use App\Exceptions\SiakadException;
use App\Jobs\PreviewSiakadJob;
use App\Jobs\SyncSiakadJob;
use App\Models\Fakultas;
use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\User;
use App\Services\SiakadService;
use App\Services\SiakadSyncService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SiakadSyncTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://siakad.test/v1';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.siakad.url' => self::BASE,
            'services.siakad.app_key' => 'app',
            'services.siakad.secret_key' => 'secret',
            'services.siakad.page_delay_ms' => 0,
            'services.siakad.retry_delay_ms' => 0,
            'services.siakad.max_attempts' => 2,
            'services.siakad.job_max_attempts' => 2,
            'services.siakad.job_retry_delay_ms' => 0,
        ]);

        Http::preventStrayRequests();
    }

    // ------------------------------------------------------------------
    // Pengambilan data
    // ------------------------------------------------------------------

    public function test_fetch_wisudawan_paginates_and_merges_all_sources(): void
    {
        $this->fakeSiakad();

        $rows = app(SiakadService::class)->fetchWisudawan('20252');

        // 3 lulusan: satu record terhapus dan satu NIM ganda tidak ikut dihitung.
        $this->assertSame(['1001', '1002', '1003'], array_column($rows, 'nim'));

        $pertama = $rows[0];
        $this->assertSame('Manajemen', $pertama['program_studi']);
        $this->assertSame('S2', $pertama['jenjang']);
        $this->assertSame('Sekolah Pascasarjana', $pertama['fakultas']);
        $this->assertSame('Judul terbaru 1001', $pertama['judul_skripsi']);
        $this->assertSame('Dr. A', $pertama['pembimbing_1']);
        $this->assertSame('satu@example.com', $pertama['email']);
        $this->assertSame('2026-12-13', $pertama['wisuda']['tanggal']);

        // Lulusan di halaman kedua tetap terambil, tanpa tugas akhir dan biodata.
        $this->assertNull($rows[2]['judul_skripsi']);
        $this->assertNull($rows[2]['email']);
        $this->assertSame([], app(SiakadService::class)->warnings());

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/kelulusan')
            && $request['f-id_periode_akademik'] === '20252'
            && (int) $request['page'] === 2
            && $request->hasHeader('X-App-Key', 'app'));
    }

    public function test_failed_graduation_page_aborts_instead_of_returning_partial_data(): void
    {
        Http::fake([
            self::BASE . '/kelulusan*' => Http::sequence()
                ->push($this->page([$this->kelulusan('1001')], lastPage: 2))
                ->push('error', 500)
                ->push('error', 500),
            // Sumber pelengkap diminta bersamaan dengan halaman kelulusan berikutnya.
            self::BASE . '/*' => Http::response($this->page([])),
        ]);

        $this->expectException(SiakadException::class);

        app(SiakadService::class)->fetchWisudawan('20252');
    }

    public function test_failed_optional_sources_become_warnings(): void
    {
        Http::fake([
            self::BASE . '/kelulusan*' => Http::response($this->page([$this->kelulusan('1001')])),
            self::BASE . '/tugas-akhir*' => Http::response('down', 500),
            self::BASE . '/mahasiswa*' => Http::response('down', 500),
            self::BASE . '/program-studi*' => Http::response($this->page([$this->prodi()])),
        ]);

        $siakad = app(SiakadService::class);
        $rows = $siakad->fetchWisudawan('20252');

        $this->assertCount(1, $rows);
        $this->assertNull($rows[0]['judul_skripsi']);
        $this->assertSame('Sekolah Pascasarjana', $rows[0]['fakultas']);
        $this->assertCount(2, $siakad->warnings());
        $this->assertSame([SiakadService::SUMBER_TUGAS_AKHIR, SiakadService::SUMBER_BIODATA], $siakad->sumberGagal());
    }

    public function test_rate_limited_request_reports_a_clear_message(): void
    {
        Http::fake([self::BASE . '/kelulusan*' => Http::response('Too Many Requests', 429)]);

        try {
            app(SiakadService::class)->fetchWisudawan('20252');
            $this->fail('Seharusnya melempar SiakadException');
        } catch (SiakadException $e) {
            $this->assertStringContainsString('membatasi jumlah request', $e->getMessage());
        }

        Http::assertSentCount(2); // dicoba ulang sesuai max_attempts
    }

    public function test_time_budget_stops_retrying_instead_of_hanging_the_web_request(): void
    {
        config(['services.siakad.max_attempts' => 5, 'services.siakad.retry_delay_ms' => 60000]);
        Http::fake([self::BASE . '/fakultas*' => Http::response('Too Many Requests', 429)]);

        $mulai = microtime(true);

        try {
            app(SiakadService::class)->within(10)->fetchFakultas();
            $this->fail('Seharusnya melempar SiakadException');
        } catch (SiakadException) {
            // Jeda 60 detik tidak muat dalam batas 10 detik: langsung menyerah tanpa tidur.
            $this->assertLessThan(3, microtime(true) - $mulai);
        }

        Http::assertSentCount(1);
    }

    public function test_retry_after_header_is_honoured(): void
    {
        Http::fake([
            self::BASE . '/fakultas*' => Http::sequence()
                ->push('Too Many Requests', 429, ['Retry-After' => '1'])
                ->push($this->page([$this->fakultas()])),
        ]);

        $mulai = microtime(true);

        $this->assertCount(1, app(SiakadService::class)->fetchFakultas());
        $this->assertGreaterThanOrEqual(0.9, microtime(true) - $mulai);
    }

    public function test_missing_sources_can_be_filled_in_later(): void
    {
        Http::fake([
            self::BASE . '/kelulusan*' => Http::response($this->page([$this->kelulusan('1001'), $this->kelulusan('1002')])),
            self::BASE . '/program-studi*' => Http::response($this->page([$this->prodi()])),
            self::BASE . '/tugas-akhir*' => Http::sequence()
                ->push('limit', 429)->push('limit', 429)
                ->push($this->page([['id' => 7, 'attributes' => ['id_tugas_akhir' => 7, 'nim' => '1001', 'judul' => 'Judul susulan', 'dosen_pembimbing' => '1. 111 - Dr. A']]])),
            self::BASE . '/mahasiswa*' => Http::sequence()
                ->push('limit', 429)->push('limit', 429)
                ->push($this->page([['id' => '1002', 'attributes' => ['nim' => '1002', 'email' => 'dua@example.com', 'hp' => '0813', 'tanggal_lahir' => '1999-03-04']]])),
        ]);

        $siakad = app(SiakadService::class);
        $rows = $siakad->fetchWisudawan('20252');
        $gagal = $siakad->sumberGagal();

        $this->assertNull($rows[0]['judul_skripsi']);
        $this->assertNull($rows[1]['email']);
        $this->assertCount(2, $gagal);

        $rows = $siakad->lengkapi($rows, '20252', $gagal);

        $this->assertSame([], $siakad->sumberGagal());
        $this->assertSame('Judul susulan', $rows[0]['judul_skripsi']);
        $this->assertSame('Dr. A', $rows[0]['pembimbing_1']);
        $this->assertSame('dua@example.com', $rows[1]['email']);
        $this->assertSame('1999-03-04', $rows[1]['tanggal_lahir']);
        $this->assertSame('Sekolah Pascasarjana', $rows[1]['fakultas']); // yang sudah ada tidak hilang
        $this->assertNull($rows[1]['judul_skripsi']);
    }

    public function test_transient_403_is_retried(): void
    {
        Http::fake([
            self::BASE . '/fakultas*' => Http::sequence()
                ->push('rate limited', 403)
                ->push($this->page([$this->fakultas()])),
        ]);

        $this->assertCount(1, app(SiakadService::class)->fetchFakultas());
    }

    public function test_periode_list_is_sorted_newest_first_and_cached(): void
    {
        Http::fake([
            self::BASE . '/periode*' => Http::response($this->page([
                ['id' => '20251', 'attributes' => ['nama_periode' => '2025 Ganjil']],
                ['id' => '20252', 'attributes' => ['nama_periode' => '2025 Genap']],
                ['id' => 'abc', 'attributes' => ['nama_periode' => 'rusak']],
            ])),
        ]);

        $siakad = app(SiakadService::class);

        $this->assertSame(
            [['id' => '20252', 'nama' => '2025 Genap'], ['id' => '20251', 'nama' => '2025 Ganjil']],
            $siakad->fetchPeriode()
        );

        $siakad->fetchPeriode();
        Http::assertSentCount(1);
    }

    // ------------------------------------------------------------------
    // Penyimpanan
    // ------------------------------------------------------------------

    public function test_upsert_creates_student_with_event_link_and_default_password(): void
    {
        $mahasiswa = app(SiakadSyncService::class)->upsertMahasiswa($this->row());

        $this->assertTrue($mahasiswa->wasRecentlyCreated);
        $this->assertSame('1001', $mahasiswa->npm);
        $this->assertSame('1001', $mahasiswa->nim);
        $this->assertSame('Pujian', $mahasiswa->yudisium);
        $this->assertSame('Sekolah Pascasarjana', $mahasiswa->fakultas);
        $this->assertSame('2026-10-01', $mahasiswa->tanggal_kelulusan->toDateString());
        $this->assertTrue(Hash::check('1001', $mahasiswa->password));

        $event = GraduationEvent::sole();
        $this->assertSame($event->id, $mahasiswa->graduation_event_id);
        $this->assertSame('Wisuda ke-23 Gelombang 2', $event->name);
        $this->assertSame('2026-12-13', $event->date->toDateString());
        $this->assertSame('upcoming', $event->status);
        $this->assertFalse($event->is_active);
    }

    public function test_upsert_never_overwrites_password_contacts_or_filled_values_with_blanks(): void
    {
        $lama = Mahasiswa::create([
            'npm' => '1001', 'nama' => 'Nama Lama', 'program_studi' => 'Manajemen', 'ipk' => 3.0,
            'password' => Hash::make('rahasia-baru'), 'email' => 'pribadi@example.com',
            'judul_skripsi' => 'Judul yang diisi manual', 'pembimbing_1' => 'Dr. Lama',
        ]);

        $row = $this->row(['judul_skripsi' => null, 'pembimbing_1' => null, 'email' => 'siakad@example.com', 'phone' => '0811']);
        $mahasiswa = app(SiakadSyncService::class)->upsertMahasiswa($row);

        $this->assertFalse($mahasiswa->wasRecentlyCreated);
        $this->assertSame($lama->id, $mahasiswa->id);
        $this->assertSame('BUDI SANTOSO', $mahasiswa->nama);              // akademik: SIAKAD menang
        $this->assertSame('3.76', number_format($mahasiswa->ipk, 2));
        $this->assertSame('Judul yang diisi manual', $mahasiswa->judul_skripsi); // kosong tidak menimpa
        $this->assertSame('Dr. Lama', $mahasiswa->pembimbing_1);
        $this->assertSame('pribadi@example.com', $mahasiswa->email);      // kontak terisi dihormati
        $this->assertSame('0811', $mahasiswa->phone);                     // kontak kosong diisi
        $this->assertTrue(Hash::check('rahasia-baru', $mahasiswa->fresh()->password));
    }

    public function test_existing_event_on_the_same_date_is_reused_untouched(): void
    {
        $event = GraduationEvent::create([
            'name' => 'Wisuda buatan admin', 'date' => '2026-12-13', 'time' => '09:00:00',
            'location_name' => 'Aula', 'location_address' => 'Jl. Kampus', 'is_active' => true, 'status' => 'active',
        ]);

        $sync = app(SiakadSyncService::class);
        $a = $sync->upsertMahasiswa($this->row());
        $b = $sync->upsertMahasiswa($this->row(['nim' => '1002']));

        $this->assertSame(1, GraduationEvent::count());
        $this->assertSame($event->id, $a->graduation_event_id);
        $this->assertSame($event->id, $b->graduation_event_id);
        $this->assertSame('Wisuda buatan admin', $event->fresh()->name);
        $this->assertSame('active', $event->fresh()->status);
    }

    public function test_event_is_not_created_when_disabled_or_when_siakad_has_no_schedule(): void
    {
        $sync = app(SiakadSyncService::class);

        $a = $sync->upsertMahasiswa($this->row(), createEvent: false);
        $tanpaJadwal = $this->row(['nim' => '1002']);
        $tanpaJadwal['wisuda']['tanggal'] = null;
        $b = $sync->upsertMahasiswa($tanpaJadwal);

        $this->assertSame(0, GraduationEvent::count());
        $this->assertNull($a->graduation_event_id);
        $this->assertNull($b->graduation_event_id);
    }

    public function test_referensi_sync_updates_renamed_faculty_instead_of_duplicating(): void
    {
        // Keadaan produksi: fakultas tanpa kode, prodi mencatat nama fakultas lama.
        $lama = Fakultas::create(['nama' => 'Direktorat Pasca Sarjana']);
        ProgramStudi::create(['kode' => '61101', 'nama' => 'Manajemen', 'id_fakultas' => 50, 'nama_fakultas' => 'Direktorat Pasca Sarjana']);

        Http::fake([
            self::BASE . '/fakultas*' => Http::response($this->page([$this->fakultas()])),
            self::BASE . '/program-studi*' => Http::response($this->page([$this->prodi(), $this->prodi('62201', 'D3-Akuntansi', '21', 'Sekolah Vokasi', 'D3')])),
        ]);

        $hasil = app(SiakadSyncService::class)->syncReferensi();

        $this->assertSame(['fakultas' => 1, 'program_studi' => 2], $hasil);
        $this->assertSame(1, Fakultas::count());
        $this->assertSame('Sekolah Pascasarjana', $lama->fresh()->nama);
        $this->assertSame('50', (string) $lama->fresh()->kode);
        $this->assertSame(2, ProgramStudi::count());
        $this->assertSame('Sekolah Pascasarjana', ProgramStudi::where('kode', '61101')->value('nama_fakultas'));
        $this->assertSame('Akuntansi', ProgramStudi::where('kode', '62201')->value('nama'));

        // Dijalankan ulang tidak menambah data.
        Cache::flush();
        app(SiakadSyncService::class)->syncReferensi();
        $this->assertSame(1, Fakultas::count());
        $this->assertSame(2, ProgramStudi::count());
    }

    public function test_summary_counts_new_existing_and_schedule(): void
    {
        Mahasiswa::create(['npm' => '1001', 'nama' => 'A', 'program_studi' => 'Manajemen', 'ipk' => 3, 'password' => 'x']);
        Mahasiswa::create(['npm' => '9999', 'nama' => 'Angkatan lama', 'program_studi' => 'Manajemen', 'ipk' => 3, 'password' => 'x']);

        $summary = app(SiakadSyncService::class)->summarize([
            $this->row(),
            $this->row(['nim' => '1002', 'judul_skripsi' => null, 'ikut_wisuda' => false]),
        ]);

        $this->assertSame(2, $summary['total']);
        $this->assertSame(1, $summary['existing']);
        $this->assertSame(1, $summary['new']);
        $this->assertSame(['S2 Manajemen' => 2], $summary['per_prodi']);
        $this->assertSame(1, $summary['kelengkapan']['Judul tugas akhir']);
        $this->assertSame(1, $summary['tidak_ikut_wisuda']);
        $this->assertSame(0, $summary['tanpa_jadwal']);
        $this->assertSame(1, $summary['lama_tidak_di_periode_ini']);
        $this->assertCount(1, $summary['jadwal']);
        $this->assertSame(2, $summary['jadwal'][0]['jumlah']);
        $this->assertNull($summary['jadwal'][0]['event']);
        $this->assertSame(0, GraduationEvent::count()); // ringkasan tidak membuat acara
    }

    public function test_job_syncs_rows_handed_over_by_the_preview(): void
    {
        Http::fake([
            self::BASE . '/fakultas*' => Http::response($this->page([$this->fakultas()])),
            self::BASE . '/program-studi*' => Http::response($this->page([$this->prodi()])),
        ]);

        Cache::put(SyncSiakadJob::dataKey('job-1'), [$this->row(), $this->row(['nim' => '1002'])], 600);

        SyncSiakadJob::dispatchSync('job-1', '20252', ['download_photo' => false, 'create_event' => true]);

        $progress = Cache::get(SyncSiakadJob::progressKey('job-1'));

        $this->assertSame('Completed', $progress['status']);
        $this->assertSame(2, $progress['total']);
        $this->assertSame(['created' => 2, 'updated' => 0, 'failed' => 0, 'photo_downloaded' => 0], $progress['stats']);
        $this->assertSame(2, Mahasiswa::where('graduation_event_id', GraduationEvent::sole()->id)->count());
        $this->assertSame(1, Fakultas::count());
        $this->assertNull(Cache::get(SyncSiakadJob::dataKey('job-1')));
    }

    // ------------------------------------------------------------------
    // Tiket hanya untuk peserta acara
    // ------------------------------------------------------------------

    public function test_missing_tickets_are_limited_to_students_linked_to_the_event(): void
    {
        $event = GraduationEvent::create([
            'name' => 'Wisuda', 'date' => '2026-12-13', 'time' => '08:00:00',
            'location_name' => 'Aula', 'location_address' => 'Jl. Kampus', 'is_active' => true, 'status' => 'upcoming',
        ]);

        Mahasiswa::create(['npm' => '9999', 'nama' => 'Angkatan lama', 'program_studi' => 'Manajemen', 'ipk' => 3, 'password' => 'x']);
        Mahasiswa::create(['npm' => '9998', 'nama' => 'Angkatan lama 2', 'program_studi' => 'Manajemen', 'ipk' => 3, 'password' => 'x']);

        $tickets = app(TicketService::class);

        // Belum ada yang ditautkan: perilaku lama, semua mahasiswa.
        $this->assertSame(2, $tickets->getMissingTicketCount($event));

        app(SiakadSyncService::class)->upsertMahasiswa($this->row());

        $this->assertSame(1, $tickets->getMissingTicketCount($event));
        $this->assertSame(['1001'], $tickets->getMissingTickets($event)->pluck('npm')->all());

        // Acara lain yang belum punya peserta tertaut tidak ikut mengambil peserta acara ini.
        $lain = GraduationEvent::create([
            'name' => 'Wisuda lama', 'date' => '2026-05-30', 'time' => '08:00:00',
            'location_name' => 'Aula', 'location_address' => 'Jl. Kampus', 'is_active' => false, 'status' => 'completed',
        ]);

        $this->assertSame(['9998', '9999'], $tickets->getMissingTickets($lain)->pluck('npm')->sort()->values()->all());
    }

    // ------------------------------------------------------------------
    // Halaman admin
    // ------------------------------------------------------------------

    public function test_index_page_lists_periods_from_siakad(): void
    {
        Http::fake([
            self::BASE . '/periode*' => Http::response($this->page([
                ['id' => '20252', 'attributes' => ['nama_periode' => '2025 Genap']],
                ['id' => '29991', 'attributes' => ['nama_periode' => 'Periode masa depan']],
            ])),
        ]);

        $this->actingAs($this->admin())->get(route('admin.siakad-sync.index'))
            ->assertOk()
            ->assertSee('2025 Genap (20252)')
            ->assertDontSee('Periode masa depan')
            ->assertSee('Perbarui dari SIAKAD');
    }

    public function test_index_page_falls_back_to_manual_period_when_siakad_is_down(): void
    {
        Http::fake([self::BASE . '/periode*' => Http::response('down', 500)]);

        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.siakad-sync.index'))
            ->assertOk()
            ->assertSee('Isi kode periode 5 digit secara manual');

        // Kegagalan diingat sebentar: halaman berikutnya tidak menghubungi SIAKAD lagi.
        $this->actingAs($admin)->get(route('admin.siakad-sync.index'))->assertOk();
        Http::assertSentCount(1);
    }

    public function test_preview_then_save_runs_the_whole_flow(): void
    {
        $this->fakeSiakad();
        Http::fake([self::BASE . '/fakultas*' => Http::response($this->page([$this->fakultas()]))]);

        $admin = $this->admin();

        $this->pratinjau($admin, '20252')
            ->assertOk()
            ->assertSee('Wisuda XXIII Gelombang II')
            ->assertSee('Acara baru akan dibuat')
            ->assertSee('Simpan ke Database (3 data)');

        $this->assertSame(0, Mahasiswa::count()); // pratinjau tidak menyimpan apa pun
        $this->assertSame(0, GraduationEvent::count());

        $response = $this->actingAs($admin)->post(route('admin.siakad-sync.sync'), [
            'periode' => '20252',
            'create_event' => '1',
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('/admin/siakad-sync/progress/', $response->headers->get('Location'));

        $this->assertSame(3, Mahasiswa::count());
        $this->assertSame(3, Mahasiswa::where('graduation_event_id', GraduationEvent::sole()->id)->count());
        $this->assertSame('Judul terbaru 1001', Mahasiswa::where('npm', '1001')->value('judul_skripsi'));

        $this->actingAs($admin)->get($response->headers->get('Location'))->assertOk();
        $this->actingAs($admin)->getJson($response->headers->get('Location'))
            ->assertOk()
            ->assertJsonPath('status', 'Completed')
            ->assertJsonPath('stats.created', 3);
    }

    public function test_sources_that_failed_during_preview_are_fetched_again_by_the_job(): void
    {
        Http::fake([
            self::BASE . '/kelulusan*' => Http::response($this->page([$this->kelulusan('1001')])),
            self::BASE . '/program-studi*' => Http::response($this->page([$this->prodi()])),
            self::BASE . '/fakultas*' => Http::response($this->page([$this->fakultas()])),
            self::BASE . '/tugas-akhir*' => Http::response($this->page([['id' => 7, 'attributes' => ['id_tugas_akhir' => 7, 'nim' => '1001', 'judul' => 'Judul 1001']]])),
            // Biodata dibatasi saat pratinjau (2 percobaan), lalu berhasil ketika job menyusulkannya.
            self::BASE . '/mahasiswa*' => Http::sequence()
                ->push('limit', 429)->push('limit', 429)
                ->push($this->page([['id' => '1001', 'attributes' => ['nim' => '1001', 'email' => 'satu@example.com', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '1998-01-02']]])),
        ]);

        $admin = $this->admin();

        $this->pratinjau($admin, '20252')
            ->assertOk()
            ->assertSee('Data biodata mahasiswa tidak berhasil diambil')
            ->assertSee('diambil lagi otomatis di background');

        $response = $this->actingAs($admin)->post(route('admin.siakad-sync.sync'), ['periode' => '20252']);

        $mahasiswa = Mahasiswa::sole();
        $this->assertSame('satu@example.com', $mahasiswa->email);
        $this->assertSame('1998-01-02', $mahasiswa->tanggal_lahir->toDateString());
        $this->assertSame('Judul 1001', $mahasiswa->judul_skripsi);

        $this->actingAs($admin)->getJson($response->headers->get('Location'))
            ->assertJsonPath('status', 'Completed')
            ->assertJsonPath('stats.created', 1);
    }

    public function test_save_without_a_fresh_preview_is_rejected(): void
    {
        $this->actingAs($this->admin())->post(route('admin.siakad-sync.sync'), ['periode' => '20252'])
            ->assertRedirect(route('admin.siakad-sync.index'))
            ->assertSessionHas('error');

        $this->assertSame(0, Mahasiswa::count());
    }

    public function test_preview_rejects_malformed_period_and_reports_siakad_failure(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.siakad-sync.preview'), ['periode' => '2025'])
            ->assertSessionHasErrors('periode');

        Http::fake([self::BASE . '/kelulusan*' => Http::response('down', 500)]);

        $this->pratinjau($admin, '20252')
            ->assertRedirect(route('admin.siakad-sync.index'))
            ->assertSessionHas('error', fn (string $pesan) => str_contains($pesan, 'Gagal mengambil data'))
            ->assertSessionHasInput('periode', '20252');

        // Kelulusan gagal: sumber pelengkap tidak ikut diminta (2 = percobaan awal + 1 ulang).
        Http::assertSentCount(2);
    }

    public function test_preview_runs_in_background_and_a_second_click_reuses_the_running_job(): void
    {
        Queue::fake();
        $admin = $this->admin();

        $pertama = $this->actingAs($admin)->post(route('admin.siakad-sync.preview'), ['periode' => '20252']);
        $kedua = $this->actingAs($admin)->post(route('admin.siakad-sync.preview'), ['periode' => '20252']);

        Queue::assertPushed(PreviewSiakadJob::class, 1);
        $this->assertStringContainsString('/admin/siakad-sync/pratinjau/', $pertama->headers->get('Location'));
        $this->assertSame($pertama->headers->get('Location'), $kedua->headers->get('Location'));

        $this->actingAs($admin)->get($pertama->headers->get('Location'))
            ->assertOk()
            ->assertSee('Mengambil Data SIAKAD')
            ->assertSee('Periode 20252');

        $this->actingAs($admin)->getJson($pertama->headers->get('Location'))
            ->assertOk()
            ->assertJsonPath('status', 'queued')
            ->assertJsonMissingPath('user_id');

        // Periode lain tetap boleh dipratinjau bersamaan.
        $this->actingAs($admin)->post(route('admin.siakad-sync.preview'), ['periode' => '20251']);
        Queue::assertPushed(PreviewSiakadJob::class, 2);
    }

    public function test_preview_of_another_admin_is_not_visible(): void
    {
        Queue::fake();

        $lokasi = $this->actingAs($this->admin())
            ->post(route('admin.siakad-sync.preview'), ['periode' => '20252'])
            ->headers->get('Location');

        $lain = $this->admin();

        $this->actingAs($lain)->get($lokasi)
            ->assertRedirect(route('admin.siakad-sync.index'))
            ->assertSessionHas('error');

        $this->actingAs($lain)->getJson($lokasi)->assertNotFound();
    }

    public function test_preview_job_reports_progress_and_duration(): void
    {
        $this->fakeSiakad();
        $admin = $this->admin();

        $lokasi = $this->actingAs($admin)
            ->post(route('admin.siakad-sync.preview'), ['periode' => '20252'])
            ->headers->get('Location');

        $this->actingAs($admin)->getJson($lokasi)
            ->assertOk()
            ->assertJsonPath('status', 'done')
            ->assertJsonPath('percentage', 100)
            ->assertJsonPath('selesai', 5) // kelulusan 2 halaman, prodi, tugas akhir, biodata
            ->assertJsonPath('total', 5);

        $this->assertIsFloat(Cache::get(PreviewSiakadJob::dataKey($admin->id, '20252'))['durasi']);
    }

    public function test_pages_are_fetched_together_and_kept_in_order(): void
    {
        config(['services.siakad.concurrency' => 3]);

        Http::fake(function (Request $request) {
            $page = (int) $request['page'];

            return match (true) {
                str_contains($request->url(), '/kelulusan') => Http::response($this->page(
                    [$this->kelulusan((string) (1000 + $page * 10)), $this->kelulusan((string) (1001 + $page * 10))],
                    lastPage: 4,
                    currentPage: $page
                )),
                str_contains($request->url(), '/tugas-akhir') => Http::response($this->page([], lastPage: 3, currentPage: $page)),
                default => Http::response($this->page([])),
            };
        });

        $selesai = [];
        $rows = app(SiakadService::class)
            ->onProgress(function (int $sudah, int $total) use (&$selesai) {
                $selesai[] = [$sudah, $total];
            })
            ->fetchWisudawan('20252');

        $this->assertSame(['1010', '1011', '1020', '1021', '1030', '1031', '1040', '1041'], array_column($rows, 'nim'));
        Http::assertSentCount(9); // kelulusan 4 + tugas akhir 3 + biodata 1 + prodi 1, tanpa permintaan ganda
        $this->assertSame([9, 9], end($selesai));
    }

    public function test_failed_page_in_a_concurrent_batch_is_retried_alone(): void
    {
        $percobaan = 0;

        Http::fake(function (Request $request) use (&$percobaan) {
            if (str_contains($request->url(), '/kelulusan')) {
                if ((int) $request['page'] === 2 && $percobaan++ === 0) {
                    return Http::response('Too Many Requests', 429);
                }

                return Http::response($this->page([$this->kelulusan('10' . $request['page'])], lastPage: 3, currentPage: (int) $request['page']));
            }

            return Http::response($this->page([]));
        });

        $siakad = app(SiakadService::class);

        $this->assertSame(['101', '102', '103'], array_column($siakad->fetchWisudawan('20252'), 'nim'));
        $this->assertSame([], $siakad->warnings());
    }

    public function test_empty_period_does_not_request_the_other_sources(): void
    {
        Http::fake([self::BASE . '/kelulusan*' => Http::response($this->page([]))]);

        $siakad = app(SiakadService::class);

        $this->assertSame([], $siakad->fetchWisudawan('20252'));
        $this->assertSame([], $siakad->warnings());
        Http::assertSentCount(1);
    }

    public function test_single_sync_by_nim(): void
    {
        $this->fakeSiakad();

        $this->actingAs($this->admin())->post(route('admin.siakad-sync.sync-single'), ['nim' => '1001', 'create_event' => '1'])
            ->assertRedirect(route('admin.siakad-sync.index'))
            ->assertSessionHas('sync_single_result', fn (array $result) => $result['success'] && $result['message'] === 'Data baru ditambahkan');

        $mahasiswa = Mahasiswa::sole();
        $this->assertSame('1001', $mahasiswa->npm);
        $this->assertSame('satu@example.com', $mahasiswa->email);
        $this->assertNotNull($mahasiswa->graduation_event_id);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/kelulusan') && $request['f-nim'] === '1001');
    }

    public function test_referensi_button_and_guest_access(): void
    {
        Http::fake([
            self::BASE . '/fakultas*' => Http::response($this->page([$this->fakultas()])),
            self::BASE . '/program-studi*' => Http::response($this->page([$this->prodi()])),
        ]);

        $this->post(route('admin.siakad-sync.referensi'))->assertRedirect();
        $this->assertSame(0, Fakultas::count());

        $this->actingAs($this->admin())->post(route('admin.siakad-sync.referensi'))
            ->assertRedirect(route('admin.siakad-sync.index'))
            ->assertSessionHas('success');

        $this->assertSame(1, Fakultas::count());
        $this->assertSame(1, ProgramStudi::count());
    }

    /**
     * Tekan "Pratinjau Data", lalu buka halaman tujuannya. Antrean di tes berjalan
     * sinkron, jadi pratinjau sudah selesai saat halaman dibuka.
     */
    private function pratinjau(User $admin, string $periode): \Illuminate\Testing\TestResponse
    {
        $response = $this->actingAs($admin)->post(route('admin.siakad-sync.preview'), ['periode' => $periode]);
        $response->assertRedirect();

        return $this->actingAs($admin)->get($response->headers->get('Location'));
    }

    private function admin(): User
    {
        $this->withoutVite();

        return User::factory()->create(['role' => 'admin']);
    }

    // ------------------------------------------------------------------
    // Data palsu
    // ------------------------------------------------------------------

    private function fakeSiakad(): void
    {
        Http::fake([
            self::BASE . '/kelulusan*' => Http::sequence()
                ->push($this->page([
                    $this->kelulusan('1001'),
                    $this->kelulusan('1002'),
                    $this->kelulusan('1004', ['is_deleted' => '1']),
                ], lastPage: 2))
                ->push($this->page([
                    $this->kelulusan('1003'),
                    $this->kelulusan('1002'),
                ], lastPage: 2, currentPage: 2)),
            self::BASE . '/tugas-akhir*' => Http::response($this->page([
                ['id' => 1, 'attributes' => ['id_tugas_akhir' => 1, 'nim' => '1001', 'judul' => 'Judul lama 1001', 'dosen_pembimbing' => '1. 9 - Dr. Z']],
                ['id' => 7, 'attributes' => ['id_tugas_akhir' => 7, 'nim' => '1001', 'judul' => 'Judul terbaru 1001', 'dosen_pembimbing' => '1. 111 - Dr. A | 2. 222 - Dr. B']],
            ])),
            self::BASE . '/mahasiswa*' => Http::response($this->page([
                ['id' => '1001', 'attributes' => ['nim' => '1001', 'email' => 'satu@example.com', 'hp' => '0812', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '1998-01-02']],
            ])),
            self::BASE . '/program-studi*' => Http::response($this->page([$this->prodi()])),
        ]);
    }

    private function page(array $data, int $lastPage = 1, int $currentPage = 1): array
    {
        return ['data' => $data, 'meta' => ['total' => count($data), 'current_page' => $currentPage, 'per_page' => 100, 'last_page' => $lastPage]];
    }

    private function kelulusan(string $nim, array $extra = []): array
    {
        return ['id' => $nim, 'attributes' => $extra + [
            'nim' => $nim, 'nama' => 'LULUSAN ' . $nim, 'id_program_studi' => '61101', 'program_studi' => 'S2-Manajemen',
            'id_jenjang' => 'S2', 'ipk_lulusan' => '3.50', 'nama_predikat' => 'Sangat Memuaskan',
            'tanggal_sk_yudisium' => '2026-10-01', 'is_deleted' => '0', 'id_periode_wisuda' => '20252',
            'nama_wisuda' => 'Wisuda ke-23 Gelombang 2', 'tanggal_wisuda' => '2026-12-13', 'waktu_mulai_wisuda' => '08:00:00',
            'lokasi_wisuda' => 'Harris Hotel &amp; Conventions',
        ]];
    }

    private function prodi(string $kode = '61101', string $nama = 'S2-Manajemen', string $idFakultas = '50', string $fakultas = 'Sekolah Pascasarjana', string $jenjang = 'S2'): array
    {
        return ['id' => $kode, 'attributes' => [
            'kode_program_studi' => $kode, 'nama_program_studi' => $nama, 'id_fakultas' => $idFakultas,
            'nama_fakultas' => $fakultas, 'id_jenjang' => $jenjang, 'gelar' => 'M.M.', 'is_aktif' => '1',
        ]];
    }

    private function fakultas(): array
    {
        return ['id' => '50', 'attributes' => ['kode_fakultas' => '50', 'nama' => 'Sekolah Pascasarjana', 'nama_singkat' => 'SPs', 'is_aktif' => '1']];
    }

    /** Satu baris wisudawan dalam bentuk keluaran SiakadMapper::wisudawan(). */
    private function row(array $override = []): array
    {
        return $override + [
            'nim' => '1001', 'nama' => 'BUDI SANTOSO', 'id_program_studi' => '61101', 'program_studi' => 'Manajemen',
            'jenjang' => 'S2', 'fakultas' => 'Sekolah Pascasarjana', 'gelar' => 'M.M.', 'ipk' => 3.76, 'sks_total' => 44,
            'predikat' => 'Pujian', 'tanggal_kelulusan' => '2026-10-01', 'judul_skripsi' => 'Pengaruh X terhadap Y',
            'pembimbing_1' => 'Dr. A', 'pembimbing_2' => 'Dr. B', 'email' => 'budi@example.com', 'phone' => '08123456',
            'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '1998-01-02', 'ikut_wisuda' => true,
            'wisuda' => [
                'periode' => '20252', 'nama' => 'Wisuda ke-23 Gelombang 2', 'tanggal' => '2026-12-13',
                'waktu' => '08:00:00', 'lokasi' => 'Harris Hotel & Conventions', 'kelompok' => null,
            ],
        ];
    }

    public function test_photo_uploaded_as_png_is_downloaded_when_jpg_is_missing(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        config(['services.foto.base_url' => 'https://foto.test/thumb', 'services.siakad.photo_retry_delay_ms' => 0]);

        $gambar = imagecreatetruecolor(40, 40);
        for ($x = 0; $x < 40; $x++) {
            for ($y = 0; $y < 40; $y++) {
                imagesetpixel($gambar, $x, $y, random_int(0, 0xFFFFFF));
            }
        }
        ob_start();
        imagepng($gambar);
        $png = ob_get_clean();
        $this->assertGreaterThan(1024, strlen($png));
        Http::fake([
            // Server foto mengalihkan ke halaman HTML bila file .jpg tidak ada.
            'foto.test/thumb/3112221014.jpg' => Http::response('<html>Tidak ditemukan</html>', 200, ['Content-Type' => 'text/html']),
            'foto.test/thumb/3112221014.png' => Http::response($png, 200, ['Content-Type' => 'image/png']),
            'foto.test/thumb/3112221014.jpeg' => Http::response('<html></html>', 200, ['Content-Type' => 'text/html']),
            'foto.test/thumb/1001.*' => Http::response('<html></html>', 200, ['Content-Type' => 'text/html']),
        ]);

        $mhs = Mahasiswa::create(['npm' => '3112221014', 'nama' => 'A', 'program_studi' => 'Ilmu Komunikasi', 'ipk' => 3, 'password' => 'x']);
        $this->assertSame('downloaded', app(SiakadSyncService::class)->syncFoto($mhs));
        $this->assertSame('3112221014.png', $mhs->fresh()->foto_wisuda);
        $this->assertTrue($mhs->fresh()->hasFotoWisuda());

        // Tidak ada di format mana pun: tidak tersedia, tanpa mengulang percobaan.
        $tanpa = Mahasiswa::create(['npm' => '1001', 'nama' => 'B', 'program_studi' => 'Manajemen', 'ipk' => 3, 'password' => 'x']);
        $this->assertSame('unavailable', app(SiakadSyncService::class)->syncFoto($tanpa));
        Http::assertSentCount(3 + 3);
    }

    public function test_newest_photo_wins_when_student_has_old_jpg_and_new_png(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        config(['services.foto.base_url' => 'https://foto.test/thumb', 'services.siakad.photo_retry_delay_ms' => 0]);

        $gambar = function (int $warna): string {
            $img = imagecreatetruecolor(40, 40);
            for ($x = 0; $x < 40; $x++) {
                for ($y = 0; $y < 40; $y++) {
                    imagesetpixel($img, $x, $y, random_int(0, 0xFFFFFF) ^ $warna);
                }
            }
            ob_start();
            imagejpeg($img, null, 95);

            return ob_get_clean();
        };
        $lama = $gambar(1);
        $png = (function () {
            $img = imagecreatetruecolor(40, 40);
            for ($x = 0; $x < 40; $x++) {
                for ($y = 0; $y < 40; $y++) {
                    imagesetpixel($img, $x, $y, random_int(0, 0xFFFFFF));
                }
            }
            ob_start();
            imagepng($img);

            return ob_get_clean();
        })();

        Http::fake([
            'foto.test/thumb/2001.jpg' => Http::response($lama, 200, ['Content-Type' => 'image/jpeg', 'Last-Modified' => 'Tue, 02 Jun 2026 02:39:52 GMT']),
            'foto.test/thumb/2001.png' => Http::response($png, 200, ['Content-Type' => 'image/png', 'Last-Modified' => 'Thu, 10 Dec 2026 04:50:00 GMT']),
            'foto.test/thumb/2001.jpeg' => Http::response('<html></html>', 200, ['Content-Type' => 'text/html']),
        ]);

        $mhs = Mahasiswa::create(['npm' => '2001', 'nama' => 'C', 'program_studi' => 'Manajemen', 'ipk' => 3, 'password' => 'x', 'foto_wisuda' => '2001.jpg']);
        \Illuminate\Support\Facades\Storage::disk('public')->put('graduation-photos/2001.jpg', $lama);

        $this->assertSame('downloaded', app(SiakadSyncService::class)->syncFoto($mhs, overwrite: true));
        $this->assertSame('2001.png', $mhs->fresh()->foto_wisuda);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing('graduation-photos/2001.jpg');
        $this->assertSame($png, \Illuminate\Support\Facades\Storage::disk('public')->get('graduation-photos/2001.png'));
    }

    public function test_existing_photo_is_refreshed_only_when_siforter_has_a_newer_one(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('public');
        config(['services.foto.base_url' => 'https://foto.test/thumb', 'services.siakad.photo_retry_delay_ms' => 0]);

        $jpeg = function (): string {
            $img = imagecreatetruecolor(40, 40);
            for ($x = 0; $x < 40; $x++) {
                for ($y = 0; $y < 40; $y++) {
                    imagesetpixel($img, $x, $y, random_int(0, 0xFFFFFF));
                }
            }
            ob_start();
            imagejpeg($img, null, 95);

            return ob_get_clean();
        };
        $baru = $jpeg();
        $diubahDiSiforter = '2026-12-10 04:50:00';

        Http::fake(function (Request $request) use ($baru, &$diubahDiSiforter) {
            if (! str_ends_with($request->url(), '.jpg')) {
                return Http::response('', 302, ['Location' => 'https://foto.test/', 'Content-Type' => 'text/html']);
            }

            $header = ['Content-Type' => 'image/jpeg', 'Last-Modified' => gmdate('D, d M Y H:i:s', strtotime($diubahDiSiforter . ' UTC')) . ' GMT'];

            return Http::response($request->method() === 'HEAD' ? '' : $baru, 200, $header);
        });

        $mhs = Mahasiswa::create(['npm' => '3001', 'nama' => 'D', 'program_studi' => 'Manajemen', 'ipk' => 3, 'password' => 'x', 'foto_wisuda' => '3001.jpg']);
        $disk->put('graduation-photos/3001.jpg', 'foto lama');
        $sync = app(SiakadSyncService::class);

        // Foto lokal disimpan 2 Des, mahasiswa mengganti foto di SIFORTER 10 Des: diperbarui.
        touch($disk->path('graduation-photos/3001.jpg'), strtotime('2026-12-02 09:57:49 UTC'));
        $this->assertSame('downloaded', $sync->syncFoto($mhs));
        $this->assertSame($baru, $disk->get('graduation-photos/3001.jpg'));

        // Foto lokal (mis. unggahan admin) lebih baru dari foto SIFORTER: tidak disentuh, tanpa unduhan.
        $disk->put('graduation-photos/3001.jpg', 'unggahan admin');
        touch($disk->path('graduation-photos/3001.jpg'), strtotime('2026-12-11 01:00:00 UTC'));
        $jumlahGet = fn () => Http::recorded(fn (Request $r) => $r->method() === 'GET')->count();
        $sebelum = $jumlahGet();
        $this->assertSame('skipped', $sync->syncFoto($mhs->fresh()));
        $this->assertSame('unggahan admin', $disk->get('graduation-photos/3001.jpg'));
        $this->assertSame($sebelum, $jumlahGet());

        // Server foto tidak memberi tanggal: dianggap tidak berubah.
        $diubahDiSiforter = 'bukan tanggal';
        touch($disk->path('graduation-photos/3001.jpg'), strtotime('2026-01-01 00:00:00 UTC'));
        $this->assertSame('skipped', $sync->syncFoto($mhs->fresh()));
    }
}
