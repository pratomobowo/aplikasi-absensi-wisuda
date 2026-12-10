<?php

namespace App\Http\Controllers\Admin;

use App\Exports\TamuUndanganExport;
use App\Exports\TamuUndanganTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\TamuUndanganImport;
use App\Models\GraduationEvent;
use App\Models\TamuUndangan;
use App\Services\TamuUndanganService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class TamuUndanganController extends Controller
{
    public function index(Request $request, TamuUndanganService $service)
    {
        $events = GraduationEvent::orderByDesc('date')->get();
        $event = $this->acaraDipilih($request, $events);

        $tamus = $event
            ? $this->filtered($request, $event)->orderBy('kategori')->orderBy('nama')->paginate(25)->withQueryString()
            : null;

        return view('admin.tamu-undangan.index', [
            'events' => $events,
            'event' => $event,
            'tamus' => $tamus,
            'stats' => $event ? $service->statistik($event) : null,
        ]);
    }

    public function create(Request $request)
    {
        $events = GraduationEvent::orderByDesc('date')->get();

        return view('admin.tamu-undangan.form', [
            'tamu' => new TamuUndangan(['graduation_event_id' => $this->acaraDipilih($request, $events)?->id, 'kategori' => 'pejabat']),
            'events' => $events,
        ]);
    }

    public function store(Request $request)
    {
        $tamu = TamuUndangan::create($this->validated($request));

        return redirect()->route('admin.tamu-undangan.index', ['graduation_event_id' => $tamu->graduation_event_id])
            ->with('success', "Tamu {$tamu->nama} berhasil ditambahkan.");
    }

    public function edit(TamuUndangan $tamu)
    {
        return view('admin.tamu-undangan.form', [
            'tamu' => $tamu,
            'events' => GraduationEvent::orderByDesc('date')->get(),
        ]);
    }

    public function update(Request $request, TamuUndangan $tamu)
    {
        $tamu->update($this->validated($request));

        return redirect()->route('admin.tamu-undangan.index', ['graduation_event_id' => $tamu->graduation_event_id])
            ->with('success', "Data {$tamu->nama} berhasil diperbarui.");
    }

    public function destroy(TamuUndangan $tamu)
    {
        $eventId = $tamu->graduation_event_id;
        $tamu->delete();

        return redirect()->route('admin.tamu-undangan.index', ['graduation_event_id' => $eventId])
            ->with('success', 'Tamu undangan berhasil dihapus. Tautan dan QR undangannya tidak berlaku lagi.');
    }

    /**
     * Tandai hadir atau batalkan kehadiran secara manual (mis. tamu lupa membawa undangan).
     */
    public function hadir(Request $request, TamuUndangan $tamu, TamuUndanganService $service)
    {
        if ($request->boolean('batal')) {
            $service->batalkanHadir($tamu);
            $pesan = "Kehadiran {$tamu->nama} dibatalkan.";
        } else {
            $pesan = $service->tandaiHadir($tamu, $request->user())
                ? "{$tamu->nama} ditandai hadir."
                : "{$tamu->nama} sudah tercatat hadir sebelumnya.";
        }

        return back()->with('success', $pesan);
    }

    public function import(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv'],
            'graduation_event_id' => ['required', 'integer', 'exists:graduation_events,id'],
        ]);

        $import = new TamuUndanganImport((int) $data['graduation_event_id']);
        Excel::import($import, $request->file('file'));

        $pesan = "Import selesai: {$import->dibuat} tamu baru, {$import->diperbarui} diperbarui.";
        $redirect = redirect()->route('admin.tamu-undangan.index', ['graduation_event_id' => $data['graduation_event_id']]);

        if (! empty($import->gagal)) {
            return $redirect->with('success', $pesan)
                ->with('error', 'Catatan import: ' . implode('; ', array_slice($import->gagal, 0, 10))
                    . (count($import->gagal) > 10 ? '; dan ' . (count($import->gagal) - 10) . ' lainnya' : ''));
        }

        return $redirect->with('success', $pesan);
    }

    public function export(Request $request)
    {
        $event = GraduationEvent::findOrFail((int) $request->input('graduation_event_id'));

        return Excel::download(
            new TamuUndanganExport($this->filtered($request, $event)),
            'Tamu-Undangan-' . Str::slug($event->name) . '-' . now()->format('Y-m-d-His') . '.xlsx'
        );
    }

    public function template()
    {
        return Excel::download(new TamuUndanganTemplateExport, 'template-tamu-undangan.xlsx');
    }

    /**
     * Acara dari parameter, atau acara utama (aktif / terdekat) bila tidak dipilih.
     */
    private function acaraDipilih(Request $request, $events): ?GraduationEvent
    {
        return $events->firstWhere('id', (int) $request->input('graduation_event_id'))
            ?? GraduationEvent::utamaDari($events);
    }

    private function filtered(Request $request, GraduationEvent $event)
    {
        $query = TamuUndangan::where('graduation_event_id', $event->id);

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->input('kategori'));
        }

        if ($request->filled('kelas_kursi')) {
            $query->where('kelas_kursi', $request->input('kelas_kursi'));
        }

        if ($request->input('status') === 'hadir') {
            $query->whereNotNull('hadir_at');
        } elseif ($request->input('status') === 'belum') {
            $query->whereNull('hadir_at');
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('jabatan', 'like', "%{$search}%")
                    ->orWhere('instansi', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'graduation_event_id' => ['required', 'integer', 'exists:graduation_events,id'],
            'nama' => ['required', 'string', 'max:255'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'instansi' => ['nullable', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(array_keys(TamuUndangan::KATEGORI))],
            'kelas_kursi' => ['nullable', Rule::in(array_keys(TamuUndangan::KELAS_KURSI))],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
