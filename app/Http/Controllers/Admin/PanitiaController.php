<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GraduationEvent;
use App\Models\Panitia;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Panitia per acara wisuda. Orangnya ditambahkan lewat pencarian SIAKAD
 * (komponen Livewire TambahPanitia); di sini daftar, ubah peran, dan hapus.
 */
class PanitiaController extends Controller
{
    public function index(Request $request)
    {
        $events = GraduationEvent::orderByDesc('date')->get();
        $event = $events->firstWhere('id', (int) $request->input('graduation_event_id'))
            ?? GraduationEvent::utamaDari($events);

        $panitia = $event
            ? Panitia::with('user')->where('graduation_event_id', $event->id)->orderBy('nama')->get()
            : collect();

        return view('admin.panitia.index', [
            'events' => $events,
            'event' => $event,
            'panitia' => $panitia,
        ]);
    }

    public function update(Request $request, Panitia $panitia)
    {
        $data = $request->validate([
            'peran' => ['required', Rule::in(array_keys(Panitia::PERAN))],
            'tugas' => ['nullable', 'string', 'max:255'],
        ]);

        $panitia->update($data);

        return back()->with('success', "Data panitia {$panitia->nama} diperbarui.");
    }

    public function destroy(Panitia $panitia)
    {
        $panitia->delete();

        return back()->with('success', "{$panitia->nama} dihapus dari panitia. Aksesnya langsung berakhir.");
    }
}
