@extends('layouts.admin')

@section('title', 'Peserta Susulan')

@section('content')
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center">
            <a href="{{ route('admin.mahasiswa.index') }}" class="text-sm text-gray-600 hover:text-gray-900 mr-4">&larr; Kembali</a>
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Peserta Susulan</h1>
        </div>

        @if($acara->isEmpty())
            <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-800">
                Belum ada acara wisuda yang akan datang. Buat atau aktifkan acaranya dulu.
            </div>
        @else
            <form method="POST" action="{{ route('admin.mahasiswa.susulan.store') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="f-nim" class="block text-sm font-medium text-gray-700 mb-1">NIM</label>
                        <input id="f-nim" type="text" name="nim" value="{{ old('nim') }}" required maxlength="20" inputmode="numeric" autofocus
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="Contoh: 2113201201">
                        @error('nim') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-tujuan" class="block text-sm font-medium text-gray-700 mb-1">Ikut acara</label>
                        <select id="f-tujuan" name="graduation_event_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            @foreach($acara as $item)
                                <option value="{{ $item->id }}" @selected((int) old('graduation_event_id', $tujuan?->id) === $item->id)>{{ $item->name }} ({{ $item->date->locale('id')->isoFormat('D MMM YYYY') }})</option>
                            @endforeach
                        </select>
                        @error('graduation_event_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">Daftarkan</button>
            </form>

            <p class="text-sm text-gray-600">
                Untuk lulusan yang di SIAKAD terdaftar di periode wisuda sebelumnya. Data diambil dari SIAKAD, tiket dibuat, dan foto diambil dari SIFORTER.
                Ditolak bila sudah tercatat hadir di acara sebelumnya. Periode di SIAKAD tidak diubah dan sync tidak memindahkannya kembali.
            </p>
        @endif
    </div>
@endsection
