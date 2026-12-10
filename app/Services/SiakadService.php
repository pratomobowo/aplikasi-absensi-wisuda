<?php

namespace App\Services;

use App\Exceptions\SiakadException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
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

    /** @var (callable(int $selesai, int $total): void)|null dipanggil setiap ada halaman yang selesai diambil */
    protected $progress = null;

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

    /**
     * Laporkan kemajuan pengambilan data (jumlah halaman selesai dari seluruh halaman).
     */
    public function onProgress(?callable $callback): static
    {
        $this->progress = $callback;

        return $this;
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
        $hasil = $this->fetchMany(['data' => [$endpoint, $params]])['data'];

        if ($hasil instanceof SiakadException) {
            throw $hasil;
        }

        return $hasil;
    }

    /**
     * Ambil semua halaman beberapa endpoint sekaligus.
     *
     * Halaman pertama setiap endpoint diminta bersamaan (sekaligus memberi tahu jumlah
     * halamannya), lalu halaman sisanya diminta berkelompok sebanyak
     * services.siakad.concurrency. Jumlah request sama dengan mengambil satu per satu;
     * hanya waktunya yang dipadatkan. Halaman yang gagal di dalam kelompok dicoba lagi
     * satu per satu dengan jeda (lihat request()).
     *
     * Endpoint yang salah satu halamannya gagal dikembalikan sebagai SiakadException,
     * tidak pernah sebagai data yang terpotong. Bila endpoint di $wajib gagal, sisa
     * pengambilan dihentikan supaya jatah request SIAKAD tidak terbuang.
     *
     * @param  array<string, array{0: string, 1?: array}>  $daftar  kunci => [endpoint, filter]
     * @param  list<string>  $wajib  kunci yang kegagalannya membatalkan semuanya
     * @return array<string, list<array{id: mixed, attributes: array}>|SiakadException>
     */
    public function fetchMany(array $daftar, array $wajib = []): array
    {
        $spec = [];

        foreach ($daftar as $kunci => $isi) {
            $spec[$kunci] = ['/' . ltrim($isi[0], '/'), array_merge(['limit' => self::PAGE_SIZE], $isi[1] ?? [])];
        }

        $halaman = array_fill_keys(array_keys($spec), []);
        $lastPage = [];
        $gagal = [];
        $selesai = 0;
        $total = count($spec);

        $jalankan = function (array $tugas) use (&$halaman, &$lastPage, &$gagal, &$selesai, &$total, $spec, $wajib): void {
            foreach (array_chunk($tugas, max(1, (int) config('services.siakad.concurrency', 4))) as $urutan => $kelompok) {
                if (array_intersect_key($gagal, array_flip($wajib))) {
                    return;
                }

                if ($urutan > 0) {
                    $this->pause((int) config('services.siakad.page_delay_ms', 300));
                }

                $hasil = $this->kirimBersamaan(array_map(
                    fn (array $t) => [$spec[$t[0]][0], array_merge($spec[$t[0]][1], ['page' => $t[1]])],
                    $kelompok
                ));

                foreach ($kelompok as $i => [$kunci, $page]) {
                    $selesai++;

                    if (isset($gagal[$kunci])) {
                        continue;
                    }

                    if ($hasil[$i] instanceof SiakadException) {
                        $gagal[$kunci] = $hasil[$i];

                        continue;
                    }

                    $json = $hasil[$i]->json();

                    if (! is_array($json)) {
                        $gagal[$kunci] = new SiakadException("Respons {$spec[$kunci][0]} halaman {$page} bukan JSON yang valid.");

                        continue;
                    }

                    $halaman[$kunci][$page] = self::itemDari($json);

                    if ($page === 1) {
                        $lastPage[$kunci] = min(self::MAX_PAGES, max(1, (int) ($json['meta']['last_page'] ?? 1)));
                        $total += $lastPage[$kunci] - 1;
                    }
                }

                if ($this->progress) {
                    ($this->progress)($selesai, $total);
                }
            }
        };

        $halamanPertama = fn (array $daftarKunci) => array_map(fn ($kunci) => [$kunci, 1], $daftarKunci);
        $halamanSisa = function (array $daftarKunci) use (&$lastPage, &$gagal): array {
            $tugas = [];

            foreach ($daftarKunci as $kunci) {
                for ($page = 2; ! isset($gagal[$kunci]) && $page <= ($lastPage[$kunci] ?? 1); $page++) {
                    $tugas[] = [$kunci, $page];
                }
            }

            return $tugas;
        };

        $wajib = array_values(array_intersect($wajib, array_keys($spec)));
        $lain = array_values(array_diff(array_keys($spec), $wajib));

        if ($wajib === []) {
            $jalankan($halamanPertama($lain));
            $jalankan($halamanSisa($lain));
        } else {
            // Data wajib dulu: bila gagal atau kosong, sumber lain tidak perlu diminta.
            $jalankan($halamanPertama($wajib));

            $lanjut = ! array_intersect_key($gagal, array_flip($wajib))
                && array_filter($wajib, fn ($kunci) => ($lastPage[$kunci] ?? 1) > 1 || ! empty($halaman[$kunci][1]));

            if ($lanjut) {
                $jalankan(array_merge($halamanPertama($lain), $halamanSisa($wajib)));
                $jalankan($halamanSisa($lain));
            }
        }

        $keluaran = [];

        foreach ($spec as $kunci => [$endpoint, $params]) {
            if (! isset($gagal[$kunci]) && count($halaman[$kunci]) < ($lastPage[$kunci] ?? 1)) {
                $gagal[$kunci] = new SiakadException("Pengambilan {$endpoint} dihentikan karena data wajib gagal diambil atau kosong.");
            }

            if (isset($gagal[$kunci])) {
                $keluaran[$kunci] = $gagal[$kunci];

                continue;
            }

            ksort($halaman[$kunci]);
            $keluaran[$kunci] = array_merge(...array_values($halaman[$kunci]));

            Log::info("[SIAKAD] {$endpoint}: " . count($keluaran[$kunci]) . ' data', ['params' => array_diff_key($params, ['limit' => 1])]);
        }

        return $keluaran;
    }

    /**
     * Kirim beberapa GET bersamaan. Yang gagal dicoba ulang satu per satu lewat request(),
     * dengan percobaan bersama tadi dihitung sebagai percobaan pertama.
     *
     * @param  list<array{0: string, 1: array}>  $permintaan  [endpoint, params]
     * @return list<Response|SiakadException>
     */
    protected function kirimBersamaan(array $permintaan): array
    {
        $pertama = [];
        $timeout = $this->batasWaktuRequest();

        if (count($permintaan) > 1 && $timeout !== null) {
            $pertama = Http::pool(function (Pool $pool) use ($permintaan, $timeout) {
                foreach ($permintaan as $i => [$endpoint, $params]) {
                    $pool->as("r{$i}")
                        ->withHeaders($this->headers)
                        ->connectTimeout(min(15, $timeout))
                        ->timeout($timeout)
                        ->get($this->baseUrl . $endpoint, $params);
                }
            });
        }

        $hasil = [];

        foreach ($permintaan as $i => [$endpoint, $params]) {
            $respons = $pertama["r{$i}"] ?? null;

            if ($respons instanceof Response && $respons->successful()) {
                $hasil[$i] = $respons;

                continue;
            }

            try {
                $hasil[$i] = $this->request($endpoint, $params, $respons instanceof Response || $respons instanceof \Throwable ? $respons : null);
            } catch (SiakadException $e) {
                $hasil[$i] = $e;
            }
        }

        return $hasil;
    }

    /**
     * Timeout untuk satu request: 60 detik, atau sisa batas waktu within(). Null bila
     * batas waktu sudah (hampir) habis.
     */
    protected function batasWaktuRequest(): ?int
    {
        if ($this->deadline === null) {
            return 60;
        }

        $sisa = $this->deadline - microtime(true);

        return $sisa < 2 ? null : (int) max(2, min(60, $sisa));
    }

    /**
     * @return list<array{id: mixed, attributes: array}>
     */
    protected static function itemDari(array $json): array
    {
        $data = $json['data'] ?? [];

        if (isset($data['attributes'])) {
            $data = [$data]; // endpoint yang mengembalikan satu objek
        }

        $items = [];

        foreach ((array) $data as $item) {
            if (is_array($item) && isset($item['attributes'])) {
                $items[] = ['id' => $item['id'] ?? null, 'attributes' => $item['attributes']];
            }
        }

        return $items;
    }

    /**
     * Satu request GET dengan percobaan ulang.
     *
     * API membatasi jumlah request (HTTP 429, kadang 403). Status itu dicoba lagi
     * dengan jeda yang makin panjang, mengikuti header Retry-After bila ada, selama
     * masih muat dalam batas waktu within().
     *
     * @param  Response|\Throwable|null  $percobaanPertama  hasil percobaan pertama yang
     *                                                      sudah dikirim (mis. lewat Http::pool)
     */
    protected function request(string $endpoint, array $params, Response|\Throwable|null $percobaanPertama = null): Response
    {
        $maxAttempts = max(1, (int) config('services.siakad.max_attempts', 4));
        $retryDelay = (int) config('services.siakad.retry_delay_ms', 3000);
        $lastError = null;
        $dibatasi = false;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $delay = $retryDelay * $attempt;

            if ($attempt === 1 && $percobaanPertama !== null) {
                $response = $percobaanPertama;
            } else {
                $timeout = $this->batasWaktuRequest();

                if ($timeout === null) {
                    break;
                }

                try {
                    $response = Http::withHeaders($this->headers)
                        ->connectTimeout(min(15, $timeout))
                        ->timeout($timeout)
                        ->get($this->baseUrl . $endpoint, $params);
                } catch (ConnectionException $e) {
                    $response = $e;
                }
            }

            if ($response instanceof Response) {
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
            } else {
                $lastError = 'koneksi gagal: ' . $response->getMessage();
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

        return Cache::remember('siakad:program-studi', self::CACHE_TTL_REFERENSI, fn () => self::petaProgramStudi($this->fetchAll('program-studi')));
    }

    /**
     * @return array<string, array> attributes program studi dikunci kode program studi
     */
    protected static function petaProgramStudi(array $items): array
    {
        $prodi = [];

        foreach ($items as $item) {
            $kode = (string) ($item['attributes']['kode_program_studi'] ?? $item['id'] ?? '');

            if ($kode !== '') {
                $prodi[$kode] = $item['attributes'];
            }
        }

        return $prodi;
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
     * Semua sumber diambil bersamaan (lihat fetchMany()).
     *
     * @return list<array>
     */
    public function fetchWisudawan(string $periode, bool $withBiodata = true): array
    {
        $this->warnings = [];
        $this->gagal = [];

        $sumber = [self::SUMBER_PRODI, self::SUMBER_TUGAS_AKHIR];

        if ($withBiodata) {
            $sumber[] = self::SUMBER_BIODATA;
        }

        $data = $this->ambil(['kelulusan' => ['kelulusan', ['f-id_periode_akademik' => $periode]]], $sumber, $periode);

        $kelulusan = $data['kelulusan'];
        $prodi = $data[self::SUMBER_PRODI];
        $tugasAkhir = $data[self::SUMBER_TUGAS_AKHIR];
        $biodata = $data[self::SUMBER_BIODATA] ?? [];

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

        $data = $this->ambil([], $sumber, $periode);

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
     * Ambil endpoint wajib dan sumber pelengkap satu periode sekaligus.
     *
     * Program studi dipakai dari cache bila ada. Sumber pelengkap yang gagal dicatat di
     * warnings()/sumberGagal() dan bernilai [], tidak dilempar.
     *
     * @param  array<string, array{0: string, 1?: array}>  $wajib  kunci => [endpoint, filter]
     * @param  list<string>  $sumber  konstanta SUMBER_*
     * @return array<string, array> data mentah endpoint wajib, dan data sumber pelengkap
     *                              dikunci NIM (atau kode program studi untuk SUMBER_PRODI)
     *
     * @throws SiakadException bila endpoint wajib gagal diambil
     */
    protected function ambil(array $wajib, array $sumber, string $periode): array
    {
        $sumber = array_values(array_intersect(array_keys(self::LABEL_SUMBER), $sumber));
        $daftar = $wajib;
        $hasil = [];

        foreach ($sumber as $kunci) {
            if ($kunci === self::SUMBER_PRODI && is_array($prodi = Cache::get('siakad:program-studi'))) {
                $hasil[$kunci] = $prodi;

                continue;
            }

            $daftar[$kunci] = match ($kunci) {
                self::SUMBER_PRODI => ['program-studi'],
                self::SUMBER_TUGAS_AKHIR => ['tugas-akhir', ['f-id_periode_selesai' => $periode]],
                self::SUMBER_BIODATA => ['mahasiswa', ['f-id_status_mahasiswa' => 'L', 'f-id_periode_terakhir' => $periode]],
            };
        }

        $data = $this->fetchMany($daftar, array_keys($wajib));

        foreach (array_keys($wajib) as $kunci) {
            if ($data[$kunci] instanceof SiakadException) {
                throw $data[$kunci];
            }

            $hasil[$kunci] = $data[$kunci];
        }

        // Data wajib kosong: sumber pelengkap memang tidak diminta, bukan gagal.
        $wajibKosong = $wajib !== [] && ! array_filter(array_keys($wajib), fn ($kunci) => ! empty($hasil[$kunci]));

        foreach ($sumber as $kunci) {
            if (array_key_exists($kunci, $hasil)) {
                continue;
            }

            if ($wajibKosong) {
                $hasil[$kunci] = [];

                continue;
            }

            if ($data[$kunci] instanceof SiakadException) {
                $label = self::LABEL_SUMBER[$kunci];
                $this->gagal[] = $kunci;
                $this->warnings[] = "Data {$label} tidak berhasil diambil: " . $data[$kunci]->getMessage();
                Log::warning("[SIAKAD] data {$label} dilewati", ['error' => $data[$kunci]->getMessage()]);
                $hasil[$kunci] = [];

                continue;
            }

            $hasil[$kunci] = match ($kunci) {
                self::SUMBER_PRODI => self::petaProgramStudi($data[$kunci]),
                self::SUMBER_TUGAS_AKHIR => $this->indexByNim($data[$kunci], 'id_tugas_akhir'),
                self::SUMBER_BIODATA => $this->indexByNim($data[$kunci]),
            };

            if ($kunci === self::SUMBER_PRODI) {
                Cache::put('siakad:program-studi', $hasil[$kunci], self::CACHE_TTL_REFERENSI);
            }
        }

        return $hasil;
    }

    /**
     * Satu lulusan berdasarkan NIM, atau null bila tidak ada data kelulusannya.
     * Kelulusan, tugas akhir, biodata, dan program studi diambil bersamaan.
     */
    public function fetchWisudawanByNim(string $nim): ?array
    {
        $this->warnings = [];
        $this->gagal = [];

        $daftar = [
            'kelulusan' => ['kelulusan', ['f-nim' => $nim]],
            'tugas akhir' => ['tugas-akhir', ['f-nim' => $nim]],
            'biodata mahasiswa' => ['mahasiswa', ['f-nim' => $nim]],
        ];

        $prodi = Cache::get('siakad:program-studi');

        if (! is_array($prodi)) {
            $daftar['program studi'] = ['program-studi'];
        }

        $data = $this->fetchMany($daftar, ['kelulusan']);

        if ($data['kelulusan'] instanceof SiakadException) {
            throw $data['kelulusan'];
        }

        $kelulusan = $data['kelulusan'];

        if (empty($kelulusan)) {
            return null;
        }

        foreach (['tugas akhir', 'biodata mahasiswa', 'program studi'] as $label) {
            if (($data[$label] ?? null) instanceof SiakadException) {
                $this->warnings[] = "Data {$label} tidak berhasil diambil: " . $data[$label]->getMessage();
                Log::warning("[SIAKAD] data {$label} dilewati", ['error' => $data[$label]->getMessage()]);
                $data[$label] = [];
            }
        }

        if (! is_array($prodi)) {
            $prodi = self::petaProgramStudi($data['program studi']);

            if (! empty($prodi)) {
                Cache::put('siakad:program-studi', $prodi, self::CACHE_TTL_REFERENSI);
            }
        }

        // Bila ada lebih dari satu record, pakai periode kelulusan terbaru.
        usort($kelulusan, fn ($a, $b) => strcmp(
            (string) ($b['attributes']['id_periode_akademik'] ?? ''),
            (string) ($a['attributes']['id_periode_akademik'] ?? '')
        ));
        $attr = $kelulusan[0]['attributes'];

        $tugasAkhir = $this->indexByNim($data['tugas akhir'], 'id_tugas_akhir');
        $biodata = $this->indexByNim($data['biodata mahasiswa']);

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

    /** Format foto yang dicoba berurutan; mahasiswa bisa mengunggah foto JPG atau PNG di SIFORTER. */
    public const FORMAT_FOTO = ['jpg', 'png', 'jpeg'];

    public function checkFotoExists(string $nim): bool
    {
        foreach (self::FORMAT_FOTO as $format) {
            try {
                $response = Http::timeout(30)->head("{$this->fotoBaseUrl}/{$nim}.{$format}");

                if ($response->successful() && str_starts_with((string) $response->header('Content-Type'), 'image/')) {
                    return true;
                }
            } catch (\Exception $e) {
                Log::warning("Gagal cek foto {$format} untuk NIM {$nim}: " . $e->getMessage());
            }
        }

        return false;
    }

    /**
     * Waktu ubah (timestamp) foto paling baru milik mahasiswa di server foto, lewat HEAD
     * tanpa mengunduh isinya. Null bila tidak ada foto atau server tidak memberi tanggal.
     */
    public function fotoTerbaruDiubah(string $nim): ?int
    {
        $terbaru = null;

        foreach (self::FORMAT_FOTO as $format) {
            try {
                $response = Http::timeout(15)->withOptions(['allow_redirects' => false])->head("{$this->fotoBaseUrl}/{$nim}.{$format}");

                if (! $response->successful() || ! str_starts_with((string) $response->header('Content-Type'), 'image/')) {
                    continue;
                }

                $diubah = strtotime((string) $response->header('Last-Modified')) ?: null;

                if ($diubah !== null && ($terbaru === null || $diubah > $terbaru)) {
                    $terbaru = $diubah;
                }
            } catch (\Exception $e) {
                Log::warning("[fotoTerbaruDiubah] NIM {$nim} ({$format}): {$e->getMessage()}");
            }
        }

        return $terbaru;
    }

    /**
     * Unduh foto mahasiswa ke disk publik. Mengembalikan path relatif
     * ("graduation-photos/{nim}.jpg" atau ".png") atau null bila foto tidak tersedia.
     * Semua format (FORMAT_FOTO) diperiksa; bila mahasiswa punya lebih dari satu file
     * (mis. foto lama .jpg dan foto baru .png), yang paling baru diubah yang dipakai.
     * File lama baru ditimpa setelah unduhan terbukti berupa gambar.
     */
    public function downloadFoto(string $nim, int $maxRetries = 3): ?string
    {
        $terbaru = null;

        foreach (self::FORMAT_FOTO as $format) {
            $foto = $this->ambilFotoBerformat($nim, $format, $maxRetries);

            if ($foto !== null && ($terbaru === null || $foto['diubah'] > $terbaru['diubah'])) {
                $terbaru = $foto;
            }
        }

        if ($terbaru === null) {
            Log::info("[downloadFoto] Foto tidak tersedia untuk NIM {$nim} (dicoba: " . implode(', ', self::FORMAT_FOTO) . ')');

            return null;
        }

        $path = "graduation-photos/{$nim}.{$terbaru['format']}";
        $disk = Storage::disk('public');

        if (! $disk->put($path, $terbaru['isi']) || ! $disk->exists($path)) {
            Log::error("[downloadFoto] Gagal menyimpan foto NIM {$nim} ke {$path}");

            return null;
        }

        return $path;
    }

    /**
     * Satu format foto; null bila format itu tidak ada atau gagal diunduh.
     *
     * @return array{format: string, isi: string, diubah: int}|null
     */
    protected function ambilFotoBerformat(string $nim, string $format, int $maxRetries): ?array
    {
        $url = "{$this->fotoBaseUrl}/{$nim}.{$format}";

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = Http::timeout(30)->get($url);

                if ($response->status() === 404) {
                    return null;
                }

                if ($response->successful()) {
                    $content = $response->body();

                    // Server foto mengalihkan ke halaman HTML (status 200) bila file dengan format ini tidak ada.
                    $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);

                    if (strlen($content) < 1024 || ! str_starts_with((string) $mimeType, 'image/')) {
                        return null;
                    }

                    $diubah = strtotime((string) $response->header('Last-Modified')) ?: 0;

                    return ['format' => $format, 'isi' => $content, 'diubah' => $diubah];
                }

                Log::warning("[downloadFoto] HTTP {$response->status()} untuk NIM {$nim} ({$format}), percobaan {$attempt}/{$maxRetries}");
            } catch (\Exception $e) {
                Log::warning("[downloadFoto] Exception NIM {$nim} ({$format}): {$e->getMessage()} (percobaan {$attempt}/{$maxRetries})");
            }

            if ($attempt < $maxRetries) {
                $this->pause((int) config('services.siakad.photo_retry_delay_ms', 2000));
            }
        }

        Log::error("[downloadFoto] Gagal untuk NIM {$nim} ({$format}) setelah {$maxRetries} percobaan");

        return null;
    }
}
