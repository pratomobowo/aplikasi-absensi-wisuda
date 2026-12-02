<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Mengubah data mentah API SIAKAD (Sevima Platform) menjadi bentuk yang dipakai aplikasi.
 *
 * Semua method murni (tanpa akses database maupun jaringan) supaya mudah diuji.
 */
class SiakadMapper
{
    /**
     * Bersihkan teks dari API: buang tag HTML, decode entity (&amp;), rapikan spasi.
     * String kosong dikembalikan sebagai null.
     */
    public static function clean(mixed $value): ?string
    {
        if ($value === null || is_array($value)) {
            return null;
        }

        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return $text === '' ? null : $text;
    }

    /**
     * Seperti clean(), tetapi isian pengganti kosong seperti "-" juga dianggap tidak ada.
     */
    public static function text(mixed $value): ?string
    {
        $text = self::clean($value);

        return $text === null || preg_match('/^[\-–—._\s]+$/u', $text) ? null : $text;
    }

    /**
     * Nama program studi tanpa awalan jenjang.
     * SIAKAD menulis "S2-Manajemen" / "D3-Akuntansi"; aplikasi menyimpan jenjang di kolom terpisah.
     */
    public static function prodiName(mixed $name): ?string
    {
        $name = self::clean($name);

        if ($name === null) {
            return null;
        }

        return trim(preg_replace('/^(?:D[1-4]|S[1-3]|Profesi|Sp\d?)\s*-\s*/i', '', $name)) ?: $name;
    }

