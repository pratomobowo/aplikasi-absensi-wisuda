@extends('layouts.admin')

@section('title', 'Peserta Susulan')

@section('content')
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center">
            <a href="{{ route('admin.mahasiswa.index') }}" class="text-sm text-gray-600 hover:text-gray-900 mr-4">&larr; Kembali</a>
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Peserta Susulan</h1>
        </div>

        <p class="text-sm text-gray-600">
            Untuk lulusan yang di SIAKAD terdaftar di periode wisuda sebelumnya tetapi ikut acara berikutnya.
            Periode di SIAKAD tidak diubah. Data akademik tetap diperbarui dari SIAKAD, tetapi sync tidak memindahkan acaranya kembali.
        </p>

        @if($acara->isEmpty())
            <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-800">
                Belum ada acara wisuda yang akan datang. Buat atau aktifkan acaranya dulu.
            </div>
        @else
            <!-- Langkah 1: periksa NIM -->
            <form method="GET" action="{{ route('admin.mahasiswa.susulan.create') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="f-nim" class="block text-sm font-medium text-gray-700 mb-1">NIM</label>
                        <input id="f-nim" type="text" name="nim" value="{{ old('nim', $cek['nim'] ?? request('nim')) }}" required maxlength="20" inputmode="numeric"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="Contoh: 2113201201">
                        @error('nim') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-tujuan" class="block text-sm font-medium text-gray-700 mb-1">Ikut acara</label>
                        <select id="f-tujuan" name="graduation_event_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            @foreach($acara as $item)
                                <option value="{{ $item->id }}" @selected($tujuan?->id === $item->id)>{{ $item->name }} ({{ $item->date->locale('id')->isoFormat('D MMM YYYY') }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="submit" class="px-4 py-2 bg-gray-700 text-white rounded-lg hover:bg-gray-800">Periksa di SIAKAD</button>
            </form>

            @if($galat)
                <div class="p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-800">{{ $galat }}</div>
            @endif

            @if($cek)
                <!-- Langkah 2: konfirmasi -->
                <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4" aria-labelledby="judul-hasil">
                    <h2 id="judul-hasil" class="text-lg font-semibold text-gray-900">Hasil pemeriksaan</h2>

                    @if($cek['row'])
                        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-2 text-sm">
                            <dt class="text-gray-500">Nama</dt><dd class="sm:col-span-2 text-gray-900">{{ $cek['row']['nama'] }} <span class="tabular-nums text-gray-500">({{ $cek['nim'] }})</span></dd>
                            <dt class="text-gray-500">Program studi</dt><dd class="sm:col-span-2 text-gray-900">{{ $cek['row']['program_studi'] }}</dd>
                            <dt class="text-gray-500">Tanggal lulus</dt><dd class="sm:col-span-2 text-gray-900">{{ $cek['row']['tanggal_kelulusan'] ? \Illuminate\Support\Carbon::parse($cek['row']['tanggal_kelulusan'])->locale('id')->isoFormat('D MMMM YYYY') : '-' }}</dd>
                            <dt class="text-gray-500">Periode di SIAKAD</dt>
                            <dd class="sm:col-span-2 text-gray-900">
                                {{ $cek['row']['wisuda']['nama'] ?? 'Belum ada jadwal wisuda' }}
                                @if(!empty($cek['row']['wisuda']['tanggal'])) ({{ \Illuminate\Support\Carbon::parse($cek['row']['wisuda']['tanggal'])->locale('id')->isoFormat('D MMM YYYY') }}) @endif
                            </dd>
                            <dt class="text-gray-500">Di E-Wisuda</dt>
                            <dd class="sm:col-span-2 text-gray-900">{{ $cek['mahasiswa'] ? ($cek['mahasiswa']->graduationEvent?->name ?? 'Belum masuk acara') : 'Belum ada, akan ditambahkan' }}</dd>
                        </dl>
                    @endif

                    @if($cek['masalah'])
                        <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-800">{{ $cek['masalah'] }}</div>
                    @else
                        <form method="POST" action="{{ route('admin.mahasiswa.susulan.store') }}" class="space-y-4 border-t border-gray-100 pt-4">
                            @csrf
                            <input type="hidden" name="nim" value="{{ $cek['nim'] }}">
                            <input type="hidden" name="graduation_event_id" value="{{ $tujuan->id }}">
                            <div>
                                <label for="f-alasan" class="block text-sm font-medium text-gray-700 mb-1">Alasan susulan</label>
                                <input id="f-alasan" type="text" name="alasan" value="{{ old('alasan') }}" required maxlength="255"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="Contoh: Tidak hadir di Gelombang I karena sakit">
                                @error('alasan') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <p class="text-sm text-gray-600">
                                Wisudawan dipindah ke <strong class="font-medium text-gray-900">{{ $tujuan->name }}</strong>, tiketnya dibuat, dan foto diambil dari SIFORTER.
                                Belum tercatat hadir di acara mana pun.
                            </p>
                            <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">Jadikan peserta susulan</button>
                        </form>
                    @endif
                </section>
            @endif
        @endif
    </div>
@endsection
