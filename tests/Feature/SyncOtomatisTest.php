<?php

namespace Tests\Feature;

use App\Jobs\SyncSiakadJob;
use App\Models\GraduationEvent;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\SyncOtomatis;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SyncOtomatisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function aktifkan(string $periode = '20252'): void
    {
        Pengaturan::simpan([SyncOtomatis::AKTIF => '1', SyncOtomatis::PERIODE => $periode]);
    }

    private function acara(string $tanggal): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => 'Wisuda XXIII Gelombang II', 'date' => $tanggal, 'time' => '06:30:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung', 'is_active' => true, 'status' => 'active',
        ]);
    }

    public function test_runs_every_three_hours_from_six_to_nine_pm(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'wisuda:sync-otomatis'));

        $this->assertNotNull($event);
        $this->assertSame(SyncOtomatis::JADWAL, $event->expression);
        $this->assertSame(['06.00', '09.00', '12.00', '15.00', '18.00', '21.00'], SyncOtomatis::status()['jam']);
    }

    public function test_dispatches_sync_for_configured_period_without_overwriting_photos(): void
    {
        Queue::fake();
        $this->acara(now()->addDays(3)->toDateString());
        $this->aktifkan();

        $this->artisan('wisuda:sync-otomatis')->expectsOutput('Dijalankan: Sync periode 20252 dimulai')->assertSuccessful();

        Queue::assertPushed(SyncSiakadJob::class, fn (SyncSiakadJob $job) => $job->periode === '20252'
            && str_starts_with($job->jobId, SyncOtomatis::AWALAN_JOB)
            && $job->options === ['download_photo' => true, 'overwrite_photo' => false, 'create_event' => true]);

        $terakhir = SyncOtomatis::status()['terakhir'];
        $this->assertTrue($terakhir['dijalankan']);
    }

    public function test_skips_when_disabled_on_graduation_day_or_while_another_sync_runs(): void
    {
        Queue::fake();

        // Belum diaktifkan.
        $this->artisan('wisuda:sync-otomatis')->expectsOutput('Dilewati: Sync otomatis dimatikan');

        // Hari pelaksanaan.
        $this->aktifkan();
        $acara = $this->acara(today()->toDateString());
        $this->artisan('wisuda:sync-otomatis')->expectsOutput('Dilewati: Hari pelaksanaan wisuda');
        $acara->update(['date' => now()->addDays(3)->toDateString()]);

        // Sync manual admin masih di antrean.
        DB::table('jobs')->insert([
            'queue' => 'default', 'payload' => json_encode(['displayName' => 'App\\Jobs\\SyncSiakadJob']),
            'attempts' => 0, 'available_at' => now()->timestamp, 'created_at' => now()->timestamp,
        ]);
        $this->artisan('wisuda:sync-otomatis')->expectsOutput('Dilewati: Sync atau pratinjau lain sedang berjalan');

        Queue::assertNothingPushed();
        $this->assertSame('Sync atau pratinjau lain sedang berjalan', SyncOtomatis::status()['terakhir']['pesan']);
    }

    public function test_job_records_result_of_automatic_sync_only(): void
    {
        Http::fake(['*' => Http::response([], 500)]);
        config(['services.siakad.url' => 'https://siakad.test', 'services.siakad.app_key' => 'a', 'services.siakad.secret_key' => 's', 'services.siakad.max_attempts' => 1, 'services.siakad.retry_delay_ms' => 0, 'services.siakad.job_max_attempts' => 1]);

        Cache::put(SyncSiakadJob::dataKey('manual-1'), []);
        SyncSiakadJob::dispatchSync('manual-1', '20252', ['download_photo' => false]);
        $this->assertNull(SyncOtomatis::status()['hasil']);

        Cache::put(SyncSiakadJob::dataKey('otomatis-1'), []);
        SyncSiakadJob::dispatchSync('otomatis-1', '20252', ['download_photo' => false]);
        $hasil = SyncOtomatis::status()['hasil'];
        $this->assertTrue($hasil['berhasil']);
        $this->assertSame('otomatis-1', $hasil['job_id']);
        $this->assertSame(0, $hasil['stats']['failed']);
    }

    public function test_admin_turns_automatic_sync_on_and_off(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Cache::put('siakad:periode:error', 'tidak tersedia di test', 60);

        $this->actingAs($admin)->put(route('admin.siakad-sync.otomatis'), ['aktif' => '1'])
            ->assertSessionHasErrors('periode_otomatis');
        $this->actingAs($admin)->put(route('admin.siakad-sync.otomatis'), ['aktif' => '1', 'periode_otomatis' => '2025'])
            ->assertSessionHasErrors('periode_otomatis');

        $this->actingAs($admin)->put(route('admin.siakad-sync.otomatis'), ['aktif' => '1', 'periode_otomatis' => '20252'])
            ->assertRedirect(route('admin.siakad-sync.index'))
            ->assertSessionHas('success', 'Sync otomatis aktif untuk periode 20252.');
        $this->assertTrue(SyncOtomatis::status()['aktif']);
        $this->assertSame('20252', SyncOtomatis::status()['periode']);

        $this->actingAs($admin)->get(route('admin.siakad-sync.index'))->assertOk()
            ->assertSee('Sync Otomatis')->assertSee('06.00, 09.00, 12.00, 15.00, 18.00, 21.00')->assertSee('value="20252"', false);

        // Dimatikan: periode tetap diingat untuk diaktifkan lagi nanti.
        $this->actingAs($admin)->put(route('admin.siakad-sync.otomatis'), [])
            ->assertSessionHas('success', 'Sync otomatis dimatikan.');
        $this->assertFalse(SyncOtomatis::status()['aktif']);
        $this->assertSame('20252', SyncOtomatis::status()['periode']);

        $scanner = User::factory()->create(['role' => 'scanner']);
        $this->assertContains($this->actingAs($scanner)->put(route('admin.siakad-sync.otomatis'), ['aktif' => '1', 'periode_otomatis' => '20252'])->status(), [302, 403]);
        $this->assertFalse(SyncOtomatis::status()['aktif']);
    }
}
