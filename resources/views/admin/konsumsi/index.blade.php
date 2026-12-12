@extends('layouts.admin')

@section('title', 'Konsumsi')

@section('content')
    {{-- Tanpa jatah pagi, konsumsi cukup satu kali (dicatat di kolom siang). --}}
    @php $adaPagi = (bool) config('scanner.konsumsi_pagi'); @endphp
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Konsumsi</h1>
        </div>

        <!-- Search Only -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <form method="GET" class="flex flex-wrap items-end gap-4">
                <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
                    <label for="f-search" class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
                    <input id="f-search" type="text" name="search" value="{{ request('search') }}" placeholder="Nama mahasiswa, NPM"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">Cari</button>
                @if(request('search'))
                    <a href="{{ route('admin.konsumsi.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800">Atur ulang</a>
                @endif
            </form>
        </div>

        <!-- Bulk Actions -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <form id="bulk-form" method="POST" class="flex flex-wrap items-center gap-3">
                @csrf
                <button type="button" onclick="bulkAction('{{ route('admin.konsumsi.bulk-mark-received') }}')"
                        class="px-4 py-2 bg-green-700 text-white rounded-lg hover:bg-green-800">
                    {{ $adaPagi ? 'Tandai Pagi' : 'Tandai sudah ambil' }}
                </button>
                <button type="button" onclick="bulkAction('{{ route('admin.konsumsi.bulk-mark-not-received') }}')"
                        class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                    Batalkan semua
                </button>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                <input type="checkbox" id="select-all" aria-label="Pilih semua" class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mahasiswa</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">NPM</th>
                            @if ($adaPagi)
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pagi</th>
                            @endif
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ $adaPagi ? 'Siang' : 'Konsumsi' }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($tickets as $ticket)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <input type="checkbox" name="ids[]" value="{{ $ticket->id }}" class="row-checkbox h-4 w-4 text-primary-600 border-gray-300 rounded">
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $ticket->mahasiswa->nama ?? 'Unknown' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $ticket->mahasiswa->npm ?? '-' }}</td>
                                @if ($adaPagi)
                                <td class="px-6 py-4">
                                    @if($ticket->konsumsi_pagi_at && strlen($ticket->konsumsi_pagi_at) > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">✓ {{ \Carbon\Carbon::parse($ticket->konsumsi_pagi_at)->format('H:i') }}</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">-</span>
                                    @endif
                                </td>
                                @endif
                                <td class="px-6 py-4">
                                    @if($ticket->konsumsi_siang_at && strlen($ticket->konsumsi_siang_at) > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">✓ {{ \Carbon\Carbon::parse($ticket->konsumsi_siang_at)->format('H:i') }}</span>
                                    @elseif($adaPagi && $ticket->konsumsi_pagi_at && strlen($ticket->konsumsi_pagi_at) > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Menunggu</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="flex items-center gap-2">
                                        {{-- Tombol Tandai --}}
                                        @if (! $adaPagi)
                                            @if (! $ticket->konsumsi_siang_at)
                                                <form action="{{ route('admin.konsumsi.toggle', $ticket) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" class="text-primary-600 hover:text-primary-800 font-medium">Tandai sudah ambil</button>
                                                </form>
                                            @else
                                                <form action="{{ route('admin.konsumsi.reset', [$ticket, 'siang']) }}" method="POST" class="inline"
                                                      onsubmit="return confirm('Batalkan konsumsi untuk mahasiswa ini?')">
                                                    @csrf
                                                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs border border-red-300 rounded px-2 py-0.5">Batalkan</button>
                                                </form>
                                            @endif
                                        @elseif(!$ticket->konsumsi_pagi_at)
                                            <form action="{{ route('admin.konsumsi.toggle', $ticket) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="text-primary-600 hover:text-primary-800 font-medium">
                                                    Tandai Pagi
                                                </button>
                                            </form>
                                        @elseif(!$ticket->konsumsi_siang_at)
                                            <form action="{{ route('admin.konsumsi.toggle', $ticket) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="text-primary-600 hover:text-primary-800 font-medium">
                                                    Tandai Siang
                                                </button>
                                            </form>
                                        @endif
    
                                        {{-- Tombol Reset --}}
                                        @if (! $adaPagi)
                                        @elseif($ticket->konsumsi_siang_at)
                                            <form action="{{ route('admin.konsumsi.reset', [$ticket, 'siang']) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Reset konsumsi siang untuk mahasiswa ini?')">
                                                @csrf
                                                <button type="submit" class="text-red-500 hover:text-red-700 text-xs border border-red-300 rounded px-2 py-0.5">
                                                    Batalkan siang
                                                </button>
                                            </form>
                                        @elseif($ticket->konsumsi_pagi_at)
                                            <form action="{{ route('admin.konsumsi.reset', [$ticket, 'pagi']) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Reset konsumsi pagi untuk mahasiswa ini?')">
                                                @csrf
                                                <button type="submit" class="text-red-500 hover:text-red-700 text-xs border border-red-300 rounded px-2 py-0.5">
                                                    Batalkan pagi
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $adaPagi ? 6 : 5 }}" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data konsumsi</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $tickets->withQueryString()->links() }}
        </div>
    </div>

    @push('scripts')
    <script>
        document.getElementById('select-all').addEventListener('change', function() {
            document.querySelectorAll('.row-checkbox').forEach(cb => {
                cb.checked = this.checked;
            });
        });

        function bulkAction(url) {
            const form = document.getElementById('bulk-form');
            const checked = document.querySelectorAll('.row-checkbox:checked');

            if (checked.length === 0) {
                alert('Pilih minimal satu data.');
                return;
            }

            if (!confirm('Yakin ingin melakukan aksi ini?')) {
                return;
            }

            form.querySelectorAll('input[type="hidden"]').forEach(el => el.remove());

            checked.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = cb.value;
                form.appendChild(input);
            });

            form.action = url;
            form.submit();
        }
    </script>
    @endpush
@endsection