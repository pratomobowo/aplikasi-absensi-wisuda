<?php

namespace Tests\Feature;

use App\Livewire\Admin\KontenAcara;
use App\Models\GraduationEvent;
use App\Models\LayoutWisuda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class KontenPublikAcaraTest extends TestCase
{
    use RefreshDatabase;

    private const DRIVE = 'https://drive.google.com/file/d/1pk6rar3ifQ3Wvm8656RZILGwqjIZOMMp/view?usp=sharing';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_alur_wisuda_menampilkan_susunan_acara_publik_dengan_nomor_berlanjut(): void
    {
        $this->acara('Wisuda Lama', now()->subMonth(), [
            ['judul' => 'Bagian Lama', 'langkah' => [['judul' => 'Langkah Lama']]],
        ]);
        $this->acara('Wisuda XXIII Gelombang II', now()->addDays(5), [
            ['judul' => 'Pembukaan', 'langkah' => [
                ['waktu' => '06.30–07.20', 'judul' => 'Persiapan', 'keterangan' => 'Wisudawan memasuki area acara'],
                ['judul' => 'Pembukaan MC'],
            ]],
            ['judul' => 'Prosesi', 'langkah' => [
                ['judul' => 'Penganugerahan Gelar', 'sorotan' => true],
                ['judul' => '   '],
            ]],
            ['judul' => 'Bagian Kosong', 'langkah' => []],
        ], rundown: 'https://drive.google.com/file/d/rundown123456/view');

        $this->get('/alur-wisuda')
            ->assertOk()
            ->assertSee('Wisuda XXIII Gelombang II')
            ->assertSeeInOrder(['Pembukaan', '06.30–07.20 WIB', 'Persiapan', 'Wisudawan memasuki area acara', 'Pembukaan MC', 'Prosesi', 'Penganugerahan Gelar', 'Momen utama'])
            ->assertSee('<ol start="3"', false)
            ->assertSee('https://drive.google.com/file/d/rundown123456/view', false)
            ->assertDontSee('Bagian Kosong')
            ->assertDontSee('Langkah Lama')
            ->assertDontSee('XXIII</span>', false);
    }

    public function test_alur_wisuda_tanpa_susunan_atau_tanpa_acara(): void
    {
        $this->get('/alur-wisuda')->assertOk()
            ->assertSee('Susunan acara belum diumumkan')
            ->assertSee('Belum ada jadwal wisuda berikutnya.');

        $this->acara('Wisuda Desember', now()->addDays(3));

        $this->get('/alur-wisuda')->assertOk()
            ->assertSee('Panitia belum menerbitkan susunan acara Wisuda Desember.')
            ->assertDontSee('Rundown lengkap');
    }

    public function test_layout_wisuda_hanya_menampilkan_pdf_milik_acara_publik(): void
    {
        $lama = $this->acara('Wisuda Mei', now()->subMonths(6));
        $baru = $this->acara('Wisuda Desember', now()->addDays(10));
        LayoutWisuda::create(['graduation_event_id' => $lama->id, 'title' => 'Layout Mei', 'filename' => 'mei.pdf', 'original_filename' => 'mei.pdf', 'file_size' => 10]);

        $this->get('/layout-wisuda')->assertOk()
            ->assertSee('Layout belum tersedia')
            ->assertSee('Layout untuk Wisuda Desember belum diunggah panitia.')
            ->assertSee('<body class="bg-white', false)
            ->assertDontSee('Layout Mei')
            ->assertDontSee('mei.pdf');

        LayoutWisuda::create(['graduation_event_id' => $baru->id, 'title' => 'Layout Desember', 'filename' => 'des.pdf', 'original_filename' => 'des.pdf', 'file_size' => 10]);

        $this->get('/layout-wisuda')->assertOk()
            ->assertSee('Layout Desember')
            ->assertSee('<title>Layout Wisuda - E-Wisuda Universitas Sangga Buana YPKP</title>', false)
            ->assertSee('storage/layout-wisuda/des.pdf', false)
            ->assertSee('flipbook-container', false)
            ->assertSee('Unduh PDF')
            ->assertDontSee('Layout belum tersedia');
    }

    public function test_url_lama_help_desk_dialihkan_ke_layout_wisuda(): void
    {
        $this->get('/help-desk')->assertStatus(301)->assertRedirect('/layout-wisuda');
    }

    public function test_halaman_depan_mengambil_rundown_dan_video_dari_acara(): void
    {
        $acara = $this->acara('Wisuda Desember', now()->addDays(10));

        $this->get('/')->assertOk()
            ->assertDontSee('Rundown acara')
            ->assertDontSee('Tata cara dan dress code');

        $acara->update(['rundown_url' => 'https://example.org/rundown', 'video_dresscode_url' => self::DRIVE]);

        $this->get('/')->assertOk()
            ->assertSee('https://example.org/rundown', false)
            ->assertSee('Tata cara dan dress code')
            ->assertSee('https://drive.google.com/file/d/1pk6rar3ifQ3Wvm8656RZILGwqjIZOMMp/preview', false)
            ->assertSee('Buka video di Google Drive');
    }

    public function test_membaca_tautan_video(): void
    {
        $this->assertSame('drive', GraduationEvent::bacaVideo(self::DRIVE)['jenis']);
        $this->assertSame(
            'https://drive.google.com/file/d/abcdefghijk12/preview',
            GraduationEvent::bacaVideo('https://drive.google.com/open?id=abcdefghijk12')['embed'],
        );
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1',
            GraduationEvent::bacaVideo('https://youtu.be/dQw4w9WgXcQ')['embed'],
        );
        $this->assertSame('youtube', GraduationEvent::bacaVideo('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10')['jenis']);
        $this->assertNull(GraduationEvent::bacaVideo('https://example.org/video.mp4'));
        $this->assertNull(GraduationEvent::bacaVideo('https://drive.google.com/drive/folders'));
        $this->assertNull(GraduationEvent::bacaVideo(null));
    }

    public function test_admin_menyimpan_konten_acara_dan_acara_baru_mulai_dari_salinan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $lama = $this->acara('Wisuda Mei', now()->subMonths(6), [
            ['judul' => 'Pembukaan', 'langkah' => [['judul' => 'Persiapan', 'keterangan' => 'Masuk area']]],
        ]);
        $baru = $this->acara('Wisuda Desember', now()->addDays(10));

        $this->actingAs($admin)->get(route('admin.graduation-events.konten', $baru))
            ->assertOk()
            ->assertSee('Konten publik')
            ->assertSee('disalin dari', false)
            ->assertSee('Wisuda Mei');

        Livewire::actingAs($admin)->test(KontenAcara::class, ['eventId' => $baru->id])
            ->assertSet('disalinDari', 'Wisuda Mei')
            ->assertSet('susunan.0.langkah.0.judul', 'Persiapan')
            ->call('tambahLangkah', 0)
            ->call('simpan')
            ->assertHasErrors(['susunan.0.langkah.1.judul'])
            ->set('susunan.0.langkah.1.judul', 'Pembukaan MC')
            ->set('susunan.0.langkah.1.sorotan', true)
            ->set('susunan.0.langkah.1.waktu', ' 07.20–07.25 ')
            ->call('geserLangkah', 0, 1, -1)
            ->set('videoUrl', 'https://example.org/video.mp4')
            ->call('simpan')
            ->assertHasErrors(['videoUrl'])
            ->set('videoUrl', self::DRIVE)
            ->set('rundownUrl', 'https://example.org/rundown')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSet('disalinDari', null);

        $baru->refresh();
        $this->assertSame(['Pembukaan MC', 'Persiapan'], array_column($baru->susunan()[0]['langkah'], 'judul'));
        $this->assertTrue($baru->susunan()[0]['langkah'][0]['sorotan']);
        $this->assertSame('07.20–07.25', $baru->susunan()[0]['langkah'][0]['waktu']);
        $this->assertNull($baru->susunan()[0]['langkah'][1]['waktu']);
        $this->assertSame(self::DRIVE, $baru->video_dresscode_url);
        $this->assertSame('https://example.org/rundown', $baru->rundown_url);
        $this->assertCount(1, $lama->fresh()->susunan()[0]['langkah']);
    }

    public function test_bukan_admin_tidak_bisa_membuka_konten_acara(): void
    {
        $petugas = User::factory()->create(['role' => 'scanner']);
        $acara = $this->acara('Wisuda Desember', now()->addDays(10));

        $this->actingAs($petugas)->get(route('admin.graduation-events.konten', $acara))->assertForbidden();
        Livewire::actingAs($petugas)->test(KontenAcara::class, ['eventId' => $acara->id])->assertForbidden();
    }

    public function test_admin_mengunggah_layout_per_acara(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $mei = $this->acara('Wisuda Mei', now()->subMonths(6));
        $des = $this->acara('Wisuda Desember', now()->addDays(10));

        $this->actingAs($admin)->get(route('admin.layout-wisuda.index'))
            ->assertOk()
            ->assertSee('Wisuda Desember belum punya layout.');

        $this->actingAs($admin)->post(route('admin.layout-wisuda.store'), [
            'graduation_event_id' => $des->id,
            'berkas' => UploadedFile::fake()->create('denah.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('admin.layout-wisuda.index', ['acara' => $des->id]));

        $layout = $des->fresh()->layoutWisuda;
        $this->assertSame('Layout Wisuda Desember', $layout->title);
        Storage::disk('public')->assertExists('layout-wisuda/'.$layout->filename);
        $this->assertNull($mei->fresh()->layoutWisuda);

        // Mengganti berkas acara yang sama tidak menambah baris dan membuang berkas lama.
        $this->actingAs($admin)->post(route('admin.layout-wisuda.store'), [
            'graduation_event_id' => $des->id,
            'title' => 'Denah Harris',
            'berkas' => UploadedFile::fake()->create('denah-2.pdf', 20, 'application/pdf'),
        ]);
        $this->assertSame(1, LayoutWisuda::count());
        $this->assertSame('Denah Harris', $des->fresh()->layoutWisuda->title);

        $this->actingAs($admin)->post(route('admin.layout-wisuda.store'), [
            'berkas' => UploadedFile::fake()->create('denah.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors('graduation_event_id');
    }

    public function test_layout_berupa_gambar_tampil_sebagai_gambar(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $des = $this->acara('Wisuda Desember', now()->addDays(10));

        $this->actingAs($admin)->post(route('admin.layout-wisuda.store'), [
            'graduation_event_id' => $des->id,
            'berkas' => UploadedFile::fake()->create('denah.jpg', 20, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        $layout = $des->fresh()->layoutWisuda;
        $this->assertStringEndsWith('.jpg', $layout->filename);
        $this->assertTrue($layout->isGambar());
        Storage::disk('public')->assertExists('layout-wisuda/'.$layout->filename);

        $this->actingAs($admin)->get(route('admin.layout-wisuda.index', ['acara' => $des->id]))
            ->assertOk()->assertSee('Lihat gambar');

        auth()->logout();
        $this->get('/layout-wisuda')->assertOk()
            ->assertSee('<img src="'.$layout->url.'"', false)
            ->assertSee('Unduh gambar')
            ->assertDontSee('flipbook-container')
            ->assertDontSee('dflip.min.js');

        $this->actingAs($admin)->post(route('admin.layout-wisuda.store'), [
            'graduation_event_id' => $des->id,
            'berkas' => UploadedFile::fake()->create('denah.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertSessionHasErrors('berkas');
    }

    public function test_url_maps_tersimpan_saat_acara_diperbarui(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $acara = $this->acara('Wisuda Desember', now()->addDays(10));

        $this->actingAs($admin)->put(route('admin.graduation-events.update', $acara), [
            'name' => 'Wisuda Desember',
            'date' => $acara->date->toDateString(),
            'time' => '08:00',
            'location_name' => 'Harris Hotel',
            'location_address' => 'Bandung',
            'maps_url' => 'https://maps.app.goo.gl/contoh',
            'status' => 'upcoming',
        ])->assertSessionHasNoErrors();

        $this->assertSame('https://maps.app.goo.gl/contoh', $acara->fresh()->maps_url);
    }

    private function acara(string $nama, $tanggal, ?array $susunan = null, ?string $rundown = null): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $nama, 'date' => $tanggal->toDateString(), 'time' => '08:00:00',
            'location_name' => 'Harris Hotel', 'location_address' => 'Bandung',
            'is_active' => false, 'status' => $tanggal->isPast() ? 'completed' : 'upcoming',
            'susunan_acara' => $susunan, 'rundown_url' => $rundown,
        ]);
    }
}
