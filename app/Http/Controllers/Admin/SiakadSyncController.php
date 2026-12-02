<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncSiakadJob;
use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Services\SiakadService;
use App\Services\SiakadSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SiakadSyncController extends Controller
{
    /** Berapa lama hasil pratinjau disimpan sebelum harus diambil ulang (menit). */
    private const PREVIEW_TTL_MINUTES = 30;

    /**
     * Batas waktu pengambilan data untuk pratinjau (detik). Server memutus request
     * web setelah ~100 detik, jadi harus selesai sebelum itu.
     */
    private const PREVIEW_BUDGET_SECONDS = 75;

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

        return view('admin.siakad-sync.index', compact('stats', 'periodeList', 'periodeError', 'referensi'));
    }

    public function preview(Request $request, SiakadService $siakad, SiakadSyncService $sync)
    {
        $request->validate([
            'periode' => ['required', 'string', 'regex:/^\d{5}$/'],
        ]);

        $periode = $request->input('periode');

        // Satu periode besar membutuhkan sekitar 30 request ke SIAKAD.
        @set_time_limit(95);

        try {
            $rows = $siakad->within(self::PREVIEW_BUDGET_SECONDS)->fetchWisudawan($periode);
        } catch (\Throwable $e) {
            return redirect()->route('admin.siakad-sync.index')
                ->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        if (empty($rows)) {
            return redirect()->route('admin.siakad-sync.index')
                ->with('error', 'Tidak ada data kelulusan di SIAKAD untuk periode ' . $periode);
        }

        Cache::put($this->previewKey($request, $periode), [
            'rows' => $rows,
            'missing' => $siakad->sumberGagal(),
        ], now()->addMinutes(self::PREVIEW_TTL_MINUTES));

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
            'warnings' => $siakad->warnings(),
            'ttlMinutes' => self::PREVIEW_TTL_MINUTES,
        ]);
    }

    public function sync(Request $request)
    {
        $request->validate([
            'periode' => ['required', 'string', 'regex:/^\d{5}$/'],
        ]);

        $periode = $request->input('periode');
        $preview = Cache::pull($this->previewKey($request, $periode));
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

    private function previewKey(Request $request, string $periode): string
    {
        return "siakad_preview_{$request->user()->id}_{$periode}";
    }
}
