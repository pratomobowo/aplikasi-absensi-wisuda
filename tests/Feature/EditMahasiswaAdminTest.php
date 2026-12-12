<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditMahasiswaAdminTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswa(string $npm): Mahasiswa
    {
        return Mahasiswa::create(['npm' => $npm, 'nama' => 'Wisudawan '.$npm, 'program_studi' => 'Manajemen', 'fakultas' => 'Ekonomi', 'ipk' => 3.2, 'password' => 'rahasia']);
    }

    private function data(string $npm, array $lain = []): array
    {
        return ['npm' => $npm, 'nama' => 'Nama Baru', 'program_studi' => 'Manajemen', 'fakultas' => 'Ekonomi', 'ipk' => '3.50'] + $lain;
    }

    public function test_admin_menyimpan_edit_mahasiswa_dengan_npm_yang_sama(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $m = $this->mahasiswa('2115223001');

        $this->actingAs($admin)->put(route('admin.mahasiswa.update', $m), $this->data('2115223001'))
            ->assertRedirect(route('admin.mahasiswa.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $m->fresh()->nama);
    }

    public function test_edit_menerima_data_dari_siakad_dan_menyimpan_kursi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $m = Mahasiswa::create(['npm' => '3112211143', 'nama' => 'Lama', 'program_studi' => 'Ilmu Komunikasi', 'fakultas' => null, 'ipk' => 3.8, 'yudisium' => 'Dengan Pujian', 'password' => 'rahasia']);

        $this->actingAs($admin)->put(route('admin.mahasiswa.update', $m), [
            'npm' => '3112211143', 'nama' => "Nur'aini Al-Fatih", 'program_studi' => 'Ilmu Komunikasi', 'ipk' => '3.80',
            'yudisium' => 'Dengan Pujian', 'nomor_kursi' => 'IK103', 'judul_skripsi' => 'Judul baru', 'password' => '',
        ])->assertRedirect(route('admin.mahasiswa.index'))->assertSessionHasNoErrors();

        $m->refresh();
        $this->assertSame("Nur'aini Al-Fatih", $m->nama);
        $this->assertSame('IK103', $m->nomor_kursi);
        $this->assertSame('Judul baru', $m->judul_skripsi);
        $this->assertNull($m->fakultas);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('rahasia', $m->password));

        $this->actingAs($admin)->put(route('admin.mahasiswa.update', $m), $this->data('3112211143', ['password' => 'baru123']))->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('baru123', $m->fresh()->password));

        $this->actingAs($admin)->put(route('admin.mahasiswa.update', $m), $this->data('3112211143', ['yudisium' => 'Istimewa']))->assertSessionHasErrors('yudisium');
    }

    public function test_foto_bukan_gambar_ditolak(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $m = $this->mahasiswa('2115223001');

        $this->actingAs($admin)->put(route('admin.mahasiswa.update', $m), $this->data('2115223001', [
            'foto_wisuda' => \Illuminate\Http\UploadedFile::fake()->createWithContent('foto.php', '<?php echo 1;'),
        ]))->assertSessionHasErrors('foto_wisuda');

        $this->assertSame([], \Illuminate\Support\Facades\Storage::disk('public')->allFiles());
    }

    public function test_admin_menambah_mahasiswa_dengan_pujian_tanpa_fakultas_dan_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.mahasiswa.store'), [
            'npm' => '3112211094', 'nama' => 'Dwi Kurniawan', 'program_studi' => 'Ilmu Komunikasi', 'ipk' => '3.70', 'yudisium' => 'Dengan Pujian',
        ])->assertSessionHasNoErrors();

        $m = Mahasiswa::where('npm', '3112211094')->first();
        $this->assertSame('Dengan Pujian', $m->yudisium);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('3112211094', $m->password));
    }

    public function test_npm_milik_mahasiswa_lain_ditolak(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->mahasiswa('2115223001');
        $m = $this->mahasiswa('2115223002');

        $this->actingAs($admin)->from(route('admin.mahasiswa.edit', $m))
            ->put(route('admin.mahasiswa.update', $m), $this->data('2115223001'))
            ->assertRedirect(route('admin.mahasiswa.edit', $m))
            ->assertSessionHasErrors('npm');

        $this->assertSame('2115223002', $m->fresh()->npm);
    }
}
