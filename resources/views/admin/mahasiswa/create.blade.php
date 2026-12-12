@extends('layouts.admin')

@section('title', 'Tambah Wisudawan')

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="flex items-center mb-6">
            <a href="{{ route('admin.mahasiswa.index') }}" class="text-sm text-gray-600 hover:text-gray-900 mr-4">&larr; Kembali</a>
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Tambah Wisudawan</h1>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <form action="{{ route('admin.mahasiswa.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                @if ($errors->any())
                    <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg">
                        <h3 class="text-red-800 font-semibold mb-2">Terdapat {{ $errors->count() }} kesalahan:</h3>
                        <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="space-y-4">
                    <div>
                        <label for="f-npm" class="block text-sm font-medium text-gray-700 mb-1">NPM *</label>
                        <input id="f-npm" type="text" name="npm" value="{{ old('npm') }}" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <p class="text-xs text-gray-500 mt-1">Hanya huruf kapital dan angka (contoh: 1112197004)</p>
                        @error('npm') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-nama" class="block text-sm font-medium text-gray-700 mb-1">Nama *</label>
                        <input id="f-nama" type="text" name="nama" value="{{ old('nama') }}" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('nama') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-program-studi" class="block text-sm font-medium text-gray-700 mb-1">Program Studi *</label>
                        <input id="f-program-studi" type="text" name="program_studi" value="{{ old('program_studi') }}" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('program_studi') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-fakultas" class="block text-sm font-medium text-gray-700 mb-1">Fakultas *</label>
                        <input id="f-fakultas" type="text" name="fakultas" value="{{ old('fakultas') }}" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('fakultas') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-ipk" class="block text-sm font-medium text-gray-700 mb-1">IPK *</label>
                        <input id="f-ipk" type="number" name="ipk" value="{{ old('ipk') }}" step="0.01" min="0" max="4" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('ipk') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-yudisium" class="block text-sm font-medium text-gray-700 mb-1">Yudisium</label>
                        <select id="f-yudisium" name="yudisium" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            <option value="">Pilih Yudisium</option>
                            <option value="Dengan Pujian" {{ old('yudisium') == 'Dengan Pujian' ? 'selected' : '' }}>Dengan Pujian</option>
                            <option value="Sangat Memuaskan" {{ old('yudisium') == 'Sangat Memuaskan' ? 'selected' : '' }}>Sangat Memuaskan</option>
                            <option value="Memuaskan" {{ old('yudisium') == 'Memuaskan' ? 'selected' : '' }}>Memuaskan</option>
                        </select>
                        @error('yudisium') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input id="f-email" type="email" name="email" value="{{ old('email') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-phone" class="block text-sm font-medium text-gray-700 mb-1">Telepon</label>
                        <input id="f-phone" type="tel" name="phone" value="{{ old('phone') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('phone') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-graduation-event-id" class="block text-sm font-medium text-gray-700 mb-1">Acara Wisuda</label>
                        <select id="f-graduation-event-id" name="graduation_event_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            <option value="">Belum ditentukan</option>
                            @foreach($events as $event)
                                <option value="{{ $event->id }}" @selected((string) old('graduation_event_id', '') === (string) $event->id)>{{ $event->name }} ({{ $event->date->locale('id')->isoFormat('D MMM YYYY') }})</option>
                            @endforeach
                        </select>
                        @error('graduation_event_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-nomor-kursi" class="block text-sm font-medium text-gray-700 mb-1">Nomor Kursi</label>
                        <input id="f-nomor-kursi" type="text" name="nomor_kursi" value="{{ old('nomor_kursi') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('nomor_kursi') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-judul-skripsi" class="block text-sm font-medium text-gray-700 mb-1">Judul Skripsi</label>
                        <textarea id="f-judul-skripsi" name="judul_skripsi" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">{{ old('judul_skripsi') }}</textarea>
                        @error('judul_skripsi') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <input id="f-password" type="password" name="password" autocomplete="new-password"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <p class="text-xs text-gray-500 mt-1">Default: sama dengan NPM jika dikosongkan</p>
                        @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="f-foto-wisuda" class="block text-sm font-medium text-gray-700 mb-1">Foto Wisuda</label>
                        <input id="f-foto-wisuda" type="file" name="foto_wisuda" accept="image/*"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <p class="text-xs text-gray-500 mt-1">Format: JPG, PNG. Max: 2MB</p>
                        @error('foto_wisuda') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 flex items-center space-x-3">
                    <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white font-medium rounded-lg hover:bg-primary-700">Simpan</button>
                    <a href="{{ route('admin.mahasiswa.index') }}" class="px-6 py-2.5 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection