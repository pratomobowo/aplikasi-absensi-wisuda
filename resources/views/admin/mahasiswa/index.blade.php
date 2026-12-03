@extends('layouts.admin')

@section('title', 'Wisudawan')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Wisudawan</h1>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.mahasiswa.create') }}" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                    + Tambah Wisudawan
                </a>
                <a href="{{ route('admin.mahasiswa.export', request()->only(['graduation_event_id', 'program_studi', 'search'])) }}" class="px-4 py-2 bg-green-700 text-white rounded-lg hover:bg-green-800"
                   title="Ekspor mengikuti filter yang sedang dipakai">
                    Ekspor Excel{{ request()->hasAny(['graduation_event_id', 'program_studi', 'search']) ? ' (sesuai filter)' : '' }}
                </a>
            </div>
        </div>

        <!-- Import Section -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <form action="{{ route('admin.mahasiswa.import') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-end gap-4">
                @csrf
                <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
                    <label for="f-file" class="block text-sm font-medium text-gray-700 mb-1">Impor Data Wisudawan</label>
                    <input id="f-file" type="file" name="file" accept=".xlsx,.xls,.csv" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div class="w-full sm:w-64">
                    <label for="f-graduation-event-id" class="block text-sm font-medium text-gray-700 mb-1">Masukkan ke Acara</label>
                    <select id="f-graduation-event-id" name="graduation_event_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="">Belum ditentukan</option>
                        @foreach($events as $event)
                            <option value="{{ $event->id }}">{{ $event->name }} ({{ $event->date->locale('id')->isoFormat('D MMM YYYY') }})</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">Impor</button>
                <a href="{{ route('admin.mahasiswa.template') }}" class="px-4 py-2 text-primary-600 hover:text-primary-700">Unduh template</a>
            </form>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <form method="GET" class="flex flex-wrap items-end gap-4">
                <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
                    <label for="f-search" class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
                    <input id="f-search" type="text" name="search" value="{{ request('search') }}" placeholder="NPM, Nama, Email, Program Studi"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div class="w-full sm:w-64">
                    <label for="f-graduation-event-id-2" class="block text-sm font-medium text-gray-700 mb-1">Acara Wisuda</label>
                    <select id="f-graduation-event-id-2" name="graduation_event_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="">Semua Acara</option>
                        @foreach($events as $event)
                            <option value="{{ $event->id }}" {{ request('graduation_event_id') == $event->id ? 'selected' : '' }}>
                                {{ $event->name }} ({{ $event->date->locale('id')->isoFormat('D MMM YYYY') }}) - {{ $jumlahPerAcara[$event->id] ?? 0 }} wisudawan
                            </option>
                        @endforeach
                        <option value="none" {{ request('graduation_event_id') === 'none' ? 'selected' : '' }}>Belum masuk acara mana pun - {{ $jumlahTanpaAcara }} mahasiswa</option>
                    </select>
                </div>
                <div class="w-full sm:w-64">
                    <label for="f-program-studi" class="block text-sm font-medium text-gray-700 mb-1">Program Studi</label>
                    <select id="f-program-studi" name="program_studi" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="">Semua Program Studi</option>
                        @foreach($programStudis as $ps)
                            <option value="{{ $ps }}" {{ request('program_studi') == $ps ? 'selected' : '' }}>{{ $ps }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">Terapkan</button>
                <a href="{{ route('admin.mahasiswa.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800">Atur ulang</a>
            </form>
        </div>

        <!-- Bulk Actions -->
        <form id="bulk-form" action="{{ route('admin.mahasiswa.bulk-delete') }}" method="POST" class="mb-4">
            @csrf
            @method('DELETE')
            
            <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" id="select-all" aria-label="Pilih semua" class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                        <span class="ml-2 text-sm font-medium text-gray-700">Pilih Semua</span>
                    </label>
                    <span id="selected-count" class="text-sm text-gray-500">0 dipilih</span>
                </div>
                
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 disabled:opacity-50 disabled:cursor-not-allowed" disabled id="bulk-delete-btn">
                    Hapus Terpilih
                </button>
            </div>
            <!-- Container for dynamic hidden inputs -->
            <div id="bulk-inputs"></div>
        </form>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase w-10"></th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">NPM</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Program Studi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">IPK</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Yudisium</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Acara Wisuda</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Foto</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($mahasiswas as $mahasiswa)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <input type="checkbox" name="ids[]" value="{{ $mahasiswa->id }}" class="row-checkbox h-4 w-4 text-primary-600 border-gray-300 rounded" form="bulk-form">
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $mahasiswa->npm }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $mahasiswa->nama }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $mahasiswa->program_studi }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ number_format($mahasiswa->ipk, 2) }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $mahasiswa->yudisium ?? '-' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    @php
                                        $acaraMahasiswa = $mahasiswa->graduationEvent
                                            ? collect([$mahasiswa->graduationEvent])
                                            : $mahasiswa->graduationTickets->pluck('graduationEvent')->filter()->unique('id');
                                    @endphp
                                    @forelse($acaraMahasiswa as $acara)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $acara->status === 'completed' ? 'bg-gray-100 text-gray-700' : 'bg-blue-100 text-blue-800' }} mb-1">
                                            {{ $acara->name }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-gray-400">Belum masuk acara</span>
                                    @endforelse
                                    @if($mahasiswa->graduationTickets->isEmpty())
                                        <span class="block text-xs text-gray-400">Belum ada tiket</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($mahasiswa->foto_wisuda && \Illuminate\Support\Facades\Storage::disk('public')->exists('graduation-photos/' . $mahasiswa->foto_wisuda))
                                        <img src="{{ $mahasiswa->foto_wisuda_url }}" alt="Foto" class="w-10 h-10 rounded-full object-cover">
                                    @else
                                        <span class="text-xs text-gray-400">Belum upload</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm space-x-2">
                                    <a href="{{ route('admin.mahasiswa.edit', $mahasiswa) }}" class="text-primary-600 hover:text-primary-800">Ubah</a>
                                    <form action="{{ route('admin.mahasiswa.reset-password', $mahasiswa) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-primary-700 hover:text-primary-900" onclick="return confirm('Reset password ke NPM?')">Reset Password</button>
                                    </form>
                                    <form action="{{ route('admin.mahasiswa.destroy', $mahasiswa) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800" onclick="return confirm('Hapus mahasiswa ini?')">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data wisudawan untuk acara ini</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $mahasiswas->links() }}
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAllCheckbox = document.getElementById('select-all');
            const rowCheckboxes = document.querySelectorAll('.row-checkbox');
            const bulkDeleteBtn = document.getElementById('bulk-delete-btn');
            const selectedCountSpan = document.getElementById('selected-count');
            const bulkForm = document.getElementById('bulk-form');
            const bulkInputs = document.getElementById('bulk-inputs');

            function updateSelectedCount() {
                const checked = document.querySelectorAll('.row-checkbox:checked');
                const count = checked.length;
                const total = rowCheckboxes.length;
                
                selectedCountSpan.textContent = count + ' dipilih';
                bulkDeleteBtn.disabled = count === 0;
                
                // Update select all checkbox state
                if (count === 0) {
                    selectAllCheckbox.checked = false;
                    selectAllCheckbox.indeterminate = false;
                } else if (count === total) {
                    selectAllCheckbox.checked = true;
                    selectAllCheckbox.indeterminate = false;
                } else {
                    selectAllCheckbox.checked = false;
                    selectAllCheckbox.indeterminate = true;
                }
            }

            selectAllCheckbox.addEventListener('change', function() {
                const isChecked = selectAllCheckbox.checked;
                rowCheckboxes.forEach(cb => {
                    cb.checked = isChecked;
                });
                updateSelectedCount();
            });

            rowCheckboxes.forEach(cb => {
                cb.addEventListener('change', updateSelectedCount);
            });

            // Form submit handler
            bulkForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const checked = document.querySelectorAll('.row-checkbox:checked');
                if (checked.length === 0) {
                    alert('Pilih minimal satu data untuk dihapus.');
                    return;
                }
                
                if (!confirm('Yakin ingin menghapus ' + checked.length + ' data wisudawan?')) {
                    return;
                }
                
                // Clear previous inputs
                bulkInputs.innerHTML = '';
                
                // Add hidden inputs for selected IDs
                checked.forEach(cb => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = cb.value;
                    bulkInputs.appendChild(input);
                });
                
                // Submit the form
                bulkForm.submit();
            });
        });
    </script>
    @endpush
@endsection