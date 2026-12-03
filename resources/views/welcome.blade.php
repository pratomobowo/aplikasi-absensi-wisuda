@extends('layouts.public')

@section('title', 'E-Wisuda '.config('kampus.nama'))
@section('body_class', 'bg-white')
@section('footer_class', '')

@php
    $sisaHari = $acara ? (int) today()->diffInDays($acara->date->copy()->startOfDay()) : null;
    $sisaLabel = match (true) {
        $sisaHari === null => null,
        $sisaHari <= 0 => 'Hari ini',
        $sisaHari === 1 => 'Besok',
        default => $sisaHari.' hari lagi',
    };

    $tombolUtama = 'inline-flex h-12 items-center justify-center rounded-md bg-accent px-6 text-base font-semibold text-white transition-colors duration-150 hover:bg-accent-strong';
    $tombolKedua = 'inline-flex h-12 items-center justify-center rounded-md border border-ink/25 px-6 text-base font-semibold text-ink transition-colors duration-150 hover:bg-ink/5';

    $video = $acara?->videoDresscode();

    $tautan = [
        ['url' => url('/data-wisudawan'), 'judul' => 'Daftar wisudawan', 'isi' => 'Cari nama, program studi, dan judul skripsi wisudawan.'],
        ['url' => url('/alur-wisuda'), 'judul' => 'Alur wisuda', 'isi' => 'Urutan acara resmi, dari pembukaan sampai selesai.'],
        ['url' => url('/buku-wisuda'), 'judul' => 'Buku wisuda', 'isi' => 'Unduh buku wisuda digital per periode.'],
        ['url' => url('/help-desk'), 'judul' => 'Layout wisuda', 'isi' => 'Panduan pelaksanaan dan denah, dibaca di layar atau diunduh.'],
    ];

    if ($acara?->rundown_url) {
        $tautan[] = ['url' => $acara->rundown_url, 'judul' => 'Rundown acara', 'isi' => 'Susunan waktu acara dari panitia. Dibuka di tab baru.', 'luar' => true];
    }
@endphp

