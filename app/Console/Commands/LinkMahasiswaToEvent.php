<?php

namespace App\Console\Commands;

use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LinkMahasiswaToEvent extends Command
{
    protected $signature = 'wisuda:tautkan-acara {--apply : Simpan perubahan (tanpa opsi ini hanya menampilkan rencana)}';

    protected $description = 'Tautkan mahasiswa lama ke acara wisudanya berdasarkan tiket yang dimiliki';

    public function handle(): int
    {
        // Hanya mahasiswa yang belum ditautkan dan tiketnya berada di tepat satu acara.
        $rencana = DB::table('mahasiswa')
            ->join('graduation_tickets', 'graduation_tickets.mahasiswa_id', '=', 'mahasiswa.id')
            ->whereNull('mahasiswa.graduation_event_id')
            ->groupBy('mahasiswa.id')
            ->havingRaw('count(distinct graduation_tickets.graduation_event_id) = 1')
            ->selectRaw('mahasiswa.id as id, min(graduation_tickets.graduation_event_id) as event_id')
            ->get()
            ->groupBy('event_id');

        $ambigu = DB::table('mahasiswa')
            ->join('graduation_tickets', 'graduation_tickets.mahasiswa_id', '=', 'mahasiswa.id')
            ->whereNull('mahasiswa.graduation_event_id')
            ->groupBy('mahasiswa.id')
            ->havingRaw('count(distinct graduation_tickets.graduation_event_id) > 1')
            ->select('mahasiswa.id')
            ->get()
            ->count();

        if ($rencana->isEmpty()) {
            $this->info('Tidak ada mahasiswa yang perlu ditautkan.');
        }

        foreach ($rencana as $eventId => $baris) {
            $event = GraduationEvent::find($eventId);
            $this->line(sprintf('  %d mahasiswa -> acara #%d %s (%s)', $baris->count(), $eventId, $event?->name ?? '?', $event?->date?->toDateString() ?? '?'));

            if ($this->option('apply') && $event) {
                // Tanpa event model: ini pembenahan data massal, bukan perubahan per mahasiswa.
                Mahasiswa::whereIn('id', $baris->pluck('id'))->whereNull('graduation_event_id')
                    ->update(['graduation_event_id' => $eventId]);
            }
        }

        if ($ambigu > 0) {
            $this->warn("{$ambigu} mahasiswa punya tiket di lebih dari satu acara dan dilewati; tentukan acaranya lewat menu Mahasiswa.");
        }

        $this->line('  Belum masuk acara mana pun: ' . Mahasiswa::tanpaAcara()->count());

        if (! $this->option('apply') && $rencana->isNotEmpty()) {
            $this->comment('Belum ada yang diubah. Jalankan lagi dengan --apply untuk menyimpan.');
        }

        return Command::SUCCESS;
    }
}
