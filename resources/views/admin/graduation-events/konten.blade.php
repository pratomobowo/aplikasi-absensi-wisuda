@extends('layouts.admin')

@section('title', 'Konten Publik - '.$graduationEvent->name)

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        <div>
            <a href="{{ route('admin.graduation-events.index') }}" class="text-sm text-gray-600 hover:text-gray-900">&larr; Kembali ke daftar acara</a>
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900 mt-2">Konten publik</h1>
            <p class="text-sm text-gray-600 mt-1">
                {{ $graduationEvent->name }} · {{ $graduationEvent->date->locale('id')->isoFormat('D MMMM YYYY') }}
            </p>
            <p class="text-sm text-gray-600 mt-1">
                @if ($publik?->is($graduationEvent))
                    Acara ini yang sedang tampil di halaman publik.
                @elseif ($publik)
                    Halaman publik sedang menampilkan {{ $publik->name }}. Konten ini baru tampil saat acara ini menjadi acara terdekat.
                @else
                    Belum ada acara mendatang, jadi halaman publik belum menampilkan acara apa pun.
                @endif
                Layout PDF diatur di <a href="{{ route('admin.layout-wisuda.index', ['acara' => $graduationEvent->id]) }}" class="font-medium text-primary-700 underline underline-offset-4">Layout Wisuda</a>.
            </p>
        </div>

        <livewire:admin.konten-acara :event-id="$graduationEvent->id" :key="'konten-acara-'.$graduationEvent->id" />
    </div>
@endsection
