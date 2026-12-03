<?php

namespace Tests\Feature;

use App\Exports\MahasiswaExport;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class MahasiswaExportLinkTest extends TestCase
{
    use RefreshDatabase;

    private GraduationEvent $lama;
    private GraduationEvent $baru;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lama = $this->acara('Wisuda Lama');
        $this->baru = $this->acara('Wisuda Baru');
    }

    public function test_kolom_link_undangan_berisi_url_lengkap_tiket_acaranya(): void
    {
        $m = $this->mahasiswa('1001', $this->baru->id);
        $this->tiket($m, $this->lama, 'tok-lama');
        $this->tiket($m, $this->baru, 'tok-baru');
        $tanpaTiket = $this->mahasiswa('1002', $this->baru->id);

        $export = new MahasiswaExport(Mahasiswa::query());
        $baris = $export->collection()->keyBy(0);

        $this->assertSame('link_undangan', last($export->headings()));
        $this->assertSame(route('invitation.show', ['token' => 'tok-baru']), last($baris['1001']));
        $this->assertStringStartsWith('http', last($baris['1001']));
        $this->assertSame('', last($baris[$tanpaTiket->npm]));
    }

    public function test_filter_acara_memakai_tiket_acara_itu(): void
    {
        $m = $this->mahasiswa('1001', $this->baru->id);
        $this->tiket($m, $this->lama, 'tok-lama');
        $this->tiket($m, $this->baru, 'tok-baru');

        $baris = (new MahasiswaExport(Mahasiswa::query(), $this->lama->id))->collection()->first();

        $this->assertSame(route('invitation.show', ['token' => 'tok-lama']), last($baris));
    }

    public function test_tanpa_acara_memakai_tiket_terbaru(): void
    {
        $m = $this->mahasiswa('1001', null);
        $this->tiket($m, $this->lama, 'tok-lama');
        $this->tiket($m, $this->baru, 'tok-baru');

        $baris = (new MahasiswaExport(Mahasiswa::query()))->collection()->first();

        $this->assertSame(route('invitation.show', ['token' => 'tok-baru']), last($baris));
    }

    public function test_endpoint_ekspor_meneruskan_filter_acara(): void
    {
        $this->freezeTime();
        Excel::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.mahasiswa.export', ['graduation_event_id' => $this->lama->id]))->assertOk();

        Excel::assertDownloaded('Mahasiswa-' . now()->format('Y-m-d-His') . '.xlsx', function (MahasiswaExport $export) {
            return (fn () => $this->eventId)->call($export) === $this->lama->id;
        });
    }

    private function acara(string $nama): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $nama, 'date' => now()->toDateString(), 'time' => '08:00:00', 'location_name' => 'Aula',
            'location_address' => 'Bandung', 'is_active' => false, 'status' => 'upcoming',
        ]);
    }

    private function mahasiswa(string $npm, ?int $eventId): Mahasiswa
    {
        return Mahasiswa::create([
            'npm' => $npm, 'nama' => 'Wisudawan ' . $npm, 'program_studi' => 'Manajemen', 'ipk' => 3.5,
            'password' => 'rahasia', 'graduation_event_id' => $eventId,
        ]);
    }

    private function tiket(Mahasiswa $m, GraduationEvent $e, string $token): GraduationTicket
    {
        return GraduationTicket::create([
            'mahasiswa_id' => $m->id, 'graduation_event_id' => $e->id, 'magic_link_token' => $token,
            'qr_token_mahasiswa' => 'qr-' . $token, 'expires_at' => now()->addMonth(),
        ]);
    }
}
