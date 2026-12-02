<?php

namespace Tests\Unit;

use App\Services\SiakadMapper;
use PHPUnit\Framework\TestCase;

class SiakadMapperTest extends TestCase
{
    public function test_clean_decodes_entities_and_strips_tags(): void
    {
        $this->assertSame('Harris Hotel & Conventions', SiakadMapper::clean(' Harris Hotel &amp;  Conventions '));
        $this->assertSame('Judul miring', SiakadMapper::clean('<p>Judul <i>miring</i></p>'));
        $this->assertNull(SiakadMapper::clean('   '));
        $this->assertNull(SiakadMapper::clean(null));
    }

    public function test_text_treats_placeholder_dashes_as_missing(): void
    {
        $this->assertNull(SiakadMapper::text('-'));
        $this->assertNull(SiakadMapper::text(' -- '));
        $this->assertSame('Pujian', SiakadMapper::text('Pujian'));
        $this->assertNull(SiakadMapper::wisudawan(['nim' => '1', 'nama_predikat' => '-'])['predikat']);
        $this->assertSame([], SiakadMapper::pembimbing('1. -'));
    }

    public function test_prodi_name_drops_the_level_prefix_only(): void
    {
        $this->assertSame('Manajemen', SiakadMapper::prodiName('S2-Manajemen'));
        $this->assertSame('Akuntansi', SiakadMapper::prodiName('D3 - Akuntansi'));
        $this->assertSame('Teknik Informatika', SiakadMapper::prodiName('Teknik Informatika'));
        $this->assertSame('Sistem Informasi', SiakadMapper::prodiName('Sistem Informasi'));
    }

    public function test_pembimbing_is_split_and_stripped_of_numbering_and_nip(): void
    {
        $this->assertSame(
            ['Dr. Budi Santoso, S.E., M.M.', 'Siti Aminah, S.T., M.T.'],
            SiakadMapper::pembimbing('1. 432200113 - Dr. Budi Santoso, S.E., M.M. | 2. 432200191 - Siti Aminah, S.T., M.T.')
        );
        $this->assertSame(['Dr. Budi Santoso'], SiakadMapper::pembimbing('Dr. Budi Santoso'));
        $this->assertSame(['A', 'B'], SiakadMapper::pembimbing("1. A<br>2. B"));
        $this->assertSame([], SiakadMapper::pembimbing(null));
    }

    public function test_date_phone_and_email_reject_garbage(): void
    {
        $this->assertSame('2026-12-13', SiakadMapper::date('2026-12-13 00:00:00'));
        $this->assertNull(SiakadMapper::date('0000-00-00'));
        $this->assertNull(SiakadMapper::date('13/12/2026'));

        $this->assertSame('+6281234567890', SiakadMapper::phone('+62 812-3456-7890'));
        $this->assertNull(SiakadMapper::phone('-'));
        $this->assertSame(20, strlen(SiakadMapper::phone(str_repeat('8', 30))));

        $this->assertSame('budi@example.com', SiakadMapper::email(' Budi@Example.com '));
        $this->assertNull(SiakadMapper::email('bukan-email'));
    }

