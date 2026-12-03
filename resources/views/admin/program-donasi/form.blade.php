@extends('layouts.admin')

@section('title', $program ? 'Ubah Program Donasi' : 'Tambah Program Donasi')

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.program-donasi.index') }}" class="text-sm font-semibold text-primary-700 hover:text-primary-900">← Program &amp; rekening</a>
            <h1 class="mt-2 font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">{{ $program ? 'Ubah program '.$program->nama : 'Tambah program donasi' }}</h1>
        </div>

        <livewire:admin.program-donasi-form :program-id="$program?->id" />
    </div>
@endsection
