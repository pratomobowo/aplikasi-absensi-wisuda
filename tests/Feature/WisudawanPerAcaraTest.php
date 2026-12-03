<?php

namespace Tests\Feature;

use App\Exports\MahasiswaExport;
use App\Livewire\DataWisudawan;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\BukuWisudaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Wisudawan tetap disimpan lintas periode, tetapi dipisah per acara wisuda.
 */
class WisudawanPerAcaraTest extends TestCase
{
    use RefreshDatabase;

    private GraduationEvent $lama;
    private GraduationEvent $baru;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->lama = $this->event('Wisuda XXII', now()->subMonths(6)->toDateString(), 'active');
        $this->baru = $this->event('Wisuda ke-23', now()->addDays(11)->toDateString(), 'upcoming');

        // Data lama: belum ditautkan, hanya punya tiket di acara lama.
        $this->tiket($this->mahasiswa('1001', 'ANDI LAMA'), $this->lama);
        $this->tiket($this->mahasiswa('1002', 'BUDI LAMA'), $this->lama);

        // Data baru hasil sync SIAKAD: ditautkan ke acara baru, belum punya tiket.
        $this->mahasiswa('2001', 'CITRA BARU', $this->baru->id);
        $this->mahasiswa('2002', 'DEDI BARU', $this->baru->id, 'Teknik Sipil');
        $this->mahasiswa('2003', 'EKA BARU', $this->baru->id);

