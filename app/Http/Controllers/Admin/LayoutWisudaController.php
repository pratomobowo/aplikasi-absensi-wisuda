<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GraduationEvent;
use App\Models\LayoutWisuda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Layout (PDF atau gambar) untuk halaman publik Layout Wisuda, satu berkas per acara.
 */
class LayoutWisudaController extends Controller
{
    public function index(Request $request)
    {
        $events = GraduationEvent::query()->with('layoutWisuda')->orderByDesc('date')->get();

        $acara = $events->firstWhere('id', (int) $request->query('acara'))
            ?? $events->firstWhere('id', GraduationEvent::publik()?->id)
            ?? $events->first();

        return view('admin.layout-wisuda.index', [
            'events' => $events,
            'acara' => $acara,
            'layout' => $acara?->layoutWisuda,
            'tanpaAcara' => LayoutWisuda::whereNull('graduation_event_id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'graduation_event_id' => ['required', 'exists:graduation_events,id'],
            'berkas' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:512000'],
            'title' => ['nullable', 'string', 'max:255'],
        ], [], ['graduation_event_id' => 'acara', 'berkas' => 'file layout']);

        $acara = GraduationEvent::findOrFail($request->integer('graduation_event_id'));
        $disk = Storage::disk('public');
        $layout = $acara->layoutWisuda;
        $file = $request->file('berkas');
        $ekstensi = match ($file->guessExtension()) {
            'jpeg', 'jpg' => 'jpg',
            'png' => 'png',
            'webp' => 'webp',
            default => 'pdf',
        };

        if ($layout && $layout->filename && $disk->exists('layout-wisuda/'.$layout->filename)) {
            $disk->delete('layout-wisuda/'.$layout->filename);
        }

        $filename = 'layout-'.$acara->id.'-'.time().'.'.$ekstensi;
        $file->storeAs('layout-wisuda', $filename, 'public');

        LayoutWisuda::updateOrCreate(['graduation_event_id' => $acara->id], [
            'title' => $request->filled('title') ? $request->string('title')->trim()->toString() : 'Layout '.$acara->name,
            'filename' => $filename,
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
        ]);

        return redirect()
            ->route('admin.layout-wisuda.index', ['acara' => $acara->id])
            ->with('success', 'Layout untuk '.$acara->name.' tersimpan.');
    }

    public function destroy(LayoutWisuda $layout)
    {
        $disk = Storage::disk('public');

        if ($disk->exists('layout-wisuda/'.$layout->filename)) {
            $disk->delete('layout-wisuda/'.$layout->filename);
        }

        $acaraId = $layout->graduation_event_id;
        $layout->delete();

        return redirect()
            ->route('admin.layout-wisuda.index', array_filter(['acara' => $acaraId]))
            ->with('success', 'Layout wisuda dihapus.');
    }
}
