@extends('layouts.admin')

@section('title', 'Kehadiran')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Kehadiran</h1>
        </div>

        <!-- Manual Attendance -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Tambah Kehadiran Manual</h2>
            <form action="{{ route('admin.attendance.manual') }}" method="POST" class="flex flex-wrap items-end gap-4">
                @csrf
                <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
                    <label for="f-nim" class="block text-sm font-medium text-gray-700 mb-1">NPM/NIM Mahasiswa *</label>
                    <input id="f-nim" type="text" name="nim" required placeholder="Contoh: 1112197004"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">Tambah Kehadiran</button>
            </form>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <form method="GET" class="flex flex-wrap items-end gap-4">
                <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
                    <label for="f-search" class="block text-sm font-medium text-gray-700 mb-1">Cari Nama</label>
                    <input id="f-search" type="text" name="search" value="{{ request('search') }}" placeholder="Nama mahasiswa atau tamu"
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
                <div class="w-full sm:w-40">
                    <label for="f-role" class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                    <select id="f-role" name="role" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="">Semua</option>
                        <option value="mahasiswa" {{ request('role') === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                        <option value="tamu" {{ request('role') === 'tamu' ? 'selected' : '' }}>Tamu Undangan</option>
                    </select>
                </div>
                <div class="w-full sm:w-40">
                    <label for="f-scanned-from" class="block text-sm font-medium text-gray-700 mb-1">Dari Tanggal</label>
                    <input id="f-scanned-from" type="date" name="scanned_from" value="{{ request('scanned_from') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div class="w-full sm:w-40">
                    <label for="f-scanned-until" class="block text-sm font-medium text-gray-700 mb-1">Sampai Tanggal</label>
                    <input id="f-scanned-until" type="date" name="scanned_until" value="{{ request('scanned_until') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">Terapkan</button>
                <a href="{{ route('admin.attendance.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800">Atur ulang</a>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Acara</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu Scan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Scanner</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @php
                            $roleColors = [
                                'mahasiswa' => 'bg-blue-100 text-blue-800',
                                'pendamping1' => 'bg-green-100 text-green-800',
                                'pendamping2' => 'bg-yellow-100 text-yellow-800',
                                'tamu' => 'bg-purple-100 text-purple-800',
                            ];
                            $roleLabels = [
                                'mahasiswa' => 'Mahasiswa',
                                'pendamping1' => 'Pendamping 1',
                                'pendamping2' => 'Pendamping 2',
                                'tamu' => 'Tamu',
                            ];
                        @endphp
                        @forelse($attendances as $attendance)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    {{ $attendance->nama ?? 'Unknown' }}
                                    @if($attendance->jenis === 'tamu' && $attendance->keterangan)
                                        <span class="block text-xs text-gray-500">{{ $attendance->keterangan }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $roleColors[$attendance->role] ?? 'bg-gray-100 text-gray-800' }}">
                                        {{ $roleLabels[$attendance->role] ?? $attendance->role }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $attendance->acara ?? '-' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $attendance->waktu->locale('id')->isoFormat('D MMM YYYY HH.mm.ss') }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $attendance->petugas ?? 'System' }}</td>
                                <td class="px-6 py-4 text-sm">
                                    @if($attendance->jenis === 'tamu')
                                        <form action="{{ route('admin.tamu-undangan.hadir', $attendance->model) }}" method="POST" class="inline" onsubmit="return confirm('Batalkan kehadiran tamu ini?')">
                                            @csrf
                                            <input type="hidden" name="batal" value="1">
                                            <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.attendance.destroy', $attendance->model) }}" method="POST" class="inline" onsubmit="return confirm('Hapus kehadiran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data kehadiran</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $attendances->links() }}
        </div>
    </div>
@endsection