        // Lulusan yang belum punya jadwal wisuda.
        $this->mahasiswa('3001', 'FAJAR TANPA JADWAL');
    }

    public function test_scope_separates_students_per_event(): void
    {
        $this->assertSame(['1001', '1002'], Mahasiswa::pesertaAcara($this->lama)->orderBy('npm')->pluck('npm')->all());
        $this->assertSame(['2001', '2002', '2003'], Mahasiswa::pesertaAcara($this->baru->id)->orderBy('npm')->pluck('npm')->all());
        $this->assertSame(['3001'], Mahasiswa::tanpaAcara()->pluck('npm')->all());
        $this->assertSame(6, Mahasiswa::count()); // tidak ada yang hilang
    }

    public function test_public_page_shows_the_active_event_by_default(): void
    {
        Livewire::test(DataWisudawan::class)
            ->assertSee('ANDI LAMA')
            ->assertSee('BUDI LAMA')
            ->assertDontSee('CITRA BARU')
            ->assertDontSee('FAJAR TANPA JADWAL')
            ->assertSee('Periode Wisuda')
            ->assertSee('Wisuda ke-23');
    }

    public function test_public_page_can_switch_to_another_event(): void
    {
        Livewire::test(DataWisudawan::class)
            ->set('programStudi', 'Manajemen')
            ->call('pilihAcara', $this->baru->id)
            ->assertSet('acara', (string) $this->baru->id)
            ->assertSet('programStudi', '') // filter prodi dikosongkan saat ganti acara
            ->assertSee('CITRA BARU')
            ->assertSee('DEDI BARU')
            ->assertDontSee('ANDI LAMA')
            ->assertViewHas('programStudiList', fn ($list) => $list->all() === ['Manajemen', 'Teknik Sipil']);

        // ID acara yang tidak dikenal kembali ke acara utama.
        Livewire::withQueryParams(['acara' => '99999'])->test(DataWisudawan::class)
            ->assertSee('ANDI LAMA')
            ->assertDontSee('CITRA BARU');
    }

    public function test_public_page_follows_the_event_the_admin_activates(): void
    {
        $this->lama->update(['status' => 'completed', 'is_active' => false]);
        $this->baru->update(['status' => 'active', 'is_active' => true]);

        Livewire::test(DataWisudawan::class)
            ->assertSee('CITRA BARU')
            ->assertDontSee('ANDI LAMA');
    }

    public function test_public_page_without_any_event_still_lists_everyone(): void
    {
        GraduationTicket::query()->delete();
        Mahasiswa::query()->update(['graduation_event_id' => null]);

        Livewire::test(DataWisudawan::class)
            ->assertSee('ANDI LAMA')
            ->assertSee('CITRA BARU')
            ->assertDontSee('Periode Wisuda');
    }

    public function test_admin_list_filters_by_event_including_completed_ones(): void
    {
        $this->lama->update(['status' => 'completed']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.mahasiswa.index'))
            ->assertOk()
            ->assertSee('ANDI LAMA')->assertSee('CITRA BARU')->assertSee('FAJAR TANPA JADWAL')
            ->assertSee('Wisuda XXII (' . $this->lama->date->locale('id')->isoFormat('D MMM YYYY') . ') - 2 wisudawan');

        $this->actingAs($admin)->get(route('admin.mahasiswa.index', ['graduation_event_id' => $this->lama->id]))
            ->assertOk()
            ->assertSee('ANDI LAMA')->assertDontSee('CITRA BARU')->assertDontSee('FAJAR TANPA JADWAL');

        $this->actingAs($admin)->get(route('admin.mahasiswa.index', ['graduation_event_id' => 'none']))
            ->assertOk()
            ->assertSee('FAJAR TANPA JADWAL')->assertDontSee('ANDI LAMA')->assertDontSee('CITRA BARU');

        $this->actingAs($admin)->get(route('admin.mahasiswa.create'))->assertOk()->assertSee('Acara Wisuda');
        $this->actingAs($admin)->get(route('admin.mahasiswa.edit', Mahasiswa::where('npm', '2001')->first()))->assertOk()->assertSee('Acara Wisuda');
    }

    public function test_export_follows_the_event_filter(): void
    {
        $semua = (new MahasiswaExport())->collection();
        $baru = (new MahasiswaExport(Mahasiswa::pesertaAcara($this->baru)))->collection();

        $this->assertCount(6, $semua);
        $this->assertSame(['2001', '2002', '2003'], $baru->pluck(0)->sort()->values()->all());
    }

    public function test_graduation_book_only_contains_students_of_its_event(): void
    {
        $service = app(BukuWisudaService::class);

        $this->assertSame(['1001', '1002'], $service->getMahasiswaForEvent($this->lama)->pluck('npm')->sort()->values()->all());
        $this->assertSame(['2001', '2002', '2003'], $service->getMahasiswaForEvent($this->baru)->pluck('npm')->sort()->values()->all());

        // Acara tanpa peserta: tidak mengambil wisudawan acara lain.
        $kosong = $this->event('Wisuda kosong', now()->addYear()->toDateString(), 'upcoming');
        $this->assertSame(['1001', '1002', '3001'], $service->getMahasiswaForEvent($kosong)->pluck('npm')->sort()->values()->all());
    }

    public function test_link_command_is_a_dry_run_until_applied(): void
    {
        $this->artisan('wisuda:tautkan-acara')
            ->expectsOutputToContain('2 mahasiswa -> acara #' . $this->lama->id)
            ->assertSuccessful();

        $this->assertNull(Mahasiswa::where('npm', '1001')->value('graduation_event_id'));

        $this->artisan('wisuda:tautkan-acara --apply')->assertSuccessful();

        $this->assertSame($this->lama->id, Mahasiswa::where('npm', '1001')->value('graduation_event_id'));
        $this->assertSame($this->lama->id, Mahasiswa::where('npm', '1002')->value('graduation_event_id'));
        $this->assertSame($this->baru->id, Mahasiswa::where('npm', '2001')->value('graduation_event_id'));
        $this->assertNull(Mahasiswa::where('npm', '3001')->value('graduation_event_id'));

        $this->artisan('wisuda:tautkan-acara')->expectsOutputToContain('Tidak ada mahasiswa yang perlu ditautkan')->assertSuccessful();
    }

    public function test_main_event_prefers_active_then_nearest_upcoming_then_latest(): void
    {
        $events = GraduationEvent::all();
        $this->assertSame($this->lama->id, GraduationEvent::utamaDari($events)->id);

        $this->lama->update(['status' => 'completed']);
        $this->assertSame($this->baru->id, GraduationEvent::utamaDari(GraduationEvent::all())->id);

        $this->baru->update(['status' => 'completed', 'date' => now()->subDay()->toDateString()]);
        $this->assertSame($this->baru->id, GraduationEvent::utamaDari(GraduationEvent::all())->id);

        $this->assertNull(GraduationEvent::utamaDari(collect()));
    }

    private function event(string $name, string $date, string $status): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $name, 'date' => $date, 'time' => '08:00:00', 'location_name' => 'Aula',
            'location_address' => 'Jl. Kampus', 'is_active' => $status === 'active', 'status' => $status,
        ]);
    }

    private function mahasiswa(string $npm, string $nama, ?int $eventId = null, string $prodi = 'Manajemen'): Mahasiswa
    {
        return Mahasiswa::create([
            'npm' => $npm, 'nama' => $nama, 'program_studi' => $prodi, 'ipk' => 3.5,
            'password' => 'rahasia', 'graduation_event_id' => $eventId,
        ]);
    }

    private function tiket(Mahasiswa $mahasiswa, GraduationEvent $event): GraduationTicket
    {
        return GraduationTicket::create([
            'mahasiswa_id' => $mahasiswa->id,
            'graduation_event_id' => $event->id,
            'magic_link_token' => 'token-' . $mahasiswa->npm,
            'qr_token_mahasiswa' => 'qr-' . $mahasiswa->npm,
            'expires_at' => now()->addMonth(),
        ]);
    }
}
