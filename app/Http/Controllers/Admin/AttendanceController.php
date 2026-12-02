<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\GraduationEvent;
use App\Models\TamuUndangan;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    /**
     * Log kehadiran: scan wisudawan dan kehadiran tamu undangan dalam satu daftar, terbaru di atas.
     */
    public function index(Request $request)
    {
        $wisudawan = Attendance::notArchived();
        $tamu = TamuUndangan::query()->whereNotNull('hadir_at');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $wisudawan->whereHas('graduationTicket.mahasiswa', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%");
            });
            $tamu->where('nama', 'like', "%{$search}%");
        }

        if ($request->filled('graduation_event_id')) {
            $wisudawan->whereHas('graduationTicket', function ($q) use ($request) {
                $q->where('graduation_event_id', $request->input('graduation_event_id'));
            });
            $tamu->where('graduation_event_id', $request->input('graduation_event_id'));
        }

        // Role "tamu" hanya menampilkan tamu; role lain hanya menampilkan scan wisudawan.
        if ($request->input('role') === 'tamu') {
            $wisudawan->whereRaw('1 = 0');
        } elseif ($request->filled('role')) {
            $wisudawan->where('role', $request->input('role'));
            $tamu->whereRaw('1 = 0');
        }

        if ($request->filled('scanned_from')) {
            $wisudawan->whereDate('scanned_at', '>=', $request->input('scanned_from'));
            $tamu->whereDate('hadir_at', '>=', $request->input('scanned_from'));
        }

        if ($request->filled('scanned_until')) {
            $wisudawan->whereDate('scanned_at', '<=', $request->input('scanned_until'));
            $tamu->whereDate('hadir_at', '<=', $request->input('scanned_until'));
        }

        if ($request->filled('scanned_by')) {
            $wisudawan->where('scanned_by', $request->input('scanned_by'));
            $tamu->where('scanned_by', $request->input('scanned_by'));
        }

        // Dua sumber digabung lewat UNION supaya urutan waktu dan nomor halaman tetap benar.
        $attendances = $wisudawan->toBase()
            ->select([DB::raw("'wisudawan' as jenis"), 'attendances.id', 'attendances.scanned_at as waktu'])
            ->unionAll(
                $tamu->toBase()->select([DB::raw("'tamu' as jenis"), 'tamu_undangans.id', 'tamu_undangans.hadir_at as waktu'])
            )
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $attendances->setCollection($this->barisLog($attendances->getCollection()));

        $events = GraduationEvent::where('status', '!=', 'completed')->pluck('name', 'id');

        return view('admin.attendance.index', compact('attendances', 'events'));
    }

    /**
     * Ubah baris gabungan (jenis + id) menjadi baris siap tampil beserta modelnya.
     */
    private function barisLog(Collection $baris): Collection
    {
        $id = $baris->groupBy('jenis')->map(fn (Collection $kelompok) => $kelompok->pluck('id'));

        $scan = Attendance::with(['graduationTicket.mahasiswa', 'graduationTicket.graduationEvent', 'scannedBy'])
            ->findMany($id->get('wisudawan', []))
            ->keyBy('id');
        $tamu = TamuUndangan::with(['graduationEvent', 'scanner'])
            ->findMany($id->get('tamu', []))
            ->keyBy('id');

        return $baris->map(function ($item) use ($scan, $tamu) {
            if ($item->jenis === 'tamu') {
                $model = $tamu->get($item->id);

                return $model ? (object) [
                    'jenis' => 'tamu',
                    'nama' => $model->nama,
                    'keterangan' => $model->jabatan ?: $model->instansi,
                    'role' => 'tamu',
                    'acara' => $model->graduationEvent?->name,
                    'waktu' => $model->hadir_at,
                    'petugas' => $model->scanner?->name,
                    'model' => $model,
                ] : null;
            }

            $model = $scan->get($item->id);

            return $model ? (object) [
                'jenis' => 'wisudawan',
                'nama' => $model->graduationTicket?->mahasiswa?->nama,
                'keterangan' => $model->graduationTicket?->mahasiswa?->npm,
                'role' => $model->role,
                'acara' => $model->graduationTicket?->graduationEvent?->name,
                'waktu' => $model->scanned_at,
                'petugas' => $model->scannedBy?->name,
                'model' => $model,
            ] : null;
        })->filter()->values();
    }

    public function manual(Request $request)
    {
        $request->validate([
            'nim' => ['required', 'string'],
        ]);

        $service = app(AttendanceService::class);
        
        // Hardcode role as mahasiswa
        $result = $service->recordManualAttendance(
            $request->input('nim'),
            null,
            $request->user()
        );

        if ($result['success']) {
            return redirect()->route('admin.attendance.index')
                ->with('success', $result['message']);
        }

        return redirect()->route('admin.attendance.index')
            ->with('error', $result['message']);
    }

    public function destroy(Attendance $attendance)
    {
        $nama = $attendance->graduationTicket->mahasiswa->nama ?? 'Unknown';
        $attendance->delete();

        return redirect()->route('admin.attendance.index')
            ->with('success', "Kehadiran {$nama} berhasil dihapus.");
    }
}