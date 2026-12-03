@extends('layouts.admin')

@section('title', 'Buku Wisuda')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Buku Wisuda</h1>
            <a href="{{ route('admin.buku-wisuda.create') }}" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                + Unggah Buku
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <form method="GET" class="flex flex-wrap items-end gap-4">
                <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
                    <label for="f-search" class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
                    <input id="f-search" type="text" name="search" value="{{ request('search') }}" placeholder="Nama file, slug"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div class="w-full sm:w-48">
                    <label for="f-graduation-event-id" class="block text-sm font-medium text-gray-700 mb-1">Acara</label>
                    <select id="f-graduation-event-id" name="graduation_event_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="">Semua Acara</option>
                        @foreach($events as $id => $name)
                            <option value="{{ $id }}" {{ request('graduation_event_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">Terapkan</button>
                <a href="{{ route('admin.buku-wisuda.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800">Atur ulang</a>
            </form>
        </div>

        <!-- Events Without Buku Wisuda -->
        @if($eventsWithoutBuku->count() > 0)
            <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-6">
                <h3 class="text-lg font-semibold text-yellow-900 mb-3">Acara Belum Memiliki Buku Wisuda</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($eventsWithoutBuku as $event)
                        <div class="bg-white p-4 rounded-lg border border-yellow-200">
                            <p class="font-medium text-gray-900">{{ $event->name }}</p>
                            <p class="text-sm text-gray-600 mb-3">{{ $event->date->locale('id')->isoFormat('D MMM YYYY') }}</p>
                            <a href="{{ route('admin.buku-wisuda.preview', $event) }}" 
                               class="inline-flex items-center px-3 py-1.5 bg-primary-600 text-white text-sm rounded hover:bg-primary-700">
                                Pratinjau & Generate
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="relative overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Acara</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama File</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ukuran</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Downloads</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($bukuWisudas as $buku)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $buku->graduationEvent->name ?? '-' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900 truncate max-w-xs">{{ $buku->filename }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        @if($buku->status === 'draft') bg-gray-100 text-gray-800
                                        @elseif($buku->status === 'generated') bg-yellow-100 text-yellow-800
                                        @else bg-green-100 text-green-800
                                        @endif">
                                        {{ ucfirst($buku->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $buku->getHumanFileSize() }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        {{ $buku->download_count }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <x-menu-aksi :untuk="$buku->graduationEvent->name ?? $buku->filename">
                                        <x-menu-aksi.item :href="route('admin.buku-wisuda.preview', $buku->graduation_event_id)">Pratinjau</x-menu-aksi.item>
                                        <x-menu-aksi.item :href="route('buku-wisuda.admin-viewer', $buku->slug)" target="_blank">Lihat buku (tab baru)</x-menu-aksi.item>
                                        <x-menu-aksi.item :href="route('admin.buku-wisuda.edit', $buku)">Ubah</x-menu-aksi.item>
                                        <x-menu-aksi.pemisah />
                                        <form action="{{ route('admin.buku-wisuda.destroy', $buku) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <x-menu-aksi.item bahaya onclick="return confirm('Hapus buku ini?')">Hapus buku</x-menu-aksi.item>
                                        </form>
                                    </x-menu-aksi>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data buku wisuda</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $bukuWisudas->links() }}
        </div>
    </div>
@endsection