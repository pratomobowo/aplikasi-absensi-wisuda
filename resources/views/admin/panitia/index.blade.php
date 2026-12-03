@extends('layouts.admin')

@section('title', 'Panitia')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Panitia</h1>
            <p class="text-sm text-gray-600 mt-1">Panitia ditentukan per acara dan dipilih dari SIAKAD. Mereka masuk lewat SSO; aksesnya berakhir saat dihapus atau acaranya selesai.</p>
        </div>

        @if(!$event)
            <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-6 text-sm text-yellow-800">
                Belum ada acara wisuda. Buat acara lebih dulu di menu Acara Wisuda, lalu tambahkan panitianya di sini.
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
                        {{ $panitia->count() }} panitia
                        @foreach(\App\Models\Panitia::JENIS as $kunci => $label)
                            &middot; {{ $label }} {{ $panitia->where('jenis', $kunci)->count() }}
                        @endforeach
                    </p>
                </form>
            </div>

            @if($event->status === 'completed')
                <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-6 text-sm text-yellow-800">
                    Acara ini sudah selesai, jadi panitianya tidak lagi bisa masuk.
                </div>
            @endif

            <livewire:admin.tambah-panitia :event-id="$event->id" :key="'tambah-panitia-'.$event->id" />

            <!-- Daftar panitia -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jenis</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Peran dan Tugas</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Terakhir Masuk</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($panitia as $item)
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="px-4 py-4 text-sm font-medium text-gray-900">
                                        {{ $item->nama }}
                                        @if($item->email)<span class="block text-xs text-gray-500">{{ $item->email }}</span>@endif
                                    </td>
                                    <td class="px-4 py-4 text-sm whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">{{ $item->jenis_label }}</span>
                                        <span class="block text-xs text-gray-500 mt-1">{{ $item->label_nomor }} {{ $item->nomor_induk }}</span>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-gray-600">{{ $item->unit ?? '-' }}</td>
                                    <td class="px-4 py-4 text-sm">
                                        <form action="{{ route('admin.panitia.update', $item) }}" method="POST" class="flex items-end space-x-3">
                                            @csrf
                                            @method('PUT')
                                            <div class="space-y-2">
                                                <select name="peran" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                                                    @foreach(\App\Models\Panitia::PERAN as $kunci => $label)
                                                        <option value="{{ $kunci }}" @selected($item->peran === $kunci)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="tugas" value="{{ $item->tugas }}" placeholder="Tugas (opsional)" style="min-width: 13rem"
                                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                                            </div>
                                            <button type="submit" class="py-2 text-primary-600 hover:text-primary-800">Simpan</button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-gray-600 whitespace-nowrap">
                                        {{ $item->terakhir_masuk_at ? $item->terakhir_masuk_at->locale('id')->isoFormat('D MMM YYYY HH.mm') : 'Belum pernah' }}
                                    </td>
                                    <td class="px-4 py-4 text-sm whitespace-nowrap">
                                        <form action="{{ route('admin.panitia.destroy', $item) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800" onclick="return confirm('Hapus {{ addslashes($item->nama) }} dari panitia? Aksesnya langsung berakhir.')">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                        Belum ada panitia untuk acara ini. Cari orangnya di SIAKAD lewat formulir di atas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
