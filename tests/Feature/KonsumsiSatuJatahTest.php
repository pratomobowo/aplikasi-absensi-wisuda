<?php

namespace Tests\Feature;

use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\LaporanAcaraService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Wisuda tanpa jatah konsumsi pagi: panel admin, dashboard, dan laporan menampilkan satu jatah.
 */
class KonsumsiSatuJatahTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private GraduationEvent $acara;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scanner.konsumsi_pagi' => false]);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->acara = GraduationEvent::create([
            'name' => 'Wisuda XXIII Gelombang II', 'date' => now()->toDateString(), 'time' => '08:00:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung', 'is_active' => true, 'status' => 'active',
        ]);
    }

    public function test_tandai_manual_di_panel_mencatat_satu_jatah_lalu_bisa_dibatalkan(): void
    {
        $tiket = $this->buatTiket('2113221007', 'Nurjanah Asyari');

        $this->actingAs($this->admin)->get(route('admin.konsumsi.index'))->assertOk()
            ->assertSee('Tandai sudah ambil')->assertDontSee('Tandai Pagi');

        $this->actingAs($this->admin)->post(route('admin.konsumsi.toggle', $tiket))->assertRedirect();
        $tiket->refresh();
        $this->assertNull($tiket->konsumsi_pagi_at);
        $this->assertNotNull($tiket->konsumsi_siang_at);

        $this->actingAs($this->admin)->post(route('admin.konsumsi.toggle', $tiket));
        $this->assertNull($tiket->fresh()->konsumsi_siang_at);

        $this->actingAs($this->admin)->post(route('admin.konsumsi.bulk-mark-received'), ['ids' => [$tiket->id]]);
        $this->assertNotNull($tiket->fresh()->konsumsi_siang_at);
        $this->assertNull($tiket->fresh()->konsumsi_pagi_at);
    }

    public function test_dashboard_dan_laporan_menampilkan_satu_jatah(): void
    {
        $tiket = $this->buatTiket('2113221007', 'Nurjanah Asyari');
        $this->buatTiket('1111221072', 'Fitria Nur Fazri');
        $tiket->update(['konsumsi_siang_at' => now()]);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Konsumsi diambil')->assertDontSee('Konsumsi pagi');

        $r = app(LaporanAcaraService::class)->ringkasan($this->acara);
        $this->assertFalse($r['konsumsi']['ada_pagi']);
        $this->assertSame(1, $r['konsumsi']['siang']);
        $this->assertSame(1, $r['konsumsi']['belum_siang']);

        // Acara lama yang punya data pagi tetap menampilkan pagi.
        $tiket->update(['konsumsi_pagi_at' => now()]);
        $this->assertTrue(app(LaporanAcaraService::class)->ringkasan($this->acara)['konsumsi']['ada_pagi']);
    }

    private function buatTiket(string $npm, string $nama): GraduationTicket
    {
        $m = Mahasiswa::create([
            'npm' => $npm, 'nama' => $nama, 'program_studi' => 'Teknik Informatika', 'ipk' => 3.5,
            'password' => 'rahasia', 'graduation_event_id' => $this->acara->id,
        ]);

        return app(TicketService::class)->createTicket($m, $this->acara);
    }
}
