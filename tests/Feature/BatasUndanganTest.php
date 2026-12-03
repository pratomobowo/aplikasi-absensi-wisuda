<?php

namespace Tests\Feature;

use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use App\Services\QRCodeService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Di gedung, ratusan wisudawan dan keluarga membuka undangan dari WiFi yang sama
 * (satu IP publik). Batas akses harus per undangan, bukan hanya per IP.
 */
class BatasUndanganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // QR tidak relevan di sini; cukup data palsu supaya tes cepat.
        $this->partialMock(QRCodeService::class,fn ($mock) => $mock->shouldReceive('generateQRCode')->andReturn('data:image/png;base64,QR'));
    }

    public function test_empat_puluh_orang_di_wifi_yang_sama_bisa_membuka_undangannya(): void
    {
        $tiket = $this->buatTiket(40);

        foreach ($tiket as $t) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
                ->get(route('invitation.show', $t->magic_link_token))
                ->assertOk();
        }
    }

    public function test_satu_undangan_dibuka_berulang_kali_tetap_dibatasi(): void
    {
        $token = $this->buatTiket(1)->first()->magic_link_token;

        for ($i = 0; $i < 30; $i++) {
            $this->get(route('invitation.show', $token))->assertOk();
        }

        $this->get(route('invitation.show', $token))->assertStatus(429);
    }

    private function buatTiket(int $jumlah): Collection
    {
        $acara = GraduationEvent::create([
            'name' => 'Wisuda Uji', 'date' => now()->toDateString(), 'time' => '08:00:00',
            'location_name' => 'Gedung', 'location_address' => 'Bandung',
            'is_active' => true, 'status' => 'active',
        ]);

        return collect(range(1, $jumlah))->map(function (int $i) use ($acara): GraduationTicket {
            $mahasiswa = Mahasiswa::create([
                'npm' => '21152230' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'nama' => "Wisudawan {$i}",
                'program_studi' => 'Manajemen', 'ipk' => 3.5, 'password' => 'rahasia', 'graduation_event_id' => $acara->id,
            ]);

            return app(TicketService::class)->createTicket($mahasiswa, $acara);
        });
    }
}
