@extends('layouts.admin')

@section('title', 'Tamu Undangan')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Tamu Undangan</h1>
                <p class="text-sm text-gray-600 mt-1">Undangan resmi untuk pejabat, senat, dan mitra. Satu tamu satu QR, hanya untuk kehadiran.</p>
            </div>
            @if($event)
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.tamu-undangan.create', ['graduation_event_id' => $event->id]) }}" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        + Tambah Tamu
                    </a>
                    <a href="{{ route('admin.tamu-undangan.export', ['graduation_event_id' => $event->id] + request()->only(['kategori', 'status', 'search'])) }}"
                       class="px-4 py-2 bg-green-700 text-white rounded-lg hover:bg-green-800" title="Berisi tautan undangan tiap tamu untuk dibagikan">
                        Ekspor Excel + tautan
                    </a>
                </div>
            @endif
        </div>

        @if(!$event)
            <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-6 text-sm text-yellow-800">
                Belum ada acara wisuda. Buat acara lebih dulu di menu Acara Wisuda, lalu tambahkan tamu undangannya di sini.
            </div>
        @else
            <!-- Statistik -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-sm text-gray-600">Total Tamu</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] }}</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-sm text-gray-600">Sudah Hadir</p>
                    <p class="text-2xl font-bold text-green-700">{{ $stats['hadir'] }}</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-sm text-gray-600">Belum Hadir</p>
                    <p class="text-2xl font-bold text-amber-700">{{ $stats['belum'] }}</p>
                </div>
            </div>

            <!-- Import -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <form action="{{ route('admin.tamu-undangan.import') }}" method="POST" enctype="multipart/form-data" class="flex flex-col md:flex-row md:items-end gap-4">
                    @csrf
                    <input type="hidden" name="graduation_event_id" value="{{ $event->id }}">
                    <div class="flex-1">
                        <label for="f-file" class="block text-sm font-medium text-gray-700 mb-1">Impor dari Excel ke acara: {{ $event->name }}</label>
                        <input id="f-file" type="file" name="file" accept=".xlsx,.xls,.csv" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @error('file') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">Impor</button>
                    <a href="{{ route('admin.tamu-undangan.template') }}" class="px-4 py-2 text-primary-600 hover:text-primary-700">Unduh template</a>
                </form>
                <p class="text-xs text-gray-500 mt-2">Tamu dengan nama dan instansi yang sama akan diperbarui, tidak digandakan, sehingga link dan QR yang sudah dibagikan tetap berlaku.</p>
            </div>

            <!-- Filter -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <form method="GET" class="flex flex-col md:flex-row md:items-end gap-4">
                    <div class="md:w-72">
                        <label for="f-graduation-event-id" class="block text-sm font-medium text-gray-700 mb-1">Acara Wisuda</label>
                        <select id="f-graduation-event-id" name="graduation_event_id" onchange="this.form.submit()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            @foreach($events as $item)
                                <option value="{{ $item->id }}" @selected($item->id === $event->id)>{{ $item->name }} ({{ $item->date->locale('id')->isoFormat('D MMM YYYY') }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex-1">
                        <label for="f-search" class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
                        <input id="f-search" type="text" name="search" value="{{ request('search') }}" placeholder="Nama, jabatan, instansi"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                    </div>
                    <div class="md:w-44">
                        <label for="f-kategori" class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                        <select id="f-kategori" name="kategori" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            <option value="">Semua</option>
                            @foreach(\App\Models\TamuUndangan::KATEGORI as $kunci => $label)
                                <option value="{{ $kunci }}" @selected(request('kategori') === $kunci)>{{ $label }} ({{ $stats['per_kategori'][$kunci]['total'] ?? 0 }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:w-36">
                        <label for="f-kelas-kursi" class="block text-sm font-medium text-gray-700 mb-1">Kelas kursi</label>
                        <select id="f-kelas-kursi" name="kelas_kursi" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            <option value="">Semua</option>
                            @foreach(\App\Models\TamuUndangan::KELAS_KURSI as $kunci => $label)
                                <option value="{{ $kunci }}" @selected(request('kelas_kursi') === $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:w-40">
                        <label for="f-status" class="block text-sm font-medium text-gray-700 mb-1">Kehadiran</label>
                        <select id="f-status" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            <option value="">Semua</option>
                            <option value="hadir" @selected(request('status') === 'hadir')>Sudah hadir</option>
                            <option value="belum" @selected(request('status') === 'belum')>Belum hadir</option>
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">Terapkan</button>
                    <a href="{{ route('admin.tamu-undangan.index', ['graduation_event_id' => $event->id]) }}" class="px-4 py-2 text-gray-600 hover:text-gray-800">Atur ulang</a>
                </form>
            </div>

            <!-- Tabel -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="relative overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jabatan / Instansi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kursi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kehadiran</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($tamus as $tamu)
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $tamu->nama }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ $tamu->jabatan ?? '-' }}
                                        @if($tamu->instansi)<span class="block text-xs text-gray-500">{{ $tamu->instansi }}</span>@endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">{{ $tamu->kategori_label }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        @if($tamu->kelas_kursi === 'vvip')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-900">VVIP</span>
                                        @elseif($tamu->kelas_kursi === 'vip')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">VIP</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm whitespace-nowrap">
                                        @if($tamu->sudahHadir())
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Hadir {{ $tamu->hadir_at->format('H:i') }}</span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">Belum hadir</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <x-menu-aksi :untuk="$tamu->nama">
                                            <form action="{{ route('admin.tamu-undangan.hadir', $tamu) }}" method="POST">
                                                @csrf
                                                @if($tamu->sudahHadir())
                                                    <input type="hidden" name="batal" value="1">
                                                    <x-menu-aksi.item onclick="return confirm('Batalkan kehadiran {{ addslashes($tamu->nama) }}?')">Batalkan kehadiran</x-menu-aksi.item>
                                                @else
                                                    <x-menu-aksi.item>Tandai hadir</x-menu-aksi.item>
                                                @endif
                                            </form>
                                            <x-menu-aksi.pemisah />
                                            <x-menu-aksi.item :href="$tamu->link" target="_blank" rel="noopener">Lihat undangan (tab baru)</x-menu-aksi.item>
                                            <x-menu-aksi.item type="button" data-link="{{ $tamu->link }}"
                                                onclick="navigator.clipboard.writeText(this.dataset.link).then(() => { this.textContent = 'Link tersalin'; setTimeout(() => this.textContent = 'Salin link undangan', 1500); })">Salin link undangan</x-menu-aksi.item>
                                            <x-menu-aksi.item :href="route('admin.tamu-undangan.edit', $tamu)">Ubah data tamu</x-menu-aksi.item>
                                            <x-menu-aksi.pemisah />
                                            <form action="{{ route('admin.tamu-undangan.destroy', $tamu) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <x-menu-aksi.item bahaya onclick="return confirm('Hapus {{ addslashes($tamu->nama) }}? Link dan QR undangannya tidak akan berlaku lagi.')">Hapus tamu</x-menu-aksi.item>
                                            </form>
                                        </x-menu-aksi>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                        Belum ada tamu undangan untuk acara ini. Tambahkan satu per satu atau import dari Excel.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{ $tamus->links() }}
        @endif
    </div>
@endsection
