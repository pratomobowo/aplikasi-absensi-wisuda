<?php

namespace App\Services;

use App\Models\Fakultas;
use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Menyimpan data hasil SiakadService ke database aplikasi.
 *
 * Aturan umum: SIAKAD adalah sumber kebenaran untuk data akademik, tetapi nilai
 * kosong dari SIAKAD tidak pernah menimpa data yang sudah terisi di aplikasi.
 */
class SiakadSyncService
{
    /** Kolom akademik: nilai SIAKAD yang terisi selalu menimpa nilai lokal. */
    protected const KOLOM_AKADEMIK = [
        'nama', 'program_studi', 'jenjang', 'fakultas', 'ipk', 'predikat',
        'tanggal_kelulusan', 'judul_skripsi', 'pembimbing_1', 'pembimbing_2',
        'tempat_lahir', 'tanggal_lahir',
    ];

    /** Kolom kontak: hanya diisi bila di aplikasi masih kosong (perubahan manual admin dihormati). */
    protected const KOLOM_KONTAK = ['email', 'phone'];

    /** @var array<string, ?GraduationEvent> cache acara per tanggal selama satu proses */
    protected array $events = [];

    public function __construct(protected SiakadService $siakad)
    {
    }

    // ---------------------------------------------------------------------
    // Referensi: fakultas & program studi
    // ---------------------------------------------------------------------

    /**
     * @return array{fakultas: int, program_studi: int}
     */
    public function syncReferensi(): array
    {
        $prodi = $this->siakad->fetchProgramStudi(fresh: true);
        $fakultas = $this->siakad->fetchFakultas();

        foreach ($fakultas as $attr) {
            $this->upsertFakultas($attr);
        }

        foreach ($prodi as $kode => $attr) {
            ProgramStudi::updateOrCreate(['kode' => (string) $kode], [
                'nama' => SiakadMapper::prodiName($attr['nama_program_studi'] ?? null) ?? (string) $kode,
                'nama_en' => SiakadMapper::clean($attr['nama_en_program_studi'] ?? null),
                'singkatan' => SiakadMapper::clean($attr['nama_singkat_program_studi'] ?? null),
                'id_fakultas' => is_numeric($attr['id_fakultas'] ?? null) ? (int) $attr['id_fakultas'] : null,
                'nama_fakultas' => SiakadMapper::clean($attr['nama_fakultas'] ?? null),
                'id_jenjang' => SiakadMapper::clean($attr['id_jenjang'] ?? null),
                'gelar' => SiakadMapper::clean($attr['gelar'] ?? null),
                'akreditasi' => SiakadMapper::clean($attr['akreditasi'] ?? null),
                'alamat' => SiakadMapper::clean($attr['alamat'] ?? null),
                'telepon' => SiakadMapper::clean($attr['telepon'] ?? null),
                'email' => SiakadMapper::clean($attr['email'] ?? null),
                'website' => SiakadMapper::clean($attr['website'] ?? null),
                'is_aktif' => (string) ($attr['is_aktif'] ?? '1') === '1',
            ]);
        }

        return ['fakultas' => count($fakultas), 'program_studi' => count($prodi)];
    }

    /**
     * Fakultas dicocokkan berurutan lewat: kode SIAKAD, nama yang sama, lalu nama
     * fakultas lama yang tercatat pada program studinya. Langkah terakhir menjaga
     * agar fakultas yang berganti nama di SIAKAD tidak menjadi data ganda.
     */
    protected function upsertFakultas(array $attr): Fakultas
    {
        $kode = SiakadMapper::clean($attr['kode_fakultas'] ?? $attr['id'] ?? null);
        $nama = SiakadMapper::clean($attr['nama'] ?? null) ?? (string) $kode;

        $fakultas = ($kode !== null ? Fakultas::where('kode', $kode)->first() : null)
            ?? Fakultas::where('nama', $nama)->first();

        if (! $fakultas && $kode !== null) {
            $namaLama = ProgramStudi::where('id_fakultas', $kode)->whereNotNull('nama_fakultas')->pluck('nama_fakultas');
            $fakultas = $namaLama->isNotEmpty() ? Fakultas::whereIn('nama', $namaLama)->first() : null;
        }

        $fakultas ??= new Fakultas();

        $fakultas->fill([
            'kode' => $kode,
            'nama' => $nama,
            'nama_en' => SiakadMapper::clean($attr['nama_en'] ?? null),
            'singkatan' => SiakadMapper::clean($attr['nama_singkat'] ?? null),
            'alamat' => SiakadMapper::clean($attr['alamat'] ?? null),
            'telepon' => SiakadMapper::clean($attr['telepon'] ?? null),
            'email' => SiakadMapper::clean($attr['email'] ?? null),
            'website' => SiakadMapper::clean($attr['website'] ?? null),
            'nama_pimpinan' => SiakadMapper::clean($attr['nama_pimpinan'] ?? null),
            'nip_pimpinan' => SiakadMapper::clean($attr['nip_pimpinan'] ?? null),
            'is_aktif' => (string) ($attr['is_aktif'] ?? '1') === '1',
        ])->save();

        return $fakultas;
    }

