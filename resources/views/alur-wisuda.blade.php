@extends('layouts.public')

@section('title', 'Alur Wisuda - E-Wisuda '.config('kampus.nama'))
@section('body_class', 'bg-white')

@php
    $susunan = $acara?->susunan() ?? [];
    $nomor = 0;
@endphp

@section('content')
<main>
    <section class="border-b border-line bg-surface pt-16 lg:pt-20">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-14 lg:px-8 lg:py-16">
            <p class="text-sm font-semibold uppercase tracking-[0.05em] text-accent-strong">Alur wisuda</p>
            <h1 class="mt-3 max-w-3xl text-balance font-serif text-4xl font-semibold leading-[1.1] tracking-[-0.01em] text-ink sm:text-5xl">
                {{ $acara ? $acara->name : 'Susunan acara wisuda' }}
            </h1>

            @if ($acara)
                <p class="mt-5 text-lg leading-relaxed text-ink-muted">
                    {{ $acara->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}@if ($acara->time)<span aria-hidden="true"> · </span><span class="sr-only">, </span><span class="tabular-nums">{{ $acara->jamAcara() }} WIB</span>@endif
                    <span class="block">{{ $acara->location_name }}</span>
                </p>
                @if ($acara->rundown_url)
                    <a href="{{ $acara->rundown_url }}" target="_blank" rel="noopener" class="mt-6 inline-block font-semibold text-accent-strong underline underline-offset-4 hover:text-ink">
                        Rundown lengkap dengan jam acara<span class="sr-only"> (tab baru)</span>
                    </a>
                @endif
            @else
                <p class="mt-5 max-w-2xl text-pretty text-lg leading-relaxed text-ink-muted">Susunan acara diumumkan bersama jadwal wisuda berikutnya.</p>
            @endif
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-16">
      <div class="max-w-3xl">
        @forelse ($susunan as $i => $bagian)
            <section aria-labelledby="bagian-{{ $i }}" class="[&:not(:first-child)]:mt-12">
                <h2 id="bagian-{{ $i }}" class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-ink">{{ $bagian['judul'] }}</h2>

                <ol start="{{ $nomor + 1 }}" class="mt-4 border-t border-line">
                    @foreach ($bagian['langkah'] as $langkah)
                        @php $nomor++; @endphp
                        <li class="flex gap-4 border-b border-line py-4 {{ $langkah['sorotan'] ? '-mx-4 bg-accent-soft px-4' : '' }}">
                            <span class="w-8 shrink-0 pt-px text-right font-serif text-lg font-semibold tabular-nums text-accent-strong" aria-hidden="true">{{ $nomor }}</span>
                            <div class="min-w-0">
                                @if ($langkah['waktu'])
                                    <p class="mb-0.5 text-sm font-semibold tabular-nums text-accent-strong">{{ $langkah['waktu'] }} WIB</p>
                                @endif
                                <p class="font-semibold leading-snug text-ink">{{ $langkah['judul'] }}</p>
                                @if ($langkah['keterangan'])
                                    <p class="mt-1 leading-relaxed text-ink-muted">{{ $langkah['keterangan'] }}</p>
                                @endif
                                @if ($langkah['sorotan'])
                                    <p class="mt-2 text-sm font-semibold text-accent-strong">Momen utama</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @empty
            <h2 class="font-serif text-2xl font-semibold text-ink">Susunan acara belum diumumkan</h2>
            <p class="mt-2 leading-relaxed text-ink-muted">
                {{ $acara ? 'Panitia belum menerbitkan susunan acara '.$acara->name.'.' : 'Belum ada jadwal wisuda berikutnya.' }}
                Informasi lain tersedia di <a href="{{ url('/') }}" class="font-semibold text-accent-strong underline underline-offset-4 hover:text-ink">halaman depan</a>.
            </p>
        @endforelse
      </div>
    </div>
</main>
@endsection
