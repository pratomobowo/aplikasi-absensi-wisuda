<?php

namespace App\Services;

use App\Exceptions\SiakadException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Klien API SIAKAD Cloud (Sevima Platform).
 *
 * Semua request bersifat baca (GET). Respons berbentuk
 * { data: [ { id, attributes: {...} } ], meta: { last_page, total, ... } },
 * maksimal 100 item per halaman, filter memakai awalan "f-" (mis. f-nim).
 */
class SiakadService
{
    /** Jumlah item per halaman; API membatasi maksimal 100. */
    public const PAGE_SIZE = 100;

    /** Batas pengaman agar paginasi tidak berputar tanpa akhir. */
    protected const MAX_PAGES = 300;

    protected const CACHE_TTL_REFERENSI = 21600; // 6 jam

    protected ?string $baseUrl;
    protected array $headers;
    public ?string $fotoBaseUrl;

    /** Sumber data pelengkap; kegagalannya tidak menggagalkan pengambilan data kelulusan. */
    public const SUMBER_PRODI = 'program_studi';
    public const SUMBER_TUGAS_AKHIR = 'tugas_akhir';
    public const SUMBER_BIODATA = 'biodata';

    protected const LABEL_SUMBER = [
        self::SUMBER_PRODI => 'program studi',
        self::SUMBER_TUGAS_AKHIR => 'tugas akhir',
        self::SUMBER_BIODATA => 'biodata mahasiswa',
    ];

    /** Catatan non-fatal dari pengambilan data terakhir (mis. tugas akhir gagal diambil). */
    protected array $warnings = [];

    /** @var list<string> sumber pelengkap (SUMBER_*) yang gagal pada pengambilan terakhir */
    protected array $gagal = [];

    /** Batas waktu (microtime) seluruh pengambilan data; null berarti tanpa batas. */
    protected ?float $deadline = null;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.siakad.url'), '/') ?: null;
        $this->fotoBaseUrl = config('services.foto.base_url');
        $this->headers = [
            'Accept' => 'application/json',
            'X-App-Key' => config('services.siakad.app_key'),
            'X-Secret-Key' => config('services.siakad.secret_key'),
        ];