    // ---------------------------------------------------------------------
    // Acara wisuda
    // ---------------------------------------------------------------------

    /**
     * Cari acara wisuda pada tanggal yang tertera di SIAKAD; buat bila belum ada.
     * Acara baru berstatus "upcoming" dan tidak aktif. Acara yang sudah ada tidak diubah.
     *
     * @param  array  $wisuda  hasil SiakadMapper::wisuda()
     */
    public function ensureEvent(array $wisuda): ?GraduationEvent
    {
        $tanggal = $wisuda['tanggal'] ?? null;

        if (! $tanggal) {
            return null;
        }

        if (array_key_exists($tanggal, $this->events)) {
            return $this->events[$tanggal];
        }

        $event = GraduationEvent::whereDate('date', $tanggal)->orderBy('id')->first();

        if (! $event) {
            $lokasi = $wisuda['lokasi'] ?? null;

            $event = GraduationEvent::create([
                'name' => $wisuda['nama'] ?? ('Wisuda ' . $tanggal),
                'date' => $tanggal,
                'time' => $wisuda['waktu'] ?? '08:00:00',
                'location_name' => $lokasi ?? '-',
                'location_address' => $lokasi ?? '-',
                'is_active' => false,
                'status' => 'upcoming',
            ]);
        }

        return $this->events[$tanggal] = $event;
    }

    /**
     * Acara yang cocok dengan jadwal SIAKAD tanpa membuat yang baru (untuk pratinjau).
     */
    public function findEvent(array $wisuda): ?GraduationEvent
    {
        return empty($wisuda['tanggal'])
            ? null
            : GraduationEvent::whereDate('date', $wisuda['tanggal'])->orderBy('id')->first();
    }

    // ---------------------------------------------------------------------
    // Mahasiswa
    // ---------------------------------------------------------------------

    /**
     * Simpan satu baris wisudawan (hasil SiakadMapper::wisudawan()).
     *
     * @param  bool  $createEvent  buat/tautkan acara wisuda dari jadwal SIAKAD
     */
    public function upsertMahasiswa(array $row, bool $createEvent = true): Mahasiswa
    {
        $nim = (string) ($row['nim'] ?? '');

        if ($nim === '') {
            throw new \InvalidArgumentException('Data wisudawan tidak memiliki NIM.');
        }

        $mahasiswa = Mahasiswa::firstOrNew(['npm' => $nim]);
        $isNew = ! $mahasiswa->exists;

        foreach (self::KOLOM_AKADEMIK as $kolom) {
            if (($row[$kolom] ?? null) !== null && $row[$kolom] !== '') {
                $mahasiswa->{$kolom} = $row[$kolom];
            }
        }

        foreach (self::KOLOM_KONTAK as $kolom) {
            if (empty($mahasiswa->{$kolom}) && ! empty($row[$kolom])) {
                $mahasiswa->{$kolom} = $row[$kolom];
            }
        }

        // `yudisium` adalah kolom yang ditampilkan aplikasi; isinya predikat kelulusan.
        if (! empty($row['predikat'])) {
            $mahasiswa->yudisium = $row['predikat'];
        }

        $mahasiswa->nim = $nim;

        if ($isNew) {
            $mahasiswa->nama ??= '-';
            $mahasiswa->program_studi ??= '-';
            $mahasiswa->ipk ??= 0;
            // Password awal = NPM; mahasiswa wajib menggantinya saat login pertama.
            // Password akun yang sudah ada tidak pernah disentuh oleh sinkronisasi.
            $mahasiswa->password = Hash::make($nim);
        }

        // Peserta susulan tetap di acara yang dipilih admin walau periodenya di SIAKAD lebih lama.
        if ($createEvent && ! $mahasiswa->isSusulan() && ($event = $this->ensureEvent($row['wisuda'] ?? []))) {
            $mahasiswa->graduation_event_id = $event->id;
        }

        $mahasiswa->save();

        return $mahasiswa;
    }

