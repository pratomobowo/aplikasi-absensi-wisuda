@extends('layouts.admin')

@section('title', 'Log Aktivitas')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Log Aktivitas</h1>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <form method="GET" class="flex flex-wrap items-end gap-4">
                <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
                    <label for="f-search" class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
                    <input id="f-search" type="text" name="search" value="{{ request('search') }}" placeholder="User, action, description"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div class="w-full sm:w-40">
                    <label for="f-action" class="block text-sm font-medium text-gray-700 mb-1">Aksi</label>
                    <select id="f-action" name="action" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="">Semua</option>
                        @foreach($actions as $action)
                            <option value="{{ $action }}" {{ request('action') == $action ? 'selected' : '' }}>{{ $action }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full sm:w-40">
                    <label for="f-user-type" class="block text-sm font-medium text-gray-700 mb-1">User Type</label>
                    <select id="f-user-type" name="user_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="">Semua</option>
                        <option value="admin" {{ request('user_type') === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="scanner" {{ request('user_type') === 'scanner' ? 'selected' : '' }}>Scanner</option>
                        <option value="mahasiswa" {{ request('user_type') === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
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
                <a href="{{ route('admin.activity-logs.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800">Atur ulang</a>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Model</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($logs as $log)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">{{ $log->created_at->locale('id')->isoFormat('D MMM YYYY HH.mm.ss') }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $log->user_name ?? 'Unknown' }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $log->model ?? '-' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600 max-w-md truncate">{{ $log->description ?? '-' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $log->ip_address ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data log</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    </div>
@endsection