    public function test_wisudawan_merges_all_four_sources(): void
    {
        $row = SiakadMapper::wisudawan(
            [
                'nim' => 'A1011900001', 'nama' => 'BUDI SANTOSO', 'id_program_studi' => '61101',
                'program_studi' => 'S2-Manajemen', 'id_jenjang' => 'S2', 'ipk_lulusan' => '3.756',
                'sks_total' => '44', 'nama_predikat' => 'Pujian', 'tanggal_sk_yudisium' => '2026-10-01',
                'tanggal_keluar' => '2026-09-15', 'is_setuju_ikut_wisuda' => '1',
                'id_periode_wisuda' => '20252', 'nama_wisuda' => 'Wisuda ke-23 Gelombang 2',
                'tanggal_wisuda' => '2026-12-13', 'waktu_mulai_wisuda' => '08:00:00',
                'lokasi_wisuda' => 'Harris Hotel &amp; Conventions',
            ],
            ['judul' => 'Pengaruh X &amp; Y', 'dosen_pembimbing' => '1. 111 - Dr. A | 2. 222 - Dr. B'],
            ['email' => '', 'email_kampus' => 'budi@kampus.ac.id', 'hp' => '0812 3456', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '1998-01-02'],
            ['nama_program_studi' => 'S2-Manajemen', 'nama_fakultas' => 'Sekolah Pascasarjana', 'gelar' => 'M.M.', 'id_jenjang' => 'S2']
        );

        $this->assertSame('A1011900001', $row['nim']);
        $this->assertSame('Manajemen', $row['program_studi']);
        $this->assertSame('S2', $row['jenjang']);
        $this->assertSame('Sekolah Pascasarjana', $row['fakultas']);
        $this->assertSame(3.76, $row['ipk']);
        $this->assertSame('2026-10-01', $row['tanggal_kelulusan']);
        $this->assertSame('Pengaruh X & Y', $row['judul_skripsi']);
        $this->assertSame('Dr. A', $row['pembimbing_1']);
        $this->assertSame('Dr. B', $row['pembimbing_2']);
        $this->assertSame('budi@kampus.ac.id', $row['email']);
        $this->assertSame('08123456', $row['phone']);
        $this->assertSame('1998-01-02', $row['tanggal_lahir']);
        $this->assertTrue($row['ikut_wisuda']);
        $this->assertSame([
            'periode' => '20252', 'nama' => 'Wisuda XXIII Gelombang II', 'tanggal' => '2026-12-13',
            'waktu' => '08:00:00', 'lokasi' => 'Harris Hotel & Conventions', 'kelompok' => null,
        ], $row['wisuda']);
    }

    public function test_wisudawan_without_optional_sources_leaves_fields_null(): void
    {
        $row = SiakadMapper::wisudawan(['nim' => '123', 'nama' => 'X', 'program_studi' => 'D3-Akuntansi', 'tanggal_keluar' => '2026-09-15']);

        $this->assertSame('Akuntansi', $row['program_studi']);
        $this->assertSame('2026-09-15', $row['tanggal_kelulusan']);
        $this->assertNull($row['judul_skripsi']);
        $this->assertNull($row['pembimbing_1']);
        $this->assertNull($row['email']);
        $this->assertNull($row['fakultas']);
        $this->assertNull($row['ipk']);
        $this->assertNull($row['wisuda']['tanggal']);
    }

    public function test_nama_wisuda_memakai_angka_romawi(): void
    {
        $this->assertSame('Wisuda XXIII Gelombang II', SiakadMapper::namaWisuda('Wisuda ke-23 Gelombang 2'));
        $this->assertSame('WISUDA XXIV GELOMBANG I', SiakadMapper::namaWisuda('WISUDA KE 24 GELOMBANG 1'));
        $this->assertSame('Wisuda XXII Gelombang I Tahun Akademik 2024/2025', SiakadMapper::namaWisuda('Wisuda ke-22 Gelombang 1 Tahun Akademik 2024/2025'));
        // Sudah Romawi atau tanpa nomor urut: tidak diubah.
        $this->assertSame('Wisuda XXIII Gelombang II', SiakadMapper::namaWisuda('Wisuda XXIII Gelombang II'));
        $this->assertSame('Wisuda Sarjana 2026', SiakadMapper::namaWisuda('Wisuda Sarjana 2026'));
        $this->assertSame('Wisuda ke-0', SiakadMapper::namaWisuda('Wisuda ke-0'));
        $this->assertNull(SiakadMapper::namaWisuda('  '));
    }

    public function test_romawi(): void
    {
        $this->assertSame(['I', 'IV', 'IX', 'XIV', 'XXIII', 'XL', 'XCIX', 'MMXXVI'], array_map([SiakadMapper::class, 'romawi'], [1, 4, 9, 14, 23, 40, 99, 2026]));
        $this->assertNull(SiakadMapper::romawi(0));
        $this->assertNull(SiakadMapper::romawi(4000));
    }
}
