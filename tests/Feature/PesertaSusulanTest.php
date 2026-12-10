<?php

namespace Tests\Feature;

use App\Exports\MahasiswaExport;
use App\Models\Attendance;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\SiakadSyncService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PesertaSusulanTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://siakad.test/v1';

    private GraduationEvent $gel1;

    private GraduationEvent $gel2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');

        config([
            'services.siakad.url' => self::BASE, 'services.siakad.app_key' => 'app', 'services.siakad.secret_key' => 'secret',
            'services.siakad.page_delay_ms' => 0, 'services.siakad.retry_delay_ms' => 0, 'services.siakad.max_attempts' => 1,
            'services.foto.base_url' => 'https://foto.test/thumb', 'services.siakad.photo_retry_delay_ms' => 0,
        ]);
        Http::preventStrayRequests();

        $this->gel1 = $this->acara('Wisuda XXIII Gelombang I', now()->subMonths(6)->toDateString(), 'completed');
        $this->gel2 = $this->acara('Wisuda XXIII Gelombang II', now()->addDays(3)->toDateString(), 'active');
    }

    private function acara(string $nama, string $tanggal, string $status): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $nama, 'date' => $tanggal, 'time' => '08:00:00', 'location_name' => 'GSG',
            'location_address' => 'Bandung', 'is_active' => $status === 'active', 'status' => $status,
        ]);
    }

    /** SIAKAD: NIM 2001 lulus dan terdaftar di periode Gelombang I. */
    private function fakeSiakad(): void
    {
        $kelulusan = ['id' => '2001', 'attributes' => [
            'nim' => '2001', 'nama' => 'RAKA PRATAMA', 'id_program_studi' => '55201', 'program_studi' => 'S1-Teknik Informatika',
            'id_jenjang' => 'S1', 'ipk_lulusan' => '3.40', 'nama_predikat' => 'Sangat Memuaskan', 'tanggal_sk_yudisium' => '2026-03-10',
            'is_deleted' => '0', 'id_periode_wisuda' => '20251', 'nama_wisuda' => 'Wisuda XXIII Gelombang I',
            'tanggal_wisuda' => $this->gel1->date->toDateString(), 'waktu_mulai_wisuda' => '08:00:00', 'lokasi_wisuda' => 'GSG',
        ]];
        $halaman = fn (array $data) => ['data' => $data, 'meta' => ['total' => count($data), 'current_page' => 1, 'per_page' => 100, 'last_page' => 1]];

        Http::fake([
            self::BASE . '/kelulusan*' => Http::response($halaman([$kelulusan])),
            self::BASE . '/tugas-akhir*' => Http::response($halaman([['id' => 1, 'attributes' => ['id_tugas_akhir' => 1, 'nim' => '2001', 'judul' => 'Sistem Pendukung Keputusan', 'dosen_pembimbing' => '1. 1 - Dr. A']]])),
            self::BASE . '/mahasiswa*' => Http::response($halaman([['id' => '2001', 'attributes' => ['nim' => '2001', 'email' => 'raka@example.com']]])),
            self::BASE . '/program-studi*' => Http::response($halaman([['id' => '55201', 'attributes' => [
                'kode_program_studi' => '55201', 'nama_program_studi' => 'S1-Teknik Informatika', 'id_fakultas' => '10',
                'nama_fakultas' => 'Fakultas Teknik', 'id_jenjang' => 'S1', 'gelar' => 'S.Kom.', 'is_aktif' => '1',
            ]]])),
            'https://foto.test/*' => Http::response('<html>tidak ada</html>', 200, ['Content-Type' => 'text/html']),
        ]);
    }

    /** Wisudawan yang sudah ada dari Gelombang I, lengkap dengan tiketnya. */
    private function pesertaGelombangI(): Mahasiswa
    {
        $m = Mahasiswa::create([
            'npm' => '2001', 'nim' => '2001', 'password' => 'rahasia', 'nama' => 'RAKA PRATAMA',
            'program_studi' => 'Teknik Informatika', 'ipk' => 3.4, 'graduation_event_id' => $this->gel1->id,
        ]);
        app(TicketService::class)->createTicket($m, $this->gel1);

        return $m;
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'name' => 'Admin Akademik']);
    }

    public function test_check_then_register_moves_student_creates_ticket_and_keeps_siakad_period(): void
    {
        $this->fakeSiakad();
        $m = $this->pesertaGelombangI();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.mahasiswa.susulan.create', ['nim' => '2001']))
            ->assertOk()
            ->assertSee('RAKA PRATAMA')
            ->assertSee('Wisuda XXIII Gelombang I')
            ->assertSee('Jadikan peserta susulan');

        $this->actingAs($admin)->post(route('admin.mahasiswa.susulan.store'), [
            'nim' => '2001', 'graduation_event_id' => $this->gel2->id, 'alasan' => 'Tidak hadir di Gelombang I karena sakit',
        ])->assertRedirect(route('admin.mahasiswa.index', ['graduation_event_id' => $this->gel2->id, 'susulan' => 1]))
            ->assertSessionHas('success');

        $m->refresh();
        $this->assertSame($this->gel2->id, $m->graduation_event_id);
        $this->assertTrue($m->isSusulan());
        $this->assertSame($this->gel1->id, $m->susulan_dari_event_id);
        $this->assertSame('Admin Akademik', $m->susulan_oleh);
        $this->assertSame('Tidak hadir di Gelombang I karena sakit', $m->susulan_alasan);
        $this->assertSame('Sistem Pendukung Keputusan', $m->judul_skripsi);
        $this->assertSame(1, GraduationTicket::where('mahasiswa_id', $m->id)->where('graduation_event_id', $this->gel2->id)->count());
        $this->assertSame(1, GraduationTicket::where('mahasiswa_id', $m->id)->where('graduation_event_id', $this->gel1->id)->count());

        // Pemeriksaan dan penyimpanan memakai satu kali ambil data SIAKAD (4 sumber).
        $keSiakad = collect(Http::recorded())->filter(fn ($r) => str_starts_with($r[0]->url(), self::BASE))->count();
        $this->assertSame(4, $keSiakad);

        // Muncul di daftar dengan label dan filter susulan, serta di ekspor.
        $this->actingAs($admin)->get(route('admin.mahasiswa.index', ['susulan' => 1]))
            ->assertOk()->assertSee('Susulan')->assertSee('dari Wisuda XXIII Gelombang I')->assertSee('RAKA PRATAMA');
        $baris = (new MahasiswaExport(Mahasiswa::query()))->collection()->first();
        $this->assertSame('Susulan dari Wisuda XXIII Gelombang I', $baris[10]);
    }

    public function test_sync_of_old_period_does_not_move_susulan_back(): void
    {
        $m = $this->pesertaGelombangI();
        $m->forceFill(['graduation_event_id' => $this->gel2->id, 'susulan_at' => now(), 'susulan_dari_event_id' => $this->gel1->id])->save();

        app(SiakadSyncService::class)->upsertMahasiswa([
            'nim' => '2001', 'nama' => 'RAKA PRATAMA', 'program_studi' => 'Teknik Informatika', 'ipk' => 3.45,
            'judul_skripsi' => 'Judul baru', 'wisuda' => ['nama' => 'Wisuda XXIII Gelombang I', 'tanggal' => $this->gel1->date->toDateString()],
        ]);

        $m->refresh();
        $this->assertSame($this->gel2->id, $m->graduation_event_id);
        $this->assertSame('Judul baru', $m->judul_skripsi);
        $this->assertEquals(3.45, $m->ipk);
    }

    public function test_rejects_student_who_already_attended_a_ceremony(): void
    {
        $this->fakeSiakad();
        $m = $this->pesertaGelombangI();
        Attendance::create([
            'graduation_ticket_id' => $m->graduationTickets()->first()->id, 'role' => 'mahasiswa', 'scanned_at' => $this->gel1->date->copy()->setTime(7, 30),
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.mahasiswa.susulan.create', ['nim' => '2001']))
            ->assertOk()->assertSee('Sudah tercatat hadir')->assertDontSee('Jadikan peserta susulan');

        $this->actingAs($admin)->post(route('admin.mahasiswa.susulan.store'), [
            'nim' => '2001', 'graduation_event_id' => $this->gel2->id, 'alasan' => 'Coba',
        ])->assertSessionHas('error');

        $this->assertSame($this->gel1->id, $m->fresh()->graduation_event_id);
        $this->assertFalse($m->fresh()->isSusulan());
    }

    public function test_validation_unknown_nim_and_past_event(): void
    {
        Http::fake(['*' => Http::response(['data' => [], 'meta' => ['total' => 0, 'current_page' => 1, 'per_page' => 100, 'last_page' => 1]])]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.mahasiswa.susulan.create', ['nim' => '9999']))
            ->assertOk()->assertSee('tidak ditemukan di data kelulusan SIAKAD');

        $this->actingAs($admin)->post(route('admin.mahasiswa.susulan.store'), ['nim' => '2001', 'graduation_event_id' => $this->gel1->id, 'alasan' => 'x'])
            ->assertSessionHasErrors('graduation_event_id');
        $this->actingAs($admin)->post(route('admin.mahasiswa.susulan.store'), ['nim' => '2001', 'graduation_event_id' => $this->gel2->id])
            ->assertSessionHasErrors('alasan');

        $scanner = User::factory()->create(['role' => 'scanner']);
        $this->assertContains($this->actingAs($scanner)->get(route('admin.mahasiswa.susulan.create'))->status(), [302, 403]);
        $this->assertSame(0, Mahasiswa::count());
    }
}