    /**
     * Unduh foto dari server SIAKAD dan catat di data mahasiswa.
     *
     * @param  bool  $overwrite  false: lewati bila mahasiswa sudah punya foto
     * @return string 'downloaded' | 'skipped' | 'unavailable'
     */
    public function syncFoto(Mahasiswa $mahasiswa, bool $overwrite = false): string
    {
        // Foto yang sudah ada hanya diganti bila mahasiswa mengunggah foto yang lebih baru di SIFORTER.
        // Foto yang diunggah admin setelah itu lebih baru dari foto SIFORTER, jadi tidak tertimpa.
        if (! $overwrite && $mahasiswa->hasFotoWisuda()) {
            $diSiforter = $this->siakad->fotoTerbaruDiubah($mahasiswa->npm);
            $lokal = Storage::disk('public')->lastModified('graduation-photos/' . $mahasiswa->foto_wisuda);

            if ($diSiforter === null || $diSiforter <= $lokal) {
                return 'skipped';
            }
        }

        $fotoLama = $mahasiswa->foto_wisuda;
        $path = $this->siakad->downloadFoto($mahasiswa->npm);

        if (! $path) {
            return 'unavailable';
        }

        $filename = basename($path);

        // Foto lama dengan nama file berbeda (mis. hasil unggah .png) baru dihapus setelah unduhan berhasil.
        if ($fotoLama && $fotoLama !== $filename) {
            Storage::disk('public')->delete('graduation-photos/' . $fotoLama);
        }

        $mahasiswa->update(['foto_wisuda' => $filename]);

        return 'downloaded';
    }

    // ---------------------------------------------------------------------
    // Ringkasan untuk pratinjau
    // ---------------------------------------------------------------------

    /**
     * @param  list<array>  $rows  hasil SiakadService::fetchWisudawan()
     */
    public function summarize(array $rows): array
    {
        $nims = array_column($rows, 'nim');
        $existing = empty($nims) ? 0 : Mahasiswa::whereIn('npm', $nims)->count();
        $total = count($rows);
        $terisi = fn (string $kolom) => count(array_filter($rows, fn ($row) => ! empty($row[$kolom])));

        $perProdi = [];
        $jadwal = [];

        foreach ($rows as $row) {
            $kunci = trim(($row['jenjang'] ?? '') . ' ' . ($row['program_studi'] ?? '-'));
            $perProdi[$kunci] = ($perProdi[$kunci] ?? 0) + 1;

            $wisuda = $row['wisuda'] ?? [];
            if (! empty($wisuda['tanggal'])) {
                $jadwal[$wisuda['tanggal']] ??= $wisuda + ['jumlah' => 0];
                $jadwal[$wisuda['tanggal']]['jumlah']++;
            }
        }

        ksort($perProdi);
        ksort($jadwal);

        foreach ($jadwal as $tanggal => $wisuda) {
            $jadwal[$tanggal]['event'] = $this->findEvent($wisuda);
        }

        return [
            'total' => $total,
            'existing' => $existing,
            'new' => $total - $existing,
            'per_prodi' => $perProdi,
            'jadwal' => array_values($jadwal),
            'kelengkapan' => [
                'Judul tugas akhir' => $terisi('judul_skripsi'),
                'Pembimbing' => $terisi('pembimbing_1'),
                'Fakultas' => $terisi('fakultas'),
                'Email' => $terisi('email'),
                'No. HP' => $terisi('phone'),
                'Tempat/tanggal lahir' => $terisi('tanggal_lahir'),
            ],
            'tanpa_jadwal' => count(array_filter($rows, fn ($row) => empty($row['wisuda']['tanggal']))),
            'tidak_ikut_wisuda' => count(array_filter($rows, fn ($row) => ($row['ikut_wisuda'] ?? true) === false)),
            'lama_tidak_di_periode_ini' => empty($nims)
                ? Mahasiswa::count()
                : Mahasiswa::whereNotIn('npm', $nims)->count(),
        ];
    }
}
