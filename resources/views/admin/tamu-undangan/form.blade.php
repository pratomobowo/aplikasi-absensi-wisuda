@extends('layouts.admin')

@section('title', $tamu->exists ? 'Ubah Tamu Undangan' : 'Tambah Tamu Undangan')

@section('content')
    <div class="max-w-3xl space-y-6">
        <div class="flex items-center">
            <a href="{{ route('admin.tamu-undangan.index', ['graduation_event_id' => $tamu->graduation_event_id]) }}" class="text-sm text-gray-600 hover:text-gray-900 mr-4">&larr; Kembali</a>
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">{{ $tamu->exists ? 'Ubah Tamu Undangan' : 'Tambah Tamu Undangan' }}</h1>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <form action="{{ $tamu->exists ? route('admin.tamu-undangan.update', $tamu) : route('admin.tamu-undangan.store') }}" method="POST" class="space-y-5">
                @csrf
                @if($tamu->exists) @method('PUT') @endif

                <div>
                    <label for="f-graduation-event-id" class="block text-sm font-medium text-gray-700 mb-1">Acara Wisuda *</label>
                    <select id="f-graduation-event-id" name="graduation_event_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @foreach($events as $event)
                            <option value="{{ $event->id }}" @selected((string) old('graduation_event_id', $tamu->graduation_event_id) === (string) $event->id)>{{ $event->name }} ({{ $event->date->locale('id')->isoFormat('D MMM YYYY') }})</option>
                        @endforeach
                    </select>
                    @error('graduation_event_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="f-nama" class="block text-sm font-medium text-gray-700 mb-1">Nama lengkap dan gelar *</label>
                    <input id="f-nama" type="text" name="nama" value="{{ old('nama', $tamu->nama) }}" required maxlength="255"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="Dr. H. Nama Tamu, M.Si.">
                    @error('nama') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="f-jabatan" class="block text-sm font-medium text-gray-700 mb-1">Jabatan</label>
                        <input id="f-jabatan" type="text" name="jabatan" value="{{ old('jabatan', $tamu->jabatan) }}" maxlength="255"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('jabatan') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-instansi" class="block text-sm font-medium text-gray-700 mb-1">Instansi</label>
                        <input id="f-instansi" type="text" name="instansi" value="{{ old('instansi', $tamu->instansi) }}" maxlength="255"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('instansi') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-kategori" class="block text-sm font-medium text-gray-700 mb-1">Kategori *</label>
                        <select id="f-kategori" name="kategori" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            @foreach(\App\Models\TamuUndangan::KATEGORI as $kunci => $label)
                                <option value="{{ $kunci }}" @selected(old('kategori', $tamu->kategori) === $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('kategori') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-kelas-kursi" class="block text-sm font-medium text-gray-700 mb-1">Kelas Kursi</label>
                        <select id="f-kelas-kursi" name="kelas_kursi" aria-describedby="f-kelas-kursi-bantuan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            <option value="">Belum ditentukan</option>
                            @foreach(\App\Models\TamuUndangan::KELAS_KURSI as $kunci => $label)
                                <option value="{{ $kunci }}" @selected(old('kelas_kursi', $tamu->kelas_kursi) === $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p id="f-kelas-kursi-bantuan" class="text-xs text-gray-500 mt-1">Tamu tidak mendapat nomor kursi; panitia mengarahkan di dalam area.</p>
                        @error('kelas_kursi') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input id="f-email" type="email" name="email" value="{{ old('email', $tamu->email) }}" maxlength="255"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-phone" class="block text-sm font-medium text-gray-700 mb-1">No. HP</label>
                        <input id="f-phone" type="tel" name="phone" value="{{ old('phone', $tamu->phone) }}" maxlength="20"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('phone') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="f-catatan" class="block text-sm font-medium text-gray-700 mb-1">Catatan panitia</label>
                    <input id="f-catatan" type="text" name="catatan" value="{{ old('catatan', $tamu->catatan) }}" maxlength="255"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="Tidak tampil di undangan">
                    @error('catatan') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100">
                    <a href="{{ route('admin.tamu-undangan.index', ['graduation_event_id' => $tamu->graduation_event_id]) }}" class="px-5 py-2.5 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">Batal</a>
                    <button type="submit" class="px-5 py-2.5 bg-primary-600 text-white rounded-lg hover:bg-primary-700">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