        if (empty($this->baseUrl)) {
            throw new SiakadException('Konfigurasi SIAKAD_API_URL belum diatur di file .env');
        }
    }

    /**
     * @return list<string>
     */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * Sumber pelengkap (SUMBER_*) yang gagal diambil; bisa disusulkan lewat lengkapi().
     *
     * @return list<string>
     */
    public function sumberGagal(): array
    {
        return $this->gagal;
    }

    /**
     * Batasi total waktu pengambilan data berikutnya. Dipakai request web, yang
     * diputus server setelah ~100 detik; proses background tidak perlu batas.
     */
    public function within(?int $seconds): static
    {
        $this->deadline = $seconds === null ? null : microtime(true) + $seconds;

        return $this;
    }

    /**
     * Mode proses background: tanpa batas waktu dan mau menunggu lama saat SIAKAD
     * membatasi request (jeda 15, 30, 45 detik, dst.).
     */
    public function sabar(): static
    {
        config([
            'services.siakad.max_attempts' => (int) config('services.siakad.job_max_attempts', 8),
            'services.siakad.retry_delay_ms' => (int) config('services.siakad.job_retry_delay_ms', 15000),
        ]);

        return $this->within(null);
    }

    // ---------------------------------------------------------------------
    // Akses dasar
    // ---------------------------------------------------------------------

    /**
     * Ambil semua halaman sebuah endpoint.
     *
     * @return list<array{id: mixed, attributes: array}>
     *
     * @throws SiakadException bila ada halaman yang gagal diambil, supaya data
     *                         yang terpotong tidak pernah dianggap lengkap.
     */
    public function fetchAll(string $endpoint, array $params = []): array
    {
        $endpoint = '/' . ltrim($endpoint, '/');
        $params = array_merge(['limit' => self::PAGE_SIZE], $params);
        $items = [];
        $page = 1;

        do {
            $response = $this->request($endpoint, array_merge($params, ['page' => $page]));
            $json = $response->json();

            if (! is_array($json)) {
                throw new SiakadException("Respons {$endpoint} halaman {$page} bukan JSON yang valid.");
            }

            $data = $json['data'] ?? [];
            if (isset($data['attributes'])) {
                $data = [$data]; // endpoint yang mengembalikan satu objek
            }

            foreach ($data as $item) {
                if (is_array($item) && isset($item['attributes'])) {
                    $items[] = ['id' => $item['id'] ?? null, 'attributes' => $item['attributes']];
                }
            }

            $lastPage = (int) ($json['meta']['last_page'] ?? 1);
            $page++;

            if ($page <= $lastPage) {
                $this->pause((int) config('services.siakad.page_delay_ms', 300));
            }
        } while ($page <= $lastPage && $page <= self::MAX_PAGES);

        Log::info("[SIAKAD] {$endpoint}: " . count($items) . ' data', ['params' => array_diff_key($params, ['limit' => 1])]);

        return $items;
    }

    /**
     * Satu request GET dengan percobaan ulang.
     *
     * API membatasi jumlah request (HTTP 429, kadang 403). Status itu dicoba lagi
     * dengan jeda yang makin panjang, mengikuti header Retry-After bila ada, selama
     * masih muat dalam batas waktu within().
     */
    protected function request(string $endpoint, array $params): Response
    {
        $maxAttempts = max(1, (int) config('services.siakad.max_attempts', 4));
        $retryDelay = (int) config('services.siakad.retry_delay_ms', 3000);
        $lastError = null;
        $dibatasi = false;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $timeout = 60;

            if ($this->deadline !== null) {
                $sisa = $this->deadline - microtime(true);

                if ($sisa < 2) {
                    break;
                }

                $timeout = (int) max(2, min(60, $sisa));
            }

            $delay = $retryDelay * $attempt;

            try {
                $response = Http::withHeaders($this->headers)
                    ->connectTimeout(min(15, $timeout))
                    ->timeout($timeout)
                    ->get($this->baseUrl . $endpoint, $params);

                if ($response->successful()) {
                    return $response;
                }

                $lastError = 'HTTP ' . $response->status();
                $dibatasi = in_array($response->status(), [403, 429], true);

                if (! in_array($response->status(), [403, 429, 500, 502, 503, 504], true)) {
                    break; // 400/401/404: mengulang tidak akan membantu
                }

                if (is_numeric($response->header('Retry-After'))) {
                    $delay = max($delay, min(120, (int) $response->header('Retry-After')) * 1000);
                }
            } catch (ConnectionException $e) {
                $lastError = 'koneksi gagal: ' . $e->getMessage();
                $dibatasi = false;
            }

            if ($attempt === $maxAttempts) {
                break;
            }

            if ($this->deadline !== null && microtime(true) + $delay / 1000 > $this->deadline - 2) {
                break; // jeda berikutnya tidak muat lagi dalam batas waktu
            }

            Log::warning("[SIAKAD] {$endpoint} {$lastError}, percobaan {$attempt}/{$maxAttempts}");
            $this->pause($delay);
        }

        if ($dibatasi) {
            throw new SiakadException("SIAKAD sedang membatasi jumlah request ({$lastError} pada {$endpoint}). Coba lagi beberapa menit lagi.");
        }

        throw new SiakadException("Gagal mengambil data SIAKAD ({$endpoint}): " . ($lastError ?? 'batas waktu habis'));
    }

    protected function pause(int $milliseconds): void
    {
        if ($milliseconds > 0) {
            usleep($milliseconds * 1000);
        }
    }

    // ---------------------------------------------------------------------
    // Data referensi
    // ---------------------------------------------------------------------

    /**
     * Daftar periode akademik, terbaru lebih dulu.
     *
     * @return list<array{id: string, nama: string}>
     */
    public function fetchPeriode(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('siakad:periode');
        }

        return Cache::remember('siakad:periode', self::CACHE_TTL_REFERENSI, function () {
            $periode = [];

            foreach ($this->fetchAll('periode') as $item) {
                $id = (string) ($item['id'] ?? $item['attributes']['id_periode'] ?? '');

                if (preg_match('/^\d{5}$/', $id)) {
                    $periode[$id] = [
                        'id' => $id,
                        'nama' => SiakadMapper::clean($item['attributes']['nama_periode'] ?? null) ?? $id,
                    ];
                }
            }

            krsort($periode);

            return array_values($periode);
        });
    }

    /**
     * @return list<array> attributes fakultas, ditambah kunci "id"
     */
    public function fetchFakultas(): array
    {
        return array_map(
            fn (array $item) => $item['attributes'] + ['id' => $item['id']],
            $this->fetchAll('fakultas')
        );
    }

    /**
     * Program studi, dikunci dengan kode program studi (mis. "61201").
     *
     * @return array<string, array>
     */
    public function fetchProgramStudi(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('siakad:program-studi');
        }

        return Cache::remember('siakad:program-studi', self::CACHE_TTL_REFERENSI, function () {
            $prodi = [];

            foreach ($this->fetchAll('program-studi') as $item) {
                $kode = (string) ($item['attributes']['kode_program_studi'] ?? $item['id'] ?? '');

                if ($kode !== '') {
                    $prodi[$kode] = $item['attributes'];
                }
            }

            return $prodi;
        });
    }

    // ---------------------------------------------------------------------
    // Wisudawan
    // ---------------------------------------------------------------------

    /**
     * Seluruh lulusan satu periode akademik, sudah digabung dengan tugas akhir,
     * biodata, dan program studi (lihat SiakadMapper::wisudawan untuk bentuknya).
     *
     * Data kelulusan wajib berhasil diambil. Data pelengkap (program studi, tugas
     * akhir, biodata) yang gagal hanya dicatat di warnings() dan sumberGagal(),
     * lalu bisa disusulkan dengan lengkapi().
     *
     * @return list<array>
     */
    public function fetchWisudawan(string $periode, bool $withBiodata = true): array
    {
        $this->warnings = [];
        $this->gagal = [];

        $kelulusan = $this->fetchAll('kelulusan', ['f-id_periode_akademik' => $periode]);

        $prodi = $this->sumber(self::SUMBER_PRODI, $periode);
        $tugasAkhir = $this->sumber(self::SUMBER_TUGAS_AKHIR, $periode);
        $biodata = $withBiodata ? $this->sumber(self::SUMBER_BIODATA, $periode) : [];

        $rows = [];

        foreach ($kelulusan as $item) {
            $attr = $item['attributes'];
            $nim = SiakadMapper::clean($attr['nim'] ?? null);

            if ($nim === null || (string) ($attr['is_deleted'] ?? '0') === '1') {
                continue;
            }

            $rows[$nim] = SiakadMapper::wisudawan(
                $attr,
                $tugasAkhir[$nim] ?? null,
                $biodata[$nim] ?? null,
                $prodi[(string) ($attr['id_program_studi'] ?? '')] ?? null
            );
        }

        return array_values($rows);
    }

    /**
     * Susulkan sumber pelengkap yang sebelumnya gagal ke baris hasil fetchWisudawan().
     * Sumber yang kali ini pun gagal kembali tercatat di warnings()/sumberGagal().
     *
     * @param  list<array>   $rows
     * @param  list<string>  $sumber  konstanta SUMBER_*
     * @return list<array>
     */
    public function lengkapi(array $rows, string $periode, array $sumber): array
    {
        $this->warnings = [];
        $this->gagal = [];

        $data = [];

        foreach (array_intersect(array_keys(self::LABEL_SUMBER), $sumber) as $kunci) {
            $data[$kunci] = $this->sumber($kunci, $periode);
        }

        foreach ($rows as &$row) {
            $nim = (string) ($row['nim'] ?? '');
            $prodi = $data[self::SUMBER_PRODI][(string) ($row['id_program_studi'] ?? '')] ?? null;

            if ($prodi) {
                $row = array_merge($row, array_filter(SiakadMapper::prodi($prodi), fn ($v) => $v !== null));
            }

            if (isset($data[self::SUMBER_TUGAS_AKHIR][$nim])) {
                $row = array_merge($row, SiakadMapper::tugasAkhir($data[self::SUMBER_TUGAS_AKHIR][$nim]));
            }

            if (isset($data[self::SUMBER_BIODATA][$nim])) {
                $row = array_merge($row, SiakadMapper::biodata($data[self::SUMBER_BIODATA][$nim]));
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Ambil satu sumber pelengkap untuk satu periode. Kegagalan dicatat, tidak dilempar.
     *
     * @return array<string, array> dikunci NIM (atau kode program studi untuk SUMBER_PRODI)
     */
    protected function sumber(string $kunci, string $periode): array
    {
        try {
            return match ($kunci) {
                self::SUMBER_PRODI => $this->fetchProgramStudi(),
                self::SUMBER_TUGAS_AKHIR => $this->indexByNim(
                    $this->fetchAll('tugas-akhir', ['f-id_periode_selesai' => $periode]),
                    'id_tugas_akhir'
                ),
                self::SUMBER_BIODATA => $this->indexByNim($this->fetchAll('mahasiswa', [
                    'f-id_status_mahasiswa' => 'L',
                    'f-id_periode_terakhir' => $periode,
                ])),
            };
        } catch (SiakadException $e) {
            $label = self::LABEL_SUMBER[$kunci];
            $this->gagal[] = $kunci;
            $this->warnings[] = "Data {$label} tidak berhasil diambil: " . $e->getMessage();
            Log::warning("[SIAKAD] data {$label} dilewati", ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Satu lulusan berdasarkan NIM, atau null bila tidak ada data kelulusannya.
     */
    public function fetchWisudawanByNim(string $nim): ?array
    {
        $this->warnings = [];
        $this->gagal = [];

        $kelulusan = $this->fetchAll('kelulusan', ['f-nim' => $nim]);

        if (empty($kelulusan)) {
            return null;
        }

        // Bila ada lebih dari satu record, pakai periode kelulusan terbaru.
        usort($kelulusan, fn ($a, $b) => strcmp(
            (string) ($b['attributes']['id_periode_akademik'] ?? ''),
            (string) ($a['attributes']['id_periode_akademik'] ?? '')
        ));
        $attr = $kelulusan[0]['attributes'];

        $tugasAkhir = $this->indexByNim(
            $this->optional('tugas akhir', fn () => $this->fetchAll('tugas-akhir', ['f-nim' => $nim])),
            'id_tugas_akhir'
        );
        $biodata = $this->indexByNim(
            $this->optional('biodata mahasiswa', fn () => $this->fetchAll('mahasiswa', ['f-nim' => $nim]))
        );
        $prodi = $this->optional('program studi', fn () => $this->fetchProgramStudi());

        return SiakadMapper::wisudawan(
            $attr,
            $tugasAkhir[$nim] ?? null,
            $biodata[$nim] ?? null,
            $prodi[(string) ($attr['id_program_studi'] ?? '')] ?? null
        );
    }

    /**
     * Jalankan pengambilan data pelengkap; kegagalan dicatat, tidak menghentikan proses.
     */
    protected function optional(string $label, callable $fetch): array
    {
        try {
            return $fetch();
        } catch (SiakadException $e) {
            $this->warnings[] = "Data {$label} tidak berhasil diambil: " . $e->getMessage();
            Log::warning("[SIAKAD] data {$label} dilewati", ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Kunci daftar item dengan NIM. Bila satu NIM punya beberapa record,
     * pilih yang nilai $orderBy-nya paling besar (record terbaru).
     *
     * @return array<string, array> nim => attributes
     */
    protected function indexByNim(array $items, ?string $orderBy = null): array
    {
        $byNim = [];

        foreach ($items as $item) {
            $attr = $item['attributes'] ?? [];
            $nim = SiakadMapper::clean($attr['nim'] ?? null);

            if ($nim === null) {
                continue;
            }

            if (! isset($byNim[$nim]) || ($orderBy && ($attr[$orderBy] ?? 0) > ($byNim[$nim][$orderBy] ?? 0))) {
                $byNim[$nim] = $attr;
            }
        }

        return $byNim;
    }

    // ---------------------------------------------------------------------
    // Bentuk lama (dipakai perintah debug)
    // ---------------------------------------------------------------------

    /**
     * Data kelulusan mentah, dengan judul dan pembimbing tugas akhir disisipkan.
     *
     * @return list<array{id: mixed, attributes: array}>
     */
    public function fetchKelulusan(?string $periode = null): array
    {
        $kelulusan = $this->fetchAll('kelulusan', $periode ? ['f-id_periode_akademik' => $periode] : []);
        $tugasAkhir = $this->indexByNim($this->optional(
            'tugas akhir',
            fn () => $this->fetchAll('tugas-akhir', $periode ? ['f-id_periode_selesai' => $periode] : [])
        ), 'id_tugas_akhir');

        foreach ($kelulusan as &$item) {
            $nim = $item['attributes']['nim'] ?? null;

            if ($nim && isset($tugasAkhir[$nim])) {
                $item['attributes']['judul_skripsi'] = $tugasAkhir[$nim]['judul'] ?? null;
                $item['attributes']['dosen_pembimbing'] = $tugasAkhir[$nim]['dosen_pembimbing'] ?? null;
            }
        }
        unset($item);

        return $kelulusan;
    }

    /**
     * Record kelulusan mentah satu mahasiswa.
     */
    public function fetchMahasiswaByNim(string $nim): ?array
    {
        return $this->fetchAll('kelulusan', ['f-nim' => $nim])[0] ?? null;
    }

    // ---------------------------------------------------------------------
    // Civitas (untuk memilih panitia)
    // ---------------------------------------------------------------------

    /** Endpoint SIAKAD untuk tiap jenis civitas. */
    public const ENDPOINT_CIVITAS = [
        'mahasiswa' => 'mahasiswa',
        'dosen' => 'dosen',
        'tendik' => 'pegawai',
    ];

    /**
     * Cari mahasiswa, dosen, atau tendik di SIAKAD berdasarkan nama atau nomor induk.
     *
     * Hanya satu request (halaman pertama), supaya pencarian tidak menghabiskan jatah
     * request API. Kata kunci berupa angka dicari sebagai NIM/NIP, selain itu sebagai nama.
     *
     * @return list<array{jenis: string, nomor_induk: string, nidn: ?string, nama: string, email: ?string, unit: ?string, status: ?string}>
     *
     * @throws SiakadException
     */
    public function cariCivitas(string $jenis, string $kata, int $limit = 15): array
    {
        $endpoint = self::ENDPOINT_CIVITAS[$jenis] ?? null;
        $kata = trim($kata);

        if ($endpoint === null || $kata === '') {
            return [];
        }

        $nomor = preg_match('/^[0-9][0-9.\- ]*$/', $kata) === 1;
        $filter = $nomor ? ($jenis === 'mahasiswa' ? 'f-nim' : 'f-nip') : 'f-nama';

        $json = $this->request('/' . $endpoint, [$filter => $kata, 'limit' => $limit, 'page' => 1])->json();
        $hasil = [];

        foreach ((array) ($json['data'] ?? []) as $item) {
            $baris = is_array($item) ? self::civitas($jenis, (array) ($item['attributes'] ?? [])) : null;

            if ($baris !== null) {
                $hasil[] = $baris;
            }
        }

        return $hasil;
    }

    /**
     * Rapikan satu record mahasiswa/dosen/pegawai SIAKAD menjadi data panitia.
     *
     * @return array{jenis: string, nomor_induk: string, nidn: ?string, nama: string, email: ?string, unit: ?string, status: ?string}|null
     */
    public static function civitas(string $jenis, array $a): ?array
    {
        $nama = SiakadMapper::clean($a['nama'] ?? null);
        $nomor = $jenis === 'mahasiswa'
            ? SiakadMapper::text($a['nim'] ?? null)
            : (SiakadMapper::text($a['nip'] ?? null) ?? SiakadMapper::text($a['nidn'] ?? null));

        if ($nama === null || $nomor === null || ! empty($a['is_deleted'])) {
            return null;
        }

        $depan = SiakadMapper::clean($a['gelar_depan'] ?? null);
        $belakang = SiakadMapper::clean($a['gelar_belakang'] ?? null);

        return [
            'jenis' => $jenis,
            'nomor_induk' => $nomor,
            'nidn' => $jenis === 'mahasiswa' ? null : SiakadMapper::text($a['nidn'] ?? null),
            'nama' => trim(($depan ? $depan . ' ' : '') . $nama . ($belakang ? ', ' . $belakang : '')),
            'email' => SiakadMapper::email($a['email_kampus'] ?? null) ?? SiakadMapper::email($a['email'] ?? null),
            'unit' => $jenis === 'mahasiswa'
                ? SiakadMapper::clean($a['program_studi'] ?? null)
                : (SiakadMapper::clean($a['home_base'] ?? null) ?? SiakadMapper::clean($a['satuan_kerja'] ?? null)),
            'status' => SiakadMapper::clean($a[$jenis === 'mahasiswa' ? 'status_mahasiswa' : 'status_aktif'] ?? null),
        ];
    }

    // ---------------------------------------------------------------------
    // Foto
    // ---------------------------------------------------------------------

    public function checkFotoExists(string $nim): bool
    {
        try {
            $response = Http::timeout(30)->head("{$this->fotoBaseUrl}/{$nim}.jpg");

            return $response->successful() && $response->header('Content-Length') > 1024;
        } catch (\Exception $e) {
            Log::warning("Gagal cek foto untuk NIM {$nim}: " . $e->getMessage());

            return false;
        }
    }

    /**
     * Unduh foto mahasiswa ke disk publik. Mengembalikan path relatif
     * ("graduation-photos/{nim}.jpg") atau null bila foto tidak tersedia.
     * File lama baru ditimpa setelah unduhan terbukti berupa gambar.
     */
    public function downloadFoto(string $nim, int $maxRetries = 3): ?string
    {
        $url = "{$this->fotoBaseUrl}/{$nim}.jpg";
        $path = "graduation-photos/{$nim}.jpg";
        $disk = Storage::disk('public');

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = Http::timeout(30)->get($url);

                if ($response->status() === 404) {
                    Log::info("[downloadFoto] Foto tidak ditemukan (404) untuk NIM {$nim}");

                    return null;
                }

                if ($response->successful()) {
                    $content = $response->body();

                    if (strlen($content) < 1024) {
                        Log::warning("[downloadFoto] File terlalu kecil untuk NIM {$nim}: " . strlen($content) . ' bytes');

                        return null;
                    }

                    // Server foto membalas halaman HTML (status 200) bila fotonya tidak ada.
                    $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);

                    if (! str_starts_with((string) $mimeType, 'image/')) {
                        Log::info("[downloadFoto] Respons bukan gambar untuk NIM {$nim} (MIME: {$mimeType})");

                        return null;
                    }

                    if (! $disk->put($path, $content) || ! $disk->exists($path)) {
                        Log::error("[downloadFoto] Gagal menyimpan foto NIM {$nim} ke {$path}");

                        return null;
                    }

                    return $path;
                }

                Log::warning("[downloadFoto] HTTP {$response->status()} untuk NIM {$nim}, percobaan {$attempt}/{$maxRetries}");
            } catch (\Exception $e) {
                Log::warning("[downloadFoto] Exception NIM {$nim}: {$e->getMessage()} (percobaan {$attempt}/{$maxRetries})");
            }

            if ($attempt < $maxRetries) {
                $this->pause((int) config('services.siakad.photo_retry_delay_ms', 2000));
            }
        }

        Log::error("[downloadFoto] Gagal untuk NIM {$nim} setelah {$maxRetries} percobaan");

        return null;
    }
}
