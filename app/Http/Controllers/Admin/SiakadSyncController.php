<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\PreviewSiakadJob;
use App\Jobs\SyncSiakadJob;
use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\Pengaturan;
use App\Models\ProgramStudi;
use App\Services\SiakadService;
use App\Services\SiakadSyncService;
use App\Services\SyncOtomatis;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SiakadSyncController extends Controller
{
    public function index()
    {
        $mahasiswas = Mahasiswa::all(['id', 'npm', 'foto_wisuda']);
        $withPhoto = $mahasiswas->filter(fn (Mahasiswa $mhs) => $mhs->hasFotoWisuda())->count();

        $stats = [
            'total_mahasiswa' => $mahasiswas->count(),
            'with_photo' => $withPhoto,
            'without_photo' => $mahasiswas->count() - $withPhoto,
            'by_prodi' => Mahasiswa::selectRaw('program_studi, count(*) as total')
                ->groupBy('program_studi')
                ->orderBy('total', 'desc')
                ->get(),
        ];

        [$periodeList, $periodeError] = $this->daftarPeriode();

        $referensi = [
            'tersedia' => Schema::hasTable('fakultases') && Schema::hasTable('program_studis'),
            'fakultas' => 0,
            'program_studi' => 0,
            'terakhir' => null,
        ];

        if ($referensi['tersedia']) {
            $referensi['fakultas'] = Fakultas::count();
            $referensi['program_studi'] = ProgramStudi::count();
            $referensi['terakhir'] = ProgramStudi::max('updated_at');
        }

        $otomatis = SyncOtomatis::status();

        return view('admin.siakad-sync.index', compact('stats', 'periodeList', 'periodeError', 'referensi', 'otomatis'));
    }

    /** Simpan pengaturan sync otomatis (aktif dan periode). */
    public function otomatis(Request $request)
    {
        $data = $request->validate([
            'aktif' => ['nullable', 'boolean'],
            'periode_otomatis' => ['nullable', 'required_if_accepted:aktif', 'regex:/^\d{5}$/'],
        ], [
            'periode_otomatis.required_if_accepted' => 'Pilih periode yang akan disinkronkan otomatis',
            'periode_otomatis.regex' => 'Kode periode harus 5 digit, misalnya 20252',
        ]);

        $aktif = $request->boolean('aktif');

        Pengaturan::simpan([
            SyncOtomatis::AKTIF => $aktif ? '1' : '0',
            SyncOtomatis::PERIODE => $data['periode_otomatis'] ?? SyncOtomatis::status()['periode'],
        ]);

        return redirect()->route('admin.siakad-sync.index')->with('success', $aktif
            ? 'Sync otomatis aktif untuk periode ' . $data['periode_otomatis'] . '.'
            : 'Sync otomatis dimatikan.');
    }

    /**
     * Mulai pratinjau di background, lalu arahkan ke halaman yang menunggu hasilnya.
     * Klik ulang selama pratinjau periode yang sama masih berjalan tidak memulai yang baru.
     */
    public function preview(Request $request)
    {
        $request->validate([
            'periode' => ['required', 'string', 'regex:/^\d{5}$/'],
        ]);

        $periode = $request->input('periode');
        $userId = $request->user()->id;
        $aktif = Cache::get(PreviewSiakadJob::aktifKey($userId, $periode));

        if ($aktif && in_array(PreviewSiakadJob::status($aktif)['status'] ?? null, ['queued', 'running'], true)) {
            return redirect()->route('admin.siakad-sync.pratinjau', ['job_id' => $aktif]);
        }

        $jobId = Str::uuid()->toString();

        Cache::put(PreviewSiakadJob::aktifKey($userId, $periode), $jobId, now()->addMinutes(10));
        PreviewSiakadJob::tulisStatus($jobId, [
            'status' => 'queued',
            'pesan' => 'Menunggu giliran…',
            'user_id' => $userId,
            'periode' => $periode,
            'selesai' => 0,
            'total' => 0,
        ]);

        PreviewSiakadJob::dispatch($jobId, $userId, $periode);

        return redirect()->route('admin.siakad-sync.pratinjau', ['job_id' => $jobId]);
    }

    /**
     * Halaman pratinjau: menunggu selama data masih diambil, lalu menampilkan hasilnya.
     * Permintaan JSON mengembalikan status untuk polling.
     */
    public function pratinjau(Request $request, string $jobId, SiakadSyncService $sync)
    {
        $status = PreviewSiakadJob::status($jobId);
        $milikSendiri = $status && (int) ($status['user_id'] ?? 0) === (int) $request->user()->id;

        if ($request->wantsJson()) {
            return $milikSendiri
                ? response()->json(Arr::only($status, ['status', 'pesan', 'periode', 'selesai', 'total', 'percentage', 'durasi', 'updated_at']))
                : response()->json(['status' => 'missing'], 404);
        }

        if (! $milikSendiri) {
            return redirect()->route('admin.siakad-sync.index')
                ->with('error', 'Pratinjau tidak ditemukan atau sudah kedaluwarsa. Silakan lakukan pratinjau ulang.');
        }

        $periode = $status['periode'];

        if ($status['status'] === 'failed') {
            return redirect()->route('admin.siakad-sync.index')
                ->withInput(['periode' => $periode])
                ->with('error', $status['pesan'] ?? 'Gagal mengambil data dari SIAKAD.');
        }

        if ($status['status'] !== 'done') {
            return view('admin.siakad-sync.pratinjau-proses', compact('jobId', 'status', 'periode'));
        }

        $data = Cache::get(PreviewSiakadJob::dataKey($request->user()->id, $periode));
        $rows = $data['rows'] ?? null;

        if (empty($rows) || ! is_array($rows)) {
            return redirect()->route('admin.siakad-sync.index')
                ->withInput(['periode' => $periode])
                ->with('error', 'Data pratinjau sudah kedaluwarsa atau sudah disimpan. Silakan lakukan pratinjau ulang.');
        }

        $existing = Mahasiswa::whereIn('npm', array_column($rows, 'nim'))
            ->get(['npm', 'foto_wisuda'])
            ->keyBy('npm');

        $previewData = array_map(fn (array $row) => $row + [
            'exists' => $existing->has($row['nim']),
            'has_photo' => (bool) optional($existing->get($row['nim']))->foto_wisuda,
        ], array_slice($rows, 0, 20));

        return view('admin.siakad-sync.preview', [
            'periode' => $periode,
            'previewData' => $previewData,
            'summary' => $sync->summarize($rows),
            'warnings' => $data['warnings'] ?? [],
            'ttlMinutes' => PreviewSiakadJob::TTL_MENIT,
            'durasi' => $data['durasi'] ?? null,
        ]);
    }

    public function sync(Request $request)
    {
        $request->validate([
            'periode' => ['required', 'string', 'regex:/^\d{5}$/'],
        ]);

        $periode = $request->input('periode');
        $preview = Cache::pull(PreviewSiakadJob::dataKey($request->user()->id, $periode));
        $rows = $preview['rows'] ?? null;

        if (empty($rows) || ! is_array($rows)) {
            return redirect()->route('admin.siakad-sync.index')
                ->with('error', 'Data pratinjau sudah kedaluwarsa. Silakan lakukan pratinjau ulang.');
        }

        $jobId = Str::uuid()->toString();
        $options = [
            'download_photo' => $request->boolean('download_photo'),
            'overwrite_photo' => $request->boolean('overwrite_photo'),
            'create_event' => $request->boolean('create_event'),
            // Sumber pelengkap yang gagal saat pratinjau disusulkan oleh job di background.
            'lengkapi' => array_values($preview['missing'] ?? []),
        ];

        Cache::put(SyncSiakadJob::dataKey($jobId), $rows, now()->addHours(6));

        Log::info('Siakad Sync: Dispatching job', [
            'job_id' => $jobId,
            'periode' => $periode,
            'data_count' => count($rows),
        ] + $options);

        SyncSiakadJob::dispatch($jobId, $periode, $options);

        return redirect()->route('admin.siakad-sync.progress', ['job_id' => $jobId]);
    }

    public function syncSingle(Request $request, SiakadService $siakad, SiakadSyncService $sync)
    {
        $request->validate([
            'nim' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9.\-]+$/'],
        ]);

        $nim = trim($request->input('nim'));
        $result = ['success' => false, 'nim' => $nim];

        try {
            $row = $siakad->fetchWisudawanByNim($nim);

            if (! $row) {
                $result['message'] = 'Data kelulusan tidak ditemukan di SIAKAD';
            } else {
                $mahasiswa = $sync->upsertMahasiswa($row, $request->boolean('create_event'));

                $result = [
                    'success' => true,
                    'nim' => $nim,
                    'nama' => $mahasiswa->nama,
                    'message' => $mahasiswa->wasRecentlyCreated ? 'Data baru ditambahkan' : 'Data diperbarui',
                ];

                if ($request->boolean('download_photo')) {
                    $result['photo_downloaded'] = $sync->syncFoto($mahasiswa, overwrite: true) === 'downloaded';
                }
            }
        } catch (\Throwable $e) {
            $result['message'] = 'Gagal sync';
            $result['error'] = $e->getMessage();
        }

        return redirect()->route('admin.siakad-sync.index')->with('sync_single_result', $result);
    }

    public function syncReferensi(SiakadSyncService $sync)
    {
        try {
            $hasil = $sync->syncReferensi();
        } catch (\Throwable $e) {
            return redirect()->route('admin.siakad-sync.index')
                ->with('error', 'Gagal memperbarui referensi: ' . $e->getMessage());
        }

        return redirect()->route('admin.siakad-sync.index')
            ->with('success', "Referensi diperbarui dari SIAKAD: {$hasil['fakultas']} fakultas, {$hasil['program_studi']} program studi.");
    }

    public function progress(Request $request, string $jobId)
    {
        $progress = Cache::get(SyncSiakadJob::progressKey($jobId));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($progress ?? [
                'current' => 0,
                'total' => 0,
                'percentage' => 0,
                'status' => 'Starting...',
            ]);
        }

        return view('admin.siakad-sync.progress', compact('jobId', 'progress'));
    }

    /**
     * Daftar periode terbaru dari SIAKAD (tersimpan di cache 6 jam). Bila SIAKAD
     * tidak bisa dihubungi, halaman tetap tampil dengan isian periode manual dan
     * percobaan berikutnya ditunda dua menit supaya halaman tidak ikut lambat.
     *
     * @return array{0: list<array{id: string, nama: string}>, 1: ?string}
     */
    private function daftarPeriode(): array
    {
        if ($error = Cache::get('siakad:periode:error')) {
            return [[], $error];
        }

        $maxAttempts = config('services.siakad.max_attempts', 4);

        try {
            config(['services.siakad.max_attempts' => 1]);

            // Periode masa depan yang sudah disiapkan di SIAKAD tidak relevan untuk kelulusan.
            $batas = ((int) now()->format('Y') + 1) . '9';

            $periode = array_values(array_filter(
                app(SiakadService::class)->fetchPeriode(),
                fn (array $item) => $item['id'] <= $batas
            ));

            return [array_slice($periode, 0, 12), null];
        } catch (\Throwable $e) {
            Cache::put('siakad:periode:error', $e->getMessage(), now()->addMinutes(2));

            return [[], $e->getMessage()];
        } finally {
            config(['services.siakad.max_attempts' => $maxAttempts]);
        }
    }
}
