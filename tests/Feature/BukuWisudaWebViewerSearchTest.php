<?php

namespace Tests\Feature;

use App\Livewire\BukuWisudaWebViewer;
use App\Models\BukuWisuda;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BukuWisudaWebViewerSearchTest extends TestCase
{
    use RefreshDatabase;

    private BukuWisuda $buku;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $event = GraduationEvent::create([
            'name' => 'Wisuda Test',
            'date' => now()->addDay()->toDateString(),
            'time' => '08:00:00',
            'location_name' => 'Aula Test',
            'location_address' => 'Jl. Test',
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->buku = BukuWisuda::create([
            'graduation_event_id' => $event->id,
            'status' => 'published',
            'filename' => 'buku-wisuda-test.pdf',
            'file_path' => 'buku-wisuda-test.pdf',
        ]);

        // `jenjang` is left unset on purpose: the column exists in production but
        // no migration in the repository creates it, and the viewer falls back to S1.
        $students = [
            ['npm' => '1111111111', 'nama' => 'Andi Pratama', 'program_studi' => 'Teknik Informatika'],
            ['npm' => '2222222222', 'nama' => 'Siti Rahma', 'program_studi' => 'Manajemen'],
        ];

        foreach ($students as $index => $data) {
            $mahasiswa = Mahasiswa::create($data + ['ipk' => 3.5]);

            GraduationTicket::create([
                'mahasiswa_id' => $mahasiswa->id,
                'graduation_event_id' => $event->id,
                'magic_link_token' => 'token-test-' . $index,
                'qr_token_mahasiswa' => '{}',
                'expires_at' => now()->addDay(),
            ]);
        }
    }

    public function test_search_by_name_highlights_matching_student(): void
    {
        Livewire::test(BukuWisudaWebViewer::class, ['slug' => $this->buku->slug])
            ->set('search', 'siti')
            ->assertSet('highlightedNpm', '2222222222')
            ->assertDispatched('scrollToStudent');
    }

    public function test_search_by_npm_highlights_matching_student(): void
    {
        Livewire::test(BukuWisudaWebViewer::class, ['slug' => $this->buku->slug])
            ->set('search', '11111')
            ->assertSet('highlightedNpm', '1111111111');
    }

    public function test_search_without_match_clears_highlight(): void
    {
        Livewire::test(BukuWisudaWebViewer::class, ['slug' => $this->buku->slug])
            ->set('search', 'siti')
            ->assertSet('highlightedNpm', '2222222222')
            ->set('search', 'tidak-ada-nama-ini')
            ->assertSet('highlightedNpm', '');
    }
}
