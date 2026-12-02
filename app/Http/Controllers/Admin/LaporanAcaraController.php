<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanAcaraExport;
use App\Http\Controllers\Controller;
use App\Models\GraduationEvent;
use App\Services\LaporanAcaraService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Browsershot\Browsershot;

/**
 * Laporan per acara wisuda: wisudawan, tamu undangan, dan konsumsi di satu halaman,
 * dengan unduhan Excel dan PDF.
 */
class LaporanAcaraController extends Controller
{
    public function index(Request $request, LaporanAcaraService $service)
    {
        $events = GraduationEvent::orderByDesc('date')->get();
        $event = $events->firstWhere('id', (int) $request->input('graduation_event_id'))
            ?? GraduationEvent::utamaDari($events);

        if (! $event) {
            return view('admin.laporan.index', ['events' => $events, 'event' => null]);
        }

        $tab = $request->input('tab') === 'tamu' ? 'tamu' : 'wisudawan';
        $filter = $request->only(['status', 'prodi', 'search']);
        $ringkasan = $service->ringkasan($event);

        return view('admin.laporan.index', [
            'events' => $events,
            'event' => $event,
            'tab' => $tab,
            'ringkasan' => $ringkasan,
            'wisudawan' => $tab === 'wisudawan'
                ? $service->wisudawanTersaring($event, $filter)->paginate(50)->withQueryString()
                : null,
            'tamu' => $tab === 'tamu'
                ? $service->tamuTersaring($event, $filter)->paginate(50)->withQueryString()
                : null,
        ]);
    }

    public function export(Request $request, LaporanAcaraService $service)
    {
        $event = $this->acara($request);

        return Excel::download(
            new LaporanAcaraExport($service->susun($event)),
            $this->namaBerkas($event).'.xlsx'
        );
    }

    public function pdf(Request $request, LaporanAcaraService $service)
    {
        $event = $this->acara($request);

        $html = view('pdf.laporan-acara', $service->susun($event) + [
            'denganDaftarWisudawan' => $request->boolean('daftar'),
            'dicetakOleh' => $request->user()?->name,
        ])->render();

        $footer = '<div style="width:100%;font-size:8px;color:#6b635a;text-align:center;font-family:\'Liberation Sans\',Arial,sans-serif;">'
            .e($event->name).' &middot; Halaman <span class="pageNumber"></span> dari <span class="totalPages"></span></div>';

        // PDF dibuat di memori dan langsung dikirim; tidak disimpan di folder publik.
        $pdf = Browsershot::html($html)
            ->format('A4')
            ->showBackground()
            ->margins(12, 14, 16, 14)
            ->showBrowserHeaderAndFooter()
            ->hideHeader()
            ->footerHtml($footer)
            ->noSandbox()
            ->timeout(180)
            ->pdf();

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->namaBerkas($event).'.pdf"',
        ]);
    }

    private function acara(Request $request): GraduationEvent
    {
        return GraduationEvent::findOrFail((int) $request->input('graduation_event_id'));
    }

    private function namaBerkas(GraduationEvent $event): string
    {
        return 'Laporan-'.Str::slug($event->name).'-'.now()->format('Y-m-d-His');
    }
}
