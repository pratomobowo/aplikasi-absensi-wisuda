@extends('layouts.admin')

@section('title', 'Laporan Acara')

@section('content')
    @php
        $persen = fn ($nilai) => rtrim(rtrim(number_format($nilai, 1, ',', '.'), '0'), ',') . '%';
        $bagian = fn ($jumlah, $total) => $total > 0 ? min(100, round($jumlah / $total * 100, 1)) : 0;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Laporan Acara</h1>
                <p class="text-sm text-gray-600 mt-1">Kehadiran wisudawan, tamu undangan, dan konsumsi satu acara di satu halaman.</p>
            </div>
            @if($event)
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.laporan.export', ['graduation_event_id' => $event->id]) }}"
                       class="px-4 py-2 bg-green-700 text-white rounded-lg hover:bg-green-800" title="Satu berkas berisi lembar Rekap, Wisudawan, Tamu, dan Konsumsi">
                        Ekspor Excel
                    </a>
                    <a href="{{ route('admin.laporan.pdf', ['graduation_event_id' => $event->id]) }}"
                       class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700" title="Ringkasan, rekap program studi, dan daftar tamu">
                        Unduh PDF
                    </a>
                    <a href="{{ route('admin.laporan.pdf', ['graduation_event_id' => $event->id, 'daftar' => 1]) }}"
                       class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700" title="PDF yang sama ditambah daftar nama seluruh wisudawan">
                        PDF + Daftar Wisudawan
                    </a>
                </div>
            @endif
        </div>

        @if(!$event)
            <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-6 text-sm text-yellow-800">
                Belum ada acara wisuda. Buat acara lebih dulu di menu Acara Wisuda.
            </div>
        @else
            <!-- Pilih acara -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <form method="GET" class="flex flex-col md:flex-row md:items-end gap-4">
                    <div class="flex-1">
                        <label for="f-graduation-event-id" class="block text-sm font-medium text-gray-700 mb-1">Acara Wisuda</label>
                        <select id="f-graduation-event-id" name="graduation_event_id" onchange="this.form.submit()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            @foreach($events as $item)
                                <option value="{{ $item->id }}" @selected($item->id === $event->id)>{{ $item->name }} ({{ $item->date->locale('id')->isoFormat('D MMM YYYY') }})</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="text-sm text-gray-600">
                        {{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}@if($event->location_name) &middot; {{ $event->location_name }}@endif
                    </p>
                </form>
            </div>

            <!-- Ringkasan -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-sm text-gray-600">Wisudawan hadir</p>
                    <p class="text-2xl font-bold text-gray-900">
                        {{ $ringkasan['wisudawan']['hadir'] }}
                        <span class="text-sm font-medium text-gray-500">dari {{ $ringkasan['wisudawan']['total'] }}</span>
                    </p>
                    <div class="w-full bg-gray-200 rounded-full h-2 mt-4">
                        <div class="bg-primary-600 h-2 rounded-full" style="width: {{ $bagian($ringkasan['wisudawan']['hadir'], $ringkasan['wisudawan']['total']) }}%"></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">
                        {{ $persen($ringkasan['wisudawan']['persen']) }} hadir &middot; {{ $ringkasan['wisudawan']['belum'] }} belum hadir
                    </p>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-sm text-gray-600">Tamu undangan hadir</p>
                    <p class="text-2xl font-bold text-gray-900">
                        {{ $ringkasan['tamu']['hadir'] }}
                        <span class="text-sm font-medium text-gray-500">dari {{ $ringkasan['tamu']['total'] }}</span>
                    </p>
                    <div class="w-full bg-gray-200 rounded-full h-2 mt-4">
                        <div class="bg-primary-600 h-2 rounded-full" style="width: {{ $bagian($ringkasan['tamu']['hadir'], $ringkasan['tamu']['total']) }}%"></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">
                        @if($ringkasan['tamu']['total'] > 0)
                            @foreach($ringkasan['tamu']['per_kategori'] as $kategori)
                                {{ $kategori['label'] }} {{ $kategori['hadir'] }}/{{ $kategori['total'] }}@if(!$loop->last) &middot; @endif
                            @endforeach
                        @else
                            Belum ada tamu undangan untuk acara ini
                        @endif
                    </p>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-sm text-gray-600">Konsumsi diambil</p>
                    @if ($ringkasan['konsumsi']['ada_pagi'])
                    <p class="text-2xl font-bold text-gray-900">
                        {{ $ringkasan['konsumsi']['pagi'] }}
                        <span class="text-sm font-medium text-gray-500">pagi</span>
                        <span class="text-gray-500" aria-hidden="true">/</span>
                        {{ $ringkasan['konsumsi']['siang'] }}
                        <span class="text-sm font-medium text-gray-500">siang</span>
                    </p>
                    <p class="text-xs text-gray-500 mt-4">Dari {{ $ringkasan['konsumsi']['total'] }} wisudawan</p>
                    <p class="text-xs text-gray-500 mt-2">
                        Belum ambil: {{ $ringkasan['konsumsi']['belum_pagi'] }} pagi &middot; {{ $ringkasan['konsumsi']['belum_siang'] }} siang
                    </p>
                    @else
                    <p class="text-2xl font-bold text-gray-900">{{ $ringkasan['konsumsi']['siang'] }}</p>
                    <p class="text-xs text-gray-500 mt-4">Dari {{ $ringkasan['konsumsi']['total'] }} wisudawan</p>
                    <p class="text-xs text-gray-500 mt-2">Belum ambil: {{ $ringkasan['konsumsi']['belum_siang'] }}</p>
                    @endif
                </div>
            </div>

            @if($ringkasan['arsip']['total'] > 0 || $ringkasan['pendamping'] > 0)
                <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-6 text-sm text-yellow-800">
                    @if($ringkasan['arsip']['total'] > 0)
                        <p>{{ $ringkasan['arsip']['total'] }} tiket arsip acara ini sudah tidak punya data wisudawan. Tiket itu tetap dihitung di ringkasan di atas, tetapi tidak muncul di rekap program studi dan daftar nama.</p>
                    @endif
                    @if($ringkasan['pendamping'] > 0)
                        <p>Acara ini juga mencatat {{ $ringkasan['pendamping'] }} scan pendamping, di luar angka wisudawan.</p>
                    @endif
                </div>
            @endif

            <!-- Rekap per program studi -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-900">Kehadiran Wisudawan per Program Studi</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Program Studi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jenjang</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Wisudawan</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Hadir</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Belum Hadir</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Persentase</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($ringkasan['prodi'] as $prodi)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-3 text-sm text-gray-900">
                                        <a href="{{ route('admin.laporan.index', ['graduation_event_id' => $event->id, 'prodi' => $prodi['program_studi']]) }}#daftar" class="hover:text-primary-700">{{ $prodi['program_studi'] }}</a>
                                    </td>
                                    <td class="px-6 py-3 text-sm text-gray-600">{{ $prodi['jenjang'] ?? '-' }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-900 text-right">{{ $prodi['total'] }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-900 text-right">{{ $prodi['hadir'] }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-900 text-right">{{ $prodi['belum'] }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-600 text-right">{{ $persen($prodi['persen']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">Belum ada wisudawan di acara ini</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Daftar nama -->
            <div id="daftar" class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.laporan.index', ['graduation_event_id' => $event->id]) }}#daftar"
                   class="px-4 py-2 rounded-lg {{ $tab === 'wisudawan' ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                    Wisudawan ({{ $ringkasan['wisudawan']['total'] - $ringkasan['arsip']['total'] }})
                </a>
                <a href="{{ route('admin.laporan.index', ['graduation_event_id' => $event->id, 'tab' => 'tamu']) }}#daftar"
                   class="px-4 py-2 rounded-lg {{ $tab === 'tamu' ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                    Tamu Undangan ({{ $ringkasan['tamu']['total'] }})
                </a>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <form method="GET" action="{{ route('admin.laporan.index') }}#daftar" class="flex flex-col md:flex-row md:items-end gap-4">
                    <input type="hidden" name="graduation_event_id" value="{{ $event->id }}">
                    @if($tab === 'tamu')
                        <input type="hidden" name="tab" value="tamu">
                    @endif
                    <div class="flex-1">
                        <label for="f-search" class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
                        <input id="f-search" type="text" name="search" value="{{ request('search') }}" placeholder="{{ $tab === 'tamu' ? 'Nama, jabatan, instansi' : 'Nama atau NPM' }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                    </div>
                    @if($tab === 'wisudawan')
                        <div class="md:w-72">
                            <label for="f-prodi" class="block text-sm font-medium text-gray-700 mb-1">Program Studi</label>
                            <select id="f-prodi" name="prodi" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                                <option value="">Semua</option>
                                @foreach($ringkasan['prodi']->pluck('program_studi')->unique() as $nama)
                                    <option value="{{ $nama }}" @selected(request('prodi') === $nama)>{{ $nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="md:w-40">
                        <label for="f-status" class="block text-sm font-medium text-gray-700 mb-1">Kehadiran</label>
                        <select id="f-status" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            <option value="">Semua</option>
                            <option value="hadir" @selected(request('status') === 'hadir')>Sudah hadir</option>
                            <option value="belum" @selected(request('status') === 'belum')>Belum hadir</option>
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">Terapkan</button>
                    <a href="{{ route('admin.laporan.index', ['graduation_event_id' => $event->id] + ($tab === 'tamu' ? ['tab' => 'tamu'] : [])) }}#daftar" class="px-4 py-2 text-gray-600 hover:text-gray-800">Atur ulang</a>
                </form>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    @if($tab === 'wisudawan')
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">NPM</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Program Studi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kursi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kehadiran</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Konsumsi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse($wisudawan as $mahasiswa)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">{{ $mahasiswa->npm }}</td>
                                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $mahasiswa->nama }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600">
                                            {{ $mahasiswa->program_studi }}@if($mahasiswa->jenjang) ({{ $mahasiswa->jenjang }})@endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600">{{ $mahasiswa->nomor_kursi ?? '-' }}</td>
                                        <td class="px-6 py-4 text-sm whitespace-nowrap">
                                            @if($mahasiswa->hadir_at)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Hadir {{ $mahasiswa->hadir_at->format('H:i') }}</span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">Belum hadir</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm whitespace-nowrap">
                                            @if ($ringkasan['konsumsi']['ada_pagi'])
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $mahasiswa->konsumsi_pagi_at ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">Pagi</span>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $mahasiswa->konsumsi_siang_at ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">Siang</span>
                                            @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $mahasiswa->konsumsi_siang_at ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">{{ $mahasiswa->konsumsi_siang_at ? 'Sudah ' . $mahasiswa->konsumsi_siang_at->format('H:i') : 'Belum' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">Tidak ada wisudawan yang cocok dengan saringan ini</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jabatan / Instansi</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kursi</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kehadiran</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dicatat Oleh</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @forelse($tamu as $item)
                                        <tr class="hover:bg-gray-50 align-top">
                                            <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $item->nama }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-600">
                                                {{ $item->jabatan ?? '-' }}
                                                @if($item->instansi)<span class="block text-xs text-gray-500">{{ $item->instansi }}</span>@endif
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">{{ $item->kategori_label }}</span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-600">{{ $item->kelas_kursi_label ?? '-' }}</td>
                                            <td class="px-6 py-4 text-sm whitespace-nowrap">
                                                @if($item->sudahHadir())
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Hadir {{ $item->hadir_at->format('H:i') }}</span>
                                                @else
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">Belum hadir</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-600">{{ $item->sudahHadir() ? ($item->scanner->name ?? '-') : '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                                Tidak ada tamu yang cocok. Tamu undangan dikelola di menu Tamu Undangan.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            {{ ($tab === 'wisudawan' ? $wisudawan : $tamu)->fragment('daftar')->links() }}
        @endif
    </div>
@endsection
