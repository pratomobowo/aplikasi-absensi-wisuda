@extends('layouts.admin')

@section('title', 'Dashboard')

@php
    $angka = fn ($n) => number_format($n, 0, ',', '.');
    $label = ['active' => 'Aktif', 'upcoming' => 'Akan datang', 'draft' => 'Draf'];
@endphp

@section('content')
    <div class="space-y-10">
        <div>
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Dashboard</h1>
            <p class="mt-1 text-gray-600">Progres setiap acara wisuda dan pekerjaan yang masih tersisa.</p>
        </div>

        @unless ($activeEvent)
            <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Belum ada acara yang aktif, jadi scanner dan dashboard wisudawan belum menampilkan apa pun.
                <a href="{{ route('admin.graduation-events.index') }}" class="font-semibold underline underline-offset-4">Atur acara aktif</a>
            </div>
        @endunless

        <section aria-labelledby="judul-acara">
            <h2 id="judul-acara" class="text-lg font-semibold text-gray-900">Acara yang sedang berjalan</h2>

            @forelse ($events as $event)
                <article class="mt-4 rounded-xl border border-gray-200 bg-white">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 px-5 py-4 sm:px-6">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-[0.05em] {{ $event->status === 'active' ? 'text-primary-700' : 'text-gray-600' }}">
                                {{ $label[$event->status] ?? ucfirst($event->status) }}
                            </p>
                            <h3 class="mt-1 text-base font-semibold text-gray-900">{{ $event->name }}</h3>
                            <p class="mt-0.5 text-sm text-gray-600">
                                {{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}@if ($event->time), {{ $event->jamAcara() }} WIB @endif
                                · {{ $event->location_name }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm font-semibold">
                            <a href="{{ route('admin.graduation-events.edit', $event) }}" class="text-primary-700 hover:text-primary-900">Ubah acara</a>
                            <a href="{{ route('admin.laporan.index', ['graduation_event_id' => $event->id]) }}" class="text-primary-700 hover:text-primary-900">Lihat laporan</a>
                        </div>
                    </div>

                    @if ($event->perlu)
                        <div class="border-b border-gray-200 bg-amber-50 px-5 py-4 sm:px-6">
                            <p class="text-sm font-semibold text-amber-900">Perlu dikerjakan</p>
                            <ul class="mt-2 space-y-2">
                                @foreach ($event->perlu as $butir)
                                    <li class="text-sm text-amber-900">
                                        {{ $butir['teks'] }}
                                        <a href="{{ $butir['tautan'] }}" class="font-semibold underline underline-offset-4 hover:text-gray-900">{{ $butir['label'] }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @php
                        $metrik = [
                            ['Tiket undangan', $event->tickets_count, $event->jumlah_peserta, 'wisudawan'],
                            ['Undangan terdistribusi', $event->distributed_count, $event->tickets_count, 'tiket'],
                            ['Foto wisuda terunggah', $event->foto_count, $event->tickets_count, 'tiket'],
                            ['Wisudawan hadir', $event->hadir_count, $event->tickets_count, 'tiket'],
                        ];
                        // Konsumsi pagi hanya tampil bila memang ada jatahnya (atau sudah ada datanya).
                        if (config('scanner.konsumsi_pagi') || $event->konsumsi_pagi_count > 0) {
                            $metrik[] = ['Konsumsi pagi', $event->konsumsi_pagi_count, $event->tickets_count, 'tiket'];
                            $metrik[] = ['Konsumsi siang', $event->konsumsi_siang_count, $event->tickets_count, 'tiket'];
                        } else {
                            $metrik[] = ['Konsumsi diambil', $event->konsumsi_siang_count, $event->tickets_count, 'tiket'];
                        }
                    @endphp
                    <dl class="grid gap-x-8 gap-y-5 px-5 py-5 sm:grid-cols-2 sm:px-6 xl:grid-cols-3">
                        @foreach ($metrik as [$nama, $nilai, $total, $satuan])
                            <div>
                                <dt class="text-sm text-gray-600">{{ $nama }}</dt>
                                <dd class="mt-1">
                                    <span class="text-xl font-semibold tabular-nums text-gray-900">{{ $angka($nilai) }}</span>
                                    <span class="text-sm tabular-nums text-gray-600">dari {{ $angka($total) }} {{ $satuan }}</span>
                                    <span class="mt-2 block h-1.5 overflow-hidden rounded-full bg-gray-200" aria-hidden="true">
                                        <span class="block h-full rounded-full bg-primary-600" style="width: {{ $total > 0 ? min(100, round($nilai / $total * 100, 1)) : 0 }}%"></span>
                                    </span>
                                </dd>
                            </div>
                        @endforeach
                    </dl>

                    <p class="border-t border-gray-200 px-5 py-3 text-sm text-gray-700 sm:px-6">
                        Tamu undangan:
                        @if ($event->tamu_count > 0)
                            <span class="font-semibold tabular-nums text-gray-900">{{ $angka($event->tamu_hadir_count) }}</span> hadir dari
                            <span class="font-semibold tabular-nums text-gray-900">{{ $angka($event->tamu_count) }}</span> diundang
                        @else
                            belum ada. <a href="{{ route('admin.tamu-undangan.index') }}" class="font-semibold text-primary-700 hover:text-primary-900">Tambah tamu undangan</a>
                        @endif
                        @if ($event->pendamping_hadir_count > 0)
                            <span class="text-gray-600">· {{ $angka($event->pendamping_hadir_count) }} pendamping tercatat hadir</span>
                        @endif
                    </p>
                </article>
            @empty
                <div class="mt-4 rounded-xl border border-gray-200 bg-white px-6 py-8 text-center">
                    <p class="font-semibold text-gray-900">Belum ada acara wisuda yang dijadwalkan</p>
                    <p class="mt-1 text-sm text-gray-600">Buat acara baru untuk mulai menautkan wisudawan dan membuat tiket.</p>
                    <a href="{{ route('admin.graduation-events.create') }}" class="mt-4 inline-block rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">Buat acara wisuda</a>
                </div>
            @endforelse
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section aria-labelledby="judul-hadir" class="rounded-xl border border-gray-200 bg-white">
                <h2 id="judul-hadir" class="border-b border-gray-200 px-5 py-4 text-base font-semibold text-gray-900 sm:px-6">Kehadiran terbaru</h2>
                <ul class="divide-y divide-gray-100">
                    @forelse ($recentAttendances as $attendance)
                        <li class="flex items-start justify-between gap-4 px-5 py-3 sm:px-6">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-medium text-gray-900">{{ $attendance->graduationTicket->mahasiswa->nama ?? '—' }}</p>
                                <p class="text-xs text-gray-600">{{ $attendance->role === 'mahasiswa' ? 'Wisudawan' : 'Pendamping' }} · {{ $attendance->graduationTicket->graduationEvent->name ?? '—' }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-sm text-gray-900">{{ $attendance->scannedBy->name ?? 'Sistem' }}</p>
                                <p class="text-xs text-gray-600"><time datetime="{{ $attendance->scanned_at->toIso8601String() }}">{{ $attendance->scanned_at->locale('id')->diffForHumans() }}</time></p>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-gray-600 sm:px-6">Belum ada yang tercatat hadir. Kehadiran muncul di sini begitu petugas mulai memindai QR Code.</li>
                    @endforelse
                </ul>
            </section>

            <section aria-labelledby="judul-konsumsi" class="rounded-xl border border-gray-200 bg-white">
                <h2 id="judul-konsumsi" class="border-b border-gray-200 px-5 py-4 text-base font-semibold text-gray-900 sm:px-6">Konsumsi terbaru</h2>
                <ul class="divide-y divide-gray-100">
                    @forelse ($recentKonsumsi as $ticket)
                        @php $waktu = $ticket->konsumsi_siang_at ?? $ticket->konsumsi_pagi_at; @endphp
                        <li class="flex items-start justify-between gap-4 px-5 py-3 sm:px-6">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-medium text-gray-900">{{ $ticket->mahasiswa->nama ?? '—' }}</p>
                                <p class="text-xs text-gray-600"><span class="tabular-nums">{{ $ticket->mahasiswa->npm ?? '—' }}</span> · {{ $ticket->graduationEvent->name ?? '—' }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-sm text-gray-900">{{ $ticket->konsumsi_pagi_at && $ticket->konsumsi_siang_at ? 'Pagi dan siang' : ($ticket->konsumsi_pagi_at ? 'Pagi' : (config('scanner.konsumsi_pagi') ? 'Siang' : 'Sudah ambil')) }}</p>
                                <p class="text-xs text-gray-600"><time datetime="{{ $waktu->toIso8601String() }}">{{ $waktu->locale('id')->diffForHumans() }}</time></p>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-gray-600 sm:px-6">Belum ada konsumsi yang diambil.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