@section('content')
<main>
    {{-- Acara berikutnya --}}
    <section class="border-b border-line bg-surface pt-16 lg:pt-20">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 sm:py-16 lg:grid-cols-12 lg:items-center lg:gap-12 lg:px-8 lg:py-24">
            <div class="{{ $acara ? 'lg:col-span-7' : 'lg:col-span-9' }}">
                <p class="text-sm font-semibold uppercase tracking-[0.05em] text-accent-strong">{{ $acara ? 'Wisuda berikutnya' : 'E-Wisuda' }}</p>
                <h1 class="mt-3 text-balance font-serif text-4xl font-semibold leading-[1.1] tracking-[-0.01em] text-ink sm:text-5xl">
                    {{ $acara ? $acara->name : 'Wisuda '.config('kampus.nama') }}
                </h1>
                <p class="mt-5 max-w-xl text-pretty text-lg leading-relaxed text-ink-muted">
                    Wisudawan masuk untuk mengunduh undangan dan QR Code kehadiran. Daftar wisudawan, alur acara, dan buku wisuda terbuka untuk umum.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    @auth('mahasiswa')
                        <a href="{{ route('student.dashboard') }}" class="{{ $tombolUtama }}">Buka dashboard saya</a>
                    @elseauth
                        <a href="{{ auth()->user()->urlPanel() }}" class="{{ $tombolUtama }}">Buka {{ lcfirst(auth()->user()->namaPanel()) }}</a>
                    @else
                        <a href="{{ url('/student/login') }}" class="{{ $tombolUtama }}">Masuk sebagai wisudawan</a>
                    @endauth
                    <a href="{{ url('/data-wisudawan') }}" class="{{ $tombolKedua }}">Lihat daftar wisudawan</a>
                </div>
            </div>

            @if($acara)
                <div class="lg:col-span-5">
                    <div class="rounded-lg border border-line bg-white p-6 sm:p-8">
                        <p class="text-sm font-medium text-ink-muted">
                            {{ $acara->date->locale('id')->isoFormat('dddd') }}<span aria-hidden="true"> · </span><span class="tabular-nums">{{ $sisaLabel }}</span>
                        </p>
                        <p class="mt-1 font-serif text-3xl font-semibold leading-tight tracking-[-0.01em] text-ink">
                            {{ $acara->date->locale('id')->isoFormat('D MMMM YYYY') }}
                        </p>

                        <dl class="mt-6 divide-y divide-line border-t border-line text-[0.9375rem] leading-relaxed">
                            @if($acara->time)
                                <div class="flex gap-4 py-3">
                                    <dt class="w-16 shrink-0 text-ink-muted">Waktu</dt>
                                    <dd class="font-medium tabular-nums text-ink">{{ $acara->time->format('H.i') }} WIB</dd>
                                </div>
                            @endif
                            <div class="flex gap-4 pt-3">
                                <dt class="w-16 shrink-0 text-ink-muted">Tempat</dt>
                                <dd class="min-w-0 text-ink">
                                    <span class="font-medium">{{ $acara->location_name }}</span>
                                    @if($acara->location_address && $acara->location_address !== $acara->location_name)
                                        <span class="mt-1 block text-sm text-ink-muted">{{ $acara->location_address }}</span>
                                    @endif
                                    @if($acara->maps_url)
                                        <a href="{{ $acara->maps_url }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-accent-strong underline underline-offset-4 hover:text-ink">
                                            Lihat peta<span class="sr-only"> (tab baru)</span>
                                        </a>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Halaman informasi --}}
    <section aria-labelledby="judul-informasi">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-16 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8 lg:py-20">
            <div class="lg:col-span-4">
                <h2 id="judul-informasi" class="font-serif text-3xl font-semibold leading-tight tracking-[-0.01em] text-ink">Informasi wisuda</h2>
                <p class="mt-3 text-pretty leading-relaxed text-ink-muted">Terbuka untuk wisudawan, keluarga, dan tamu undangan.</p>
            </div>

            <ul class="border-y border-line lg:col-span-8">
                @foreach ($tautan as $t)
                    <li class="border-line [&:not(:first-child)]:border-t">
                        <a href="{{ $t['url'] }}" @if(! empty($t['luar'])) target="_blank" rel="noopener" @endif
                           class="group -mx-3 flex items-center gap-4 rounded-md px-3 py-5 transition-colors duration-150 hover:bg-surface">
                            <span class="min-w-0 flex-1">
                                <span class="block text-lg font-semibold text-ink">{{ $t['judul'] }}@if(! empty($t['luar']))<span class="sr-only"> (tab baru)</span>@endif</span>
                                <span class="mt-0.5 block leading-relaxed text-ink-muted">{{ $t['isi'] }}</span>
                            </span>
                            <svg class="h-5 w-5 shrink-0 text-ink-muted transition-colors duration-150 group-hover:text-accent-strong" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                @if(! empty($t['luar']))
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                @endif
                            </svg>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Kado kebermanfaatan: hanya tampil bila diaktifkan admin --}}
    <livewire:kado-kebermanfaatan />

    {{-- Tata cara dan dress code --}}
    @if ($video)
    <section aria-labelledby="judul-dresscode" class="border-t border-line bg-surface">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-16 sm:px-6 lg:grid-cols-12 lg:items-center lg:gap-12 lg:px-8 lg:py-20">
            <div class="lg:col-span-5">
                <h2 id="judul-dresscode" class="font-serif text-3xl font-semibold leading-tight tracking-[-0.01em] text-ink">Tata cara dan dress code</h2>
                <p class="mt-3 max-w-md text-pretty leading-relaxed text-ink-muted">
                    Wisudawan wajib mengikuti dress code yang ditetapkan universitas. Ketentuannya dijelaskan di video ini.
                </p>
                <a href="{{ $video['url'] }}" target="_blank" rel="noopener" class="mt-4 inline-block font-semibold text-accent-strong underline underline-offset-4 hover:text-ink">
                    Buka video di {{ $video['jenis'] === 'youtube' ? 'YouTube' : 'Google Drive' }}<span class="sr-only"> (tab baru)</span>
                </a>
            </div>

            {{-- Pemutar video baru dimuat setelah tombol ditekan. --}}
            <div class="lg:col-span-7" x-data="{ putar: false }">
                <div class="relative aspect-video overflow-hidden rounded-lg bg-ink outline-1 -outline-offset-1 outline-black/10">
                    <template x-if="putar">
                        <iframe x-init="$el.focus()" class="absolute inset-0 h-full w-full"
                                src="{{ $video['embed'] }}"
                                title="Video tata cara dan dress code wisuda" allow="autoplay; fullscreen" allowfullscreen></iframe>
                    </template>

                    <button x-show="! putar" type="button" @click="putar = true" class="group absolute inset-0 flex items-center justify-center">
                        <img src="{{ $video['thumbnail'] }}" alt="" loading="lazy" referrerpolicy="no-referrer"
                             onerror="this.remove()" class="absolute inset-0 h-full w-full object-cover">
                        <span class="absolute inset-0 bg-ink/40 transition-colors duration-150 group-hover:bg-ink/30"></span>
                        <span class="relative inline-flex items-center gap-2 rounded-full bg-white py-3 pl-4 pr-6 text-base font-semibold text-ink shadow-lg">
                            <svg class="h-6 w-6 text-accent" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l11.1-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14Z" />
                            </svg>
                            Putar video
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </section>
    @endif
</main>
@endsection