    /**
     * Pecah kolom dosen_pembimbing menjadi daftar nama.
     * Format SIAKAD: "1. 432200113 - Dr. Nama, S.E., M.M. | 2. 432200191 - Nama Lain, M.T."
     *
     * @return list<string>
     */
    public static function pembimbing(mixed $value): array
    {
        $raw = html_entity_decode((string) ($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $parts = preg_split('/\s*(?:\||<br\s*\/?>|\R)\s*/i', $raw) ?: [];
        $names = [];

        foreach ($parts as $part) {
            $part = self::clean($part) ?? '';
            $part = preg_replace('/^\d+\s*[.)]\s*/', '', $part);          // nomor urut "1. "
            $part = preg_replace('/^[0-9][0-9.\s]*\s+-\s+/', '', $part);   // NIP/NIDN "432200113 - "
            $part = self::text(trim($part, " \t-"));

            if ($part !== null) {
                $names[] = $part;
            }
        }

        return $names;
    }

    /**
     * Tanggal valid dalam format Y-m-d, atau null.
     */
    public static function date(mixed $value): ?string
    {
        $value = self::clean($value);

        if ($value === null || ! preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', substr($value, 0, 10));
        } catch (\Throwable) {
            return null;
        }

        return $date && $date->year > 1900 ? $date->toDateString() : null;
    }

    /**
     * Nomor HP: hanya angka dan tanda +, maksimal 20 karakter (batas kolom).
     */
    public static function phone(mixed $value): ?string
    {
        $phone = preg_replace('/[^0-9+]/', '', (string) ($value ?? ''));

        return $phone === '' ? null : substr($phone, 0, 20);
    }

    public static function email(mixed $value): ?string
    {
        $email = strtolower(self::clean($value) ?? '');

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /**
     * Nama acara wisuda dengan nomor urut ditulis angka Romawi, mengikuti penulisan
     * resmi kampus: "Wisuda ke-23 Gelombang 2" menjadi "Wisuda XXIII Gelombang II".
     */
    public static function namaWisuda(mixed $nama): ?string
    {
        $nama = self::clean($nama);

        if ($nama === null) {
            return null;
        }

        $nama = preg_replace_callback(
            '/\bke[\s-]*(\d{1,3})\b/iu',
            fn (array $m) => self::romawi((int) $m[1]) ?? $m[0],
            $nama
        ) ?? $nama;

        return preg_replace_callback(
            '/\b(gelombang)\s+(\d{1,2})\b/iu',
            fn (array $m) => ($romawi = self::romawi((int) $m[2])) ? $m[1] . ' ' . $romawi : $m[0],
            $nama
        ) ?? $nama;
    }

    /**
     * Angka Romawi untuk 1 sampai 3999; di luar itu null.
     */
    public static function romawi(int $angka): ?string
    {
        if ($angka < 1 || $angka > 3999) {
            return null;
        }

        $hasil = '';

        foreach ([1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD', 100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL', 10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'] as $nilai => $simbol) {
            while ($angka >= $nilai) {
                $hasil .= $simbol;
                $angka -= $nilai;
            }
        }

        return $hasil;
    }

    /**
     * Jadwal wisuda yang tertera pada satu record kelulusan.
     *
     * @return array{periode: ?string, nama: ?string, tanggal: ?string, waktu: ?string, lokasi: ?string, kelompok: ?string}
     */
    public static function wisuda(array $kelulusan): array
    {
        $waktu = self::clean($kelulusan['waktu_mulai_wisuda'] ?? null);

        return [
            'periode' => self::clean($kelulusan['id_periode_wisuda'] ?? null),
            'nama' => self::namaWisuda($kelulusan['nama_wisuda'] ?? null),
            'tanggal' => self::date($kelulusan['tanggal_wisuda'] ?? null),
            'waktu' => $waktu && preg_match('/^\d{2}:\d{2}/', $waktu) ? substr($waktu . ':00', 0, 8) : null,
            'lokasi' => self::clean($kelulusan['lokasi_wisuda'] ?? null),
            'kelompok' => self::clean($kelulusan['nama_kelompok_wisuda'] ?? null),
        ];
    }

    /**
     * Kolom yang berasal dari /tugas-akhir.
     *
     * @return array{judul_skripsi: ?string, pembimbing_1: ?string, pembimbing_2: ?string}
     */
    public static function tugasAkhir(?array $tugasAkhir): array
    {
        $pembimbing = self::pembimbing($tugasAkhir['dosen_pembimbing'] ?? null);

        return [
            'judul_skripsi' => self::text($tugasAkhir['judul'] ?? null),
            'pembimbing_1' => $pembimbing[0] ?? null,
            'pembimbing_2' => $pembimbing[1] ?? null,
        ];
    }

    /**
     * Kolom yang berasal dari /mahasiswa (biodata).
     *
     * @return array{email: ?string, phone: ?string, tempat_lahir: ?string, tanggal_lahir: ?string}
     */
    public static function biodata(?array $biodata): array
    {
        return [
            'email' => self::email($biodata['email'] ?? null) ?? self::email($biodata['email_kampus'] ?? null),
            'phone' => self::phone($biodata['hp'] ?? null) ?? self::phone($biodata['telepon'] ?? null),
            'tempat_lahir' => self::text($biodata['tempat_lahir'] ?? null),
            'tanggal_lahir' => self::date($biodata['tanggal_lahir'] ?? null),
        ];
    }

    /**
     * Kolom yang berasal dari /program-studi.
     *
     * @return array{program_studi: ?string, fakultas: ?string, gelar: ?string}
     */
    public static function prodi(?array $prodi): array
    {
        return [
            'program_studi' => self::prodiName($prodi['nama_program_studi'] ?? null),
            'fakultas' => self::clean($prodi['nama_fakultas'] ?? null),
            'gelar' => self::clean($prodi['gelar'] ?? null),
        ];
    }

    /**
     * Gabungkan data kelulusan, tugas akhir, biodata, dan program studi menjadi satu baris wisudawan.
     *
     * @param  array       $kelulusan  attributes dari /kelulusan
     * @param  array|null  $tugasAkhir attributes dari /tugas-akhir
     * @param  array|null  $biodata    attributes dari /mahasiswa
     * @param  array|null  $prodi      attributes dari /program-studi
     */
    public static function wisudawan(array $kelulusan, ?array $tugasAkhir = null, ?array $biodata = null, ?array $prodi = null): array
    {
        $ipk = $kelulusan['ipk_lulusan'] ?? null;
        $dariProdi = self::prodi($prodi);

        return [
            'nim' => self::clean($kelulusan['nim'] ?? null),
            'nama' => self::clean($kelulusan['nama'] ?? null),
            'id_program_studi' => self::clean($kelulusan['id_program_studi'] ?? null),
            'program_studi' => $dariProdi['program_studi'] ?? self::prodiName($kelulusan['program_studi'] ?? null),
            'jenjang' => self::clean($kelulusan['id_jenjang'] ?? $prodi['id_jenjang'] ?? null),
            'fakultas' => $dariProdi['fakultas'],
            'gelar' => $dariProdi['gelar'],
            'ipk' => is_numeric($ipk) ? round((float) $ipk, 2) : null,
            'sks_total' => is_numeric($kelulusan['sks_total'] ?? null) ? (int) $kelulusan['sks_total'] : null,
            'predikat' => self::text($kelulusan['nama_predikat'] ?? null),
            'tanggal_kelulusan' => self::date($kelulusan['tanggal_sk_yudisium'] ?? null)
                ?? self::date($kelulusan['tanggal_keluar'] ?? null),
            ...self::tugasAkhir($tugasAkhir),
            ...self::biodata($biodata),
            'ikut_wisuda' => (string) ($kelulusan['is_setuju_ikut_wisuda'] ?? '1') !== '0',
            'wisuda' => self::wisuda($kelulusan),
        ];
    }
}
