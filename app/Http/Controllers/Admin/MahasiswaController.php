<?php

namespace App\Http\Controllers\Admin;

use App\Exports\MahasiswaExport;
use App\Exports\MahasiswaTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMahasiswaRequest;
use App\Http\Requests\UpdateMahasiswaRequest;
use App\Imports\MahasiswaImport;
use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        // Tiket dimuat untuk menampilkan acara pada data lama yang belum ditautkan.
        $query = $this->filtered($request)->with(['graduationEvent', 'susulanDariEvent', 'graduationTickets.graduationEvent']);

        $mahasiswas = $query->latest()->paginate(20)->withQueryString();
        $programStudis = Mahasiswa::distinct()->orderBy('program_studi')->pluck('program_studi', 'program_studi');

        // Semua acara, termasuk yang sudah selesai: data wisudawan lama tetap bisa dibuka.
        $events = GraduationEvent::orderByDesc('date')->get();

        $jumlahPerAcara = $events->mapWithKeys(
            fn (GraduationEvent $event) => [$event->id => Mahasiswa::pesertaAcara($event)->count()]
        );
        $jumlahTanpaAcara = Mahasiswa::tanpaAcara()->count();

        return view('admin.mahasiswa.index', compact('mahasiswas', 'programStudis', 'events', 'jumlahPerAcara', 'jumlahTanpaAcara'));
    }

    /**
     * Query mahasiswa sesuai filter halaman daftar (dipakai juga oleh export).
     */
    private function filtered(Request $request)
    {
        $query = Mahasiswa::query();

        if ($request->input('graduation_event_id') === 'none') {
            $query->tanpaAcara();
        } elseif ($request->filled('graduation_event_id')) {
            $query->pesertaAcara((int) $request->input('graduation_event_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('npm', 'like', "%{$search}%")
                  ->orWhere('nama', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('program_studi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('program_studi')) {
            $query->where('program_studi', $request->input('program_studi'));
        }

        if ($request->boolean('susulan')) {
            $query->susulan();
        }

        return $query;
    }

    public function create()
    {
        return view('admin.mahasiswa.create', ['events' => GraduationEvent::orderByDesc('date')->get()]);
    }

    public function store(StoreMahasiswaRequest $request)
    {
        $data = $request->validated();
        // Default password = NPM
        $data['password'] = bcrypt($data['password'] ?? $data['npm']);

        if ($request->hasFile('foto_wisuda')) {
            $path = $request->file('foto_wisuda')->store('graduation-photos', 'public');
            $data['foto_wisuda'] = basename($path);
        }

        Mahasiswa::create($data);

        return redirect()->route('admin.mahasiswa.index')->with('success', 'Mahasiswa berhasil ditambahkan.');
    }

    public function edit(Mahasiswa $mahasiswa)
    {
        return view('admin.mahasiswa.edit', ['mahasiswa' => $mahasiswa, 'events' => GraduationEvent::orderByDesc('date')->get()]);
    }

    public function update(UpdateMahasiswaRequest $request, Mahasiswa $mahasiswa)
    {
        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        } else {
            unset($data['password']);
        }

        if ($request->hasFile('foto_wisuda')) {
            if ($mahasiswa->foto_wisuda) {
                Storage::disk('public')->delete('graduation-photos/' . $mahasiswa->foto_wisuda);
            }
            $path = $request->file('foto_wisuda')->store('graduation-photos', 'public');
            $data['foto_wisuda'] = basename($path);
        }

        $mahasiswa->update($data);

        return redirect()->route('admin.mahasiswa.index')->with('success', 'Mahasiswa berhasil diperbarui.');
    }

    public function destroy(Mahasiswa $mahasiswa)
    {
        if ($mahasiswa->foto_wisuda) {
            Storage::disk('public')->delete('graduation-photos/' . $mahasiswa->foto_wisuda);
        }

        $mahasiswa->delete();

        return redirect()->route('admin.mahasiswa.index')->with('success', 'Mahasiswa berhasil dihapus.');
    }

    public function resetPassword(Mahasiswa $mahasiswa)
    {
        $mahasiswa->update([
            'password' => bcrypt($mahasiswa->npm),
            'password_changed_at' => null,
        ]);

        return redirect()->route('admin.mahasiswa.index')->with('success', "Password {$mahasiswa->nama} berhasil direset ke NPM.");
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv'],
            'graduation_event_id' => ['nullable', 'integer', 'exists:graduation_events,id'],
        ]);

        $eventId = $request->filled('graduation_event_id') ? (int) $request->input('graduation_event_id') : null;

        Excel::import(new MahasiswaImport($eventId), $request->file('file'));

        return redirect()->route('admin.mahasiswa.index')->with('success', 'Data mahasiswa berhasil diimport.');
    }

    public function export(Request $request)
    {
        $fileName = 'Mahasiswa-' . now()->format('Y-m-d-His') . '.xlsx';
        // Export mengikuti filter yang sedang dipakai di halaman daftar (acara, prodi, pencarian).
        $eventId = ctype_digit((string) $request->input('graduation_event_id')) ? (int) $request->input('graduation_event_id') : null;

        return Excel::download(new MahasiswaExport($this->filtered($request), $eventId), $fileName);
    }

    public function downloadTemplate()
    {
        return Excel::download(new MahasiswaTemplateExport, 'template-mahasiswa.xlsx');
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return redirect()->route('admin.mahasiswa.index')->with('error', 'Tidak ada data yang dipilih.');
        }

        $count = 0;
        foreach ($ids as $id) {
            $mahasiswa = Mahasiswa::find($id);
            if ($mahasiswa) {
                if ($mahasiswa->foto_wisuda) {
                    Storage::disk('public')->delete('graduation-photos/' . $mahasiswa->foto_wisuda);
                }
                $mahasiswa->delete();
                $count++;
            }
        }

        return redirect()->route('admin.mahasiswa.index')->with('success', "{$count} data wisudawan berhasil dihapus.");
    }
}