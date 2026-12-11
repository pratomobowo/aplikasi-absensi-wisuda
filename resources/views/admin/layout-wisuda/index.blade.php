@extends('layouts.admin')

@section('title', 'Layout Wisuda')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Layout Wisuda</h1>
            <p class="text-sm text-gray-600 mt-1">Satu berkas per acara, PDF atau gambar. Halaman publik Layout Wisuda menampilkan layout milik acara terdekat. Gambar (JPG/PNG) lebih tajam di layar daripada PDF hasil scan atau screenshot.</p>
        </div>

        @if ($events->isEmpty())
            <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-6">
                <p class="text-yellow-800">Belum ada acara wisuda. Buat acara dulu di menu Acara Wisuda.</p>
            </div>
        @else
            <form method="GET" action="{{ route('admin.layout-wisuda.index') }}" class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex flex-col sm:flex-row sm:items-end gap-3">
                <div class="flex-1">
                    <label for="pilih-acara" class="block text-sm font-medium text-gray-700 mb-1">Acara</label>
                    <select id="pilih-acara" name="acara" onchange="this.form.submit()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @foreach ($events as $e)
                            <option value="{{ $e->id }}" @selected($e->is($acara))>
                                {{ $e->name }} · {{ $e->date->locale('id')->isoFormat('D MMM YYYY') }}{{ $e->layoutWisuda ? '' : ' (belum ada layout)' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <noscript><button type="submit" class="px-4 py-2 border border-gray-300 rounded-lg">Tampilkan</button></noscript>
            </form>

            @if ($layout)
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="text-lg font-semibold text-gray-900">{{ $layout->title }}</h2>
                            <p class="text-sm text-gray-500 mt-1 break-words">{{ $layout->original_filename }}</p>
                            <p class="text-sm text-gray-600 mt-2">{{ $layout->human_file_size }} · diunggah {{ $layout->updated_at->locale('id')->isoFormat('D MMM YYYY HH.mm') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <a href="{{ $layout->url }}" target="_blank" rel="noopener" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">Lihat {{ $layout->isGambar() ? 'gambar' : 'PDF' }}</a>
                            <form action="{{ route('admin.layout-wisuda.destroy', $layout) }}" method="POST" onsubmit="return confirm('Hapus layout {{ e($acara->name) }}? Halaman publik akan menulis layout belum tersedia.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-4 py-2 border border-red-300 text-red-700 rounded-lg hover:bg-red-50">Hapus layout</button>
                            </form>
                        </div>
                    </div>
                    @if ($layout->isGambar())
                        <img src="{{ $layout->url }}" alt="Pratinjau {{ $layout->title }}" style="max-height: 20rem" class="mt-4 w-full rounded-lg border border-gray-200 bg-gray-50 object-contain">
                    @endif
                </div>
            @else
                <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-6">
                    <p class="text-yellow-800">{{ $acara->name }} belum punya layout.</p>
                </div>
            @endif

            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">{{ $layout ? 'Ganti layout' : 'Unggah layout' }} {{ $acara->name }}</h2>
                <form action="{{ route('admin.layout-wisuda.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="graduation_event_id" value="{{ $acara->id }}">
                    <div class="space-y-4">
                        <div>
                            <label for="judul-layout" class="block text-sm font-medium text-gray-700 mb-1">Judul</label>
                            <input id="judul-layout" type="text" name="title" value="{{ old('title', $layout->title ?? 'Layout '.$acara->name) }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        </div>
                        <div>
                            <label for="file-layout" class="block text-sm font-medium text-gray-700 mb-1">File layout</label>
                            <input id="file-layout" type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" required
                                   class="block w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-6 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                            <p class="text-sm text-gray-500 mt-2">Format PDF, JPG, PNG, atau WebP, maksimal 500 MB.</p>
                            @error('berkas') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            @error('graduation_event_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                            {{ $layout ? 'Ganti layout' : 'Unggah layout' }}
                        </button>
                    </div>
                </form>
            </div>

            @if ($tanpaAcara->isNotEmpty())
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-900">Layout tanpa acara</h2>
                    <p class="text-sm text-gray-600 mt-1">Berkas lama yang belum terhubung ke acara. Tidak tampil di halaman publik.</p>
                    <ul class="mt-3 divide-y divide-gray-100">
                        @foreach ($tanpaAcara as $lama)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <span class="text-sm text-gray-800">{{ $lama->title }} <span class="text-gray-500">· {{ $lama->original_filename }}</span></span>
                                <form action="{{ route('admin.layout-wisuda.destroy', $lama) }}" method="POST" onsubmit="return confirm('Hapus berkas ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-medium text-red-700 hover:text-red-900">Hapus</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endif
    </div>
@endsection
