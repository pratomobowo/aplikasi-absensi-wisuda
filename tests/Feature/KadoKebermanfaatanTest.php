<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProgramDonasiForm;
use App\Livewire\KadoKebermanfaatan;
use App\Models\Donasi;
use App\Models\PaketDonasi;
use App\Models\Pengaturan;
use App\Models\ProgramDonasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Kado kebermanfaatan: ajakan donasi di beranda, kirim bukti transfer, dan verifikasi admin.
 */
class KadoKebermanfaatanTest extends TestCase
{
    use RefreshDatabase;

    private ProgramDonasi $program;
    private PaketDonasi $mangga;
    private PaketDonasi $durian;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        RateLimiter::clear('kado-kebermanfaatan:127.0.0.1');

        $this->program = ProgramDonasi::create(['kategori' => 'Lingkungan', 'nama' => 'Penanaman Pohon', 'deskripsi' => 'Bibit untuk kebun kampus.', 'urutan' => 1]);
        $this->mangga = $this->program->paket()->create(['nama' => 'Bibit mangga', 'harga' => 45000, 'urutan' => 0]);
        $this->durian = $this->program->paket()->create(['nama' => 'Bibit durian', 'harga' => 60000, 'urutan' => 1]);
    }

    public function test_beranda_tidak_menampilkan_ajakan_sebelum_diaktifkan(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Kado kebermanfaatan');

        // Aktif tetapi rekening belum lengkap: tetap tidak tampil.
        Pengaturan::simpan(['donasi_aktif' => '1']);
        $this->get('/')->assertOk()->assertDontSee('Kado kebermanfaatan');
    }

    public function test_beranda_menampilkan_program_setelah_diaktifkan(): void
    {
        $this->bukaDonasi();
        ProgramDonasi::create(['kategori' => 'Pendidikan', 'nama' => 'Program tanpa paket']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Kado kebermanfaatan')
            ->assertSee('Penanaman Pohon')
            ->assertDontSee('Program tanpa paket');
    }

    public function test_kirim_kado_menyimpan_donasi_dengan_nominal_dari_server(): void
    {
        $this->bukaDonasi();

        $komponen = Livewire::test(KadoKebermanfaatan::class)
            ->call('mulai', $this->program->id)
            ->assertDispatched('kado-dibuka')
            ->call('ubahJumlah', $this->mangga->id, 1)
            ->call('ubahJumlah', $this->mangga->id, 1)
            ->call('ubahJumlah', $this->durian->id, 1)
            ->call('keData')
            ->assertSet('langkah', 2)
            ->set('nama', 'Ibu Sari')
            ->set('email', 'sari@contoh.test')
            ->set('ucapan', 'Selamat untuk para wisudawan!')
            ->call('kePembayaran')
            ->assertSet('langkah', 3)
            ->assertSee('1234 5678 90');

        $kodeUnik = $komponen->get('kodeUnik');
        $this->assertGreaterThanOrEqual(101, $kodeUnik);
        $this->assertLessThanOrEqual(999, $kodeUnik);

        $komponen->set('bukti', UploadedFile::fake()->image('bukti.jpg'))
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertSet('langkah', 4);

        $donasi = Donasi::with('item')->sole();
        $this->assertSame(150000, $donasi->subtotal);
        $this->assertSame(150000 + $kodeUnik, $donasi->total);
        $this->assertSame(Donasi::MENUNGGU, $donasi->status);
        $this->assertCount(2, $donasi->item);
        $this->assertSame(2, $donasi->item->firstWhere('nama_paket', 'Bibit mangga')->jumlah);
        Storage::disk('local')->assertExists($donasi->bukti_path);
        $komponen->assertSee($donasi->kode);
    }

    public function test_kode_unik_tidak_bisa_diubah_dari_browser(): void
    {
        $this->bukaDonasi();

        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

        Livewire::test(KadoKebermanfaatan::class)
            ->call('mulai', $this->program->id)
            ->set('kodeUnik', 0);
    }

    public function test_paket_dari_program_lain_dan_jumlah_aneh_diabaikan(): void
    {
        $this->bukaDonasi();
        $lain = ProgramDonasi::create(['kategori' => 'Pendidikan', 'nama' => 'Beasiswa']);
        $paketLain = $lain->paket()->create(['nama' => 'Satu semester', 'harga' => 5000000]);

        Livewire::test(KadoKebermanfaatan::class)
            ->call('mulai', $this->program->id)
            ->set('jumlah', [$paketLain->id => 3, $this->mangga->id => -5])
            ->call('keData')
            ->assertHasErrors('jumlah')
            ->assertSet('langkah', 1);
    }

    public function test_bukti_transfer_wajib_dan_dibatasi_jenisnya(): void
    {
        $this->bukaDonasi();

        $komponen = Livewire::test(KadoKebermanfaatan::class)
            ->call('mulai', $this->program->id)
            ->call('ubahJumlah', $this->mangga->id, 1)
            ->call('keData')
            ->set('nama', 'Pak Budi')
            ->call('kePembayaran');

        $komponen->call('kirim')->assertHasErrors(['bukti' => 'required']);
        $komponen->set('bukti', UploadedFile::fake()->create('bukti.exe', 10, 'application/octet-stream'))
            ->call('kirim')->assertHasErrors('bukti');

        $this->assertSame(0, Donasi::count());
    }

    public function test_admin_menerima_donasi_lalu_terkumpul_dan_ucapan_tampil(): void
    {
        $this->bukaDonasi();
        $admin = User::factory()->create(['role' => 'admin']);
        $donasi = $this->donasi(['ucapan' => 'Semoga ilmunya bermanfaat.', 'tampilkan_nama' => false]);

        $this->get('/')->assertDontSee('Semoga ilmunya bermanfaat.');

        $this->actingAs($admin)
            ->post(route('admin.donasi.status', $donasi), ['status' => Donasi::DITERIMA])
            ->assertRedirect(route('admin.donasi.show', $donasi));

        $donasi->refresh();
        $this->assertSame(Donasi::DITERIMA, $donasi->status);
        $this->assertSame($admin->id, $donasi->diverifikasi_oleh);

        $this->get('/')
            ->assertSee('Semoga ilmunya bermanfaat.')
            ->assertSee('Donatur anonim')
            ->assertDontSee('Ibu Sari')
            ->assertSee(Donasi::rupiah($donasi->total));
    }

    public function test_tolak_donasi_wajib_menulis_alasan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $donasi = $this->donasi();

        $this->actingAs($admin)
            ->post(route('admin.donasi.status', $donasi), ['status' => Donasi::DITOLAK])
            ->assertSessionHasErrors('catatan_admin');

        $this->actingAs($admin)
            ->post(route('admin.donasi.status', $donasi), ['status' => Donasi::DITOLAK, 'catatan_admin' => 'Transfer tidak ditemukan.'])
            ->assertRedirect();

        $this->assertSame(Donasi::DITOLAK, $donasi->fresh()->status);
    }

    public function test_bukti_transfer_hanya_untuk_admin(): void
    {
        $donasi = $this->donasi();
        Storage::disk('local')->put($donasi->bukti_path, 'isi-bukti');

        $this->get(route('admin.donasi.bukti', $donasi))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create(['role' => 'scanner']))
            ->get(route('admin.donasi.bukti', $donasi))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.donasi.bukti', $donasi))->assertOk();
    }

    public function test_halaman_admin_donasi_dan_program_terbuka(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $donasi = $this->donasi();

        $this->actingAs($admin)->get(route('admin.donasi.index'))->assertOk()->assertSee($donasi->kode);
        $this->actingAs($admin)->get(route('admin.donasi.show', $donasi))->assertOk()->assertSee(Donasi::rupiah($donasi->total));
        $this->actingAs($admin)->get(route('admin.program-donasi.index'))->assertOk()->assertSee('Penanaman Pohon');
        $this->actingAs($admin)->get(route('admin.program-donasi.edit', $this->program))->assertOk()->assertSee('Bibit durian');
    }

    public function test_pengaturan_aktif_mewajibkan_rekening_lengkap(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->put(route('admin.program-donasi.pengaturan'), ['donasi_aktif' => '1', 'donasi_bank' => 'Bank BJB'])
            ->assertSessionHasErrors(['donasi_rekening', 'donasi_atas_nama']);
        $this->assertFalse(Donasi::dibuka());

        $this->actingAs($admin)
            ->put(route('admin.program-donasi.pengaturan'), ['donasi_aktif' => '1', 'donasi_bank' => 'Bank BJB', 'donasi_rekening' => '0012 3456 789', 'donasi_atas_nama' => 'Yayasan Contoh'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Donasi::dibuka());
    }

    public function test_admin_menyimpan_program_dan_paket(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(ProgramDonasiForm::class, ['programId' => $this->program->id])
            ->set('nama', 'Penanaman Pohon Kampus')
            ->set('paket.1.harga', 65000)
            ->call('hapusPaket', 0)
            ->call('tambahPaket')
            ->set('paket.1.nama', 'Bibit alpukat')
            ->set('paket.1.harga', 52000)
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.program-donasi.index'));

        $paket = $this->program->fresh()->paket;
        $this->assertSame('Penanaman Pohon Kampus', $this->program->fresh()->nama);
        $this->assertSame(['Bibit durian', 'Bibit alpukat'], $paket->pluck('nama')->all());
        $this->assertSame([65000, 52000], $paket->pluck('harga')->all());
    }

    public function test_program_donasi_form_hanya_untuk_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'scanner']));

        Livewire::test(ProgramDonasiForm::class)->assertForbidden();
    }

    private function bukaDonasi(): void
    {
        Pengaturan::simpan([
            'donasi_aktif' => '1',
            'donasi_bank' => 'Bank Contoh',
            'donasi_rekening' => '1234 5678 90',
            'donasi_atas_nama' => 'Yayasan Contoh',
        ]);
    }

    private function donasi(array $ubah = []): Donasi
    {
        $donasi = Donasi::create($ubah + [
            'kode' => Donasi::kodeBaru(),
            'program_donasi_id' => $this->program->id,
            'nama' => 'Ibu Sari',
            'subtotal' => 45000,
            'kode_unik' => 321,
            'total' => 45321,
            'bukti_path' => 'donasi-bukti/contoh.jpg',
            'status' => Donasi::MENUNGGU,
        ]);
        $donasi->item()->create(['paket_donasi_id' => $this->mangga->id, 'nama_paket' => 'Bibit mangga', 'harga' => 45000, 'jumlah' => 1, 'subtotal' => 45000]);

        return $donasi;
    }
}
