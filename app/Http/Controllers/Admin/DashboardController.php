<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\GraduationEvent;
use App\Models\GraduationTicket;
use App\Models\Mahasiswa;

class DashboardController extends Controller
{
    public function index()
    {
        $activeEvent = GraduationEvent::where('status', 'active')->orderByDesc('date')->first();

        // Acara yang belum selesai, terdekat lebih dulu, beserta angka progresnya.
        $events = GraduationEvent::where('status', '!=', 'completed')
            ->withCount([
                'peserta as peserta_count',
                'graduationTickets as tickets_count' => fn ($q) => $q->whereNull('archived_at'),
                'graduationTickets as distributed_count' => fn ($q) => $q->whereNull('archived_at')->where('is_distributed', true),
                'graduationTickets as konsumsi_pagi_count' => fn ($q) => $q->whereNull('archived_at')->whereNotNull('konsumsi_pagi_at'),
                'graduationTickets as konsumsi_siang_count' => fn ($q) => $q->whereNull('archived_at')->whereNotNull('konsumsi_siang_at'),
                'tamuUndangan as tamu_count',
                'tamuUndangan as tamu_hadir_count' => fn ($q) => $q->whereNotNull('hadir_at'),
            ])
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        foreach ($events as $event) {
            $kehadiran = Attendance::notArchived()
                ->whereHas('graduationTicket', fn ($q) => $q->where('graduation_event_id', $event->id));

            $event->hadir_count = (clone $kehadiran)->where('role', 'mahasiswa')->count();
            $event->pendamping_hadir_count = (clone $kehadiran)->where('role', '!=', 'mahasiswa')->count();
            $event->foto_count = Mahasiswa::whereNotNull('foto_wisuda')
                ->whereHas('graduationTickets', fn ($q) => $q->whereNull('archived_at')->where('graduation_event_id', $event->id))
                ->count();
            // Acara lama belum menautkan wisudawan ke acaranya; jumlah tiket jadi patokan pesertanya.
            $event->jumlah_peserta = max($event->peserta_count, $event->tickets_count);
            $event->perlu = $this->langkahBerikutnya($event);
        }

        $recentAttendances = Attendance::notArchived()
            ->with(['graduationTicket.mahasiswa', 'graduationTicket.graduationEvent', 'scannedBy'])
            ->latest('scanned_at')
            ->take(8)
            ->get();

        $recentKonsumsi = GraduationTicket::notArchived()
            ->with(['mahasiswa', 'graduationEvent'])
            ->where(fn ($q) => $q->whereNotNull('konsumsi_pagi_at')->orWhereNotNull('konsumsi_siang_at'))
            ->orderByDesc('konsumsi_siang_at')
            ->orderByDesc('konsumsi_pagi_at')
            ->take(8)
            ->get();

        return view('admin.dashboard', compact('events', 'recentAttendances', 'recentKonsumsi', 'activeEvent'));
    }

    /**
     * Pekerjaan yang masih tersisa untuk satu acara, berurutan dari yang harus lebih dulu.
     *
     * @return list<array{teks: string, tautan: string, label: string}>
     */
    private function langkahBerikutnya(GraduationEvent $event): array
    {
        $perlu = [];

        if ($event->jumlah_peserta === 0) {
            $perlu[] = [
                'teks' => 'Belum ada wisudawan yang ditautkan ke acara ini.',
                'tautan' => route('admin.siakad-sync.index'),
                'label' => 'Sinkron dari SIAKAD',
            ];
        } elseif ($event->tickets_count < $event->jumlah_peserta) {
            $sisa = $event->jumlah_peserta - $event->tickets_count;
            $perlu[] = [
                'teks' => number_format($sisa, 0, ',', '.').' wisudawan belum punya tiket undangan.',
                'tautan' => route('admin.graduation-events.index'),
                'label' => 'Generate tiket di Acara Wisuda',
            ];
        }

        if ($event->status !== 'active' && ! $event->date->isPast()) {
            $perlu[] = [
                'teks' => 'Acara ini belum aktif. Scanner dan dashboard wisudawan hanya membaca acara aktif.',
                'tautan' => route('admin.graduation-events.index'),
                'label' => 'Atur di Acara Wisuda',
            ];
        }

        if ($event->status === 'active' && $event->date->isBefore(today())) {
            $perlu[] = [
                'teks' => 'Tanggal acara sudah lewat tetapi statusnya masih aktif.',
                'tautan' => route('admin.graduation-events.index'),
                'label' => 'Tandai selesai di Acara Wisuda',
            ];
        }

        return $perlu;
    }
}
