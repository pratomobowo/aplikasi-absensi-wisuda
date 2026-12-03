@extends('layouts.admin')

@section('title', 'Acara Wisuda')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Acara Wisuda</h1>
            <a href="{{ route('admin.graduation-events.create') }}" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                + Tambah Acara
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <form method="GET" class="flex flex-wrap items-end gap-4">
                <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
                    <label for="f-search" class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
                    <input id="f-search" type="text" name="search" value="{{ request('search') }}" placeholder="Nama acara"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div class="w-full sm:w-48">
                    <label for="f-status" class="block text-sm font-medium text-gray-700 mb-1">Status acara</label>
                    <select id="f-status" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="">Semua Status</option>
                        <option value="upcoming" {{ request('status') === 'upcoming' ? 'selected' : '' }}>Akan Datang</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai (Arsip)</option>
                    </select>
                </div>
                <div class="w-full sm:w-40">
                    <label for="f-date-from" class="block text-sm font-medium text-gray-700 mb-1">Dari</label>
                    <input id="f-date-from" type="date" name="date_from" value="{{ request('date_from') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div class="w-full sm:w-40">
                    <label for="f-date-until" class="block text-sm font-medium text-gray-700 mb-1">Sampai</label>
                    <input id="f-date-until" type="date" name="date_until" value="{{ request('date_until') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">Terapkan</button>
                <a href="{{ route('admin.graduation-events.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800">Atur ulang</a>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="relative overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Acara</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jadwal</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Lokasi</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Tiket</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($events as $event)
                            @php
                                $statusColors = [
                                    'upcoming' => 'bg-blue-100 text-blue-800',
                                    'active' => 'bg-green-100 text-green-800',
                                    'completed' => 'bg-gray-100 text-gray-800',
                                ];
                                $statusLabels = [
                                    'upcoming' => 'Akan Datang',
                                    'active' => 'Aktif',
                                    'completed' => 'Selesai',
                                ];
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-4 text-sm font-medium {{ $event->status === 'completed' ? 'text-gray-500' : 'text-gray-900' }}">{{ $event->name }}</td>
                                <td class="px-4 py-4 text-sm text-gray-600 whitespace-nowrap">
                                    {{ $event->date->locale('id')->isoFormat('D MMM YYYY') }}
                                    <span class="block text-xs text-gray-500 tabular-nums">Pukul {{ $event->time->format('H.i') }}</span>
                                </td>
                                <td class="px-4 py-4 text-sm text-gray-600 min-w-40">{{ $event->location_name }}</td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-xs font-medium {{ $statusColors[$event->status] ?? 'bg-gray-100 text-gray-800' }}">
                                        {{ $statusLabels[$event->status] ?? $event->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right text-sm text-gray-600 tabular-nums">{{ number_format($event->graduation_tickets_count, 0, ',', '.') }}</td>
                                <td class="px-4 py-4 text-right">
                                    <x-menu-aksi :untuk="$event->name">
                                        <x-menu-aksi.item :href="route('admin.graduation-events.edit', $event)">Ubah acara</x-menu-aksi.item>
                                        <x-menu-aksi.item :href="route('admin.graduation-events.konten', $event)">Konten publik</x-menu-aksi.item>
                                        @if($event->status !== 'active')
                                            <form action="{{ route('admin.graduation-events.set-active', $event) }}" method="POST">
                                                @csrf
                                                <x-menu-aksi.item>Jadikan acara aktif</x-menu-aksi.item>
                                            </form>
                                        @endif
                                        <x-menu-aksi.pemisah />
                                        <form action="{{ route('admin.graduation-events.generate-tickets', $event) }}" method="POST">
                                            @csrf
                                            <x-menu-aksi.item>Buat tiket</x-menu-aksi.item>
                                        </form>
                                        <x-menu-aksi.item :href="route('admin.graduation-events.export-tickets', $event)">Ekspor tiket</x-menu-aksi.item>
                                        <x-menu-aksi.pemisah />
                                        <form action="{{ route('admin.graduation-events.destroy', $event) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <x-menu-aksi.item bahaya onclick="return confirm('Hapus acara {{ addslashes($event->name) }}?')">Hapus acara</x-menu-aksi.item>
                                        </form>
                                    </x-menu-aksi>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data acara</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $events->links() }}
        </div>
    </div>
@endsection