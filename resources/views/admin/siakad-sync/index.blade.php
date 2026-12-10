@extends('layouts.admin')

@section('title', 'Sinkron SIAKAD')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Sinkron Data SIAKAD</h1>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Wisudawan</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ number_format($stats['total_mahasiswa']) }}</p>
                    </div>
                    <div class="p-3 bg-blue-50 rounded-lg">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Dengan Foto</p>
                        <p class="text-3xl font-bold text-green-700 mt-1">{{ number_format($stats['with_photo']) }}</p>
                    </div>
                    <div class="p-3 bg-green-50 rounded-lg">
                        <svg class="w-6 h-6 text-green-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Tanpa Foto</p>
                        <p class="text-3xl font-bold text-red-600 mt-1">{{ number_format($stats['without_photo']) }}</p>
                    </div>
                    <div class="p-3 bg-red-50 rounded-lg">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="border-b border-gray-200">
                <nav class="flex -mb-px">
                    <button onclick="switchTab('bulk')" id="tab-bulk" class="tab-btn px-6 py-4 text-sm font-medium border-b-2 border-primary-500 text-primary-600">
                        Sync Massal
                    </button>
                    <button onclick="switchTab('single')" id="tab-single" class="tab-btn px-6 py-4 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                        Sync per NIM
                    </button>
                </nav>
            </div>

            <!-- Tab: Sync Massal -->
            <div id="content-bulk" class="p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Ambil Data dari SIAKAD</h2>
            
            <form action="{{ route('admin.siakad-sync.preview') }}" method="POST" data-kirim-sekali>
                @csrf
                <div class="space-y-4">
                    <div class="flex flex-col md:flex-row gap-4 items-start md:items-end">
                        <div class="w-full md:w-72">
                            <label for="periode" class="block text-sm font-medium text-gray-700 mb-1">Periode Akademik *</label>
                            @if(!empty($periodeList))
                                <select id="periode" name="periode" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                                    <option value="">Pilih periode</option>
                                    @foreach($periodeList as $periode)
                                        <option value="{{ $periode['id'] }}" @selected(old('periode') === $periode['id'])>{{ $periode['nama'] }} ({{ $periode['id'] }})</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-gray-500 mt-1">Daftar periode diambil langsung dari SIAKAD.</p>
                            @else
                                <input id="periode" type="text" name="periode" required inputmode="numeric" pattern="[0-9]{5}" maxlength="5" value="{{ old('periode') }}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="Contoh: 20252">
                                <p class="text-xs text-red-600 mt-1">Daftar periode tidak bisa diambil dari SIAKAD{{ $periodeError ? ' (' . $periodeError . ')' : '' }}. Isi kode periode 5 digit secara manual.</p>
                            @endif
                            @error('periode')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <button type="submit" data-label-proses="Memulai…" class="w-full md:w-auto px-6 py-2.5 bg-primary-600 text-white font-medium rounded-lg hover:bg-primary-700 disabled:opacity-60 disabled:cursor-wait">
                                Pratinjau Data
                            </button>
                        </div>
                    </div>
                </div>
            </form>
            </div>

            <!-- Tab: Sync per NIM -->
            <div id="content-single" class="p-6 hidden">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Sync Data per NIM</h2>
                <p class="text-sm text-gray-600 mb-4">Cocok untuk test download foto atau update data satu mahasiswa saja.</p>

                <form action="{{ route('admin.siakad-sync.sync-single') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="flex flex-col md:flex-row gap-4 items-start md:items-end">
                        <div class="w-full md:w-80">
                            <label for="f-nim" class="block text-sm font-medium text-gray-700 mb-1">NPM / NIM *</label>
                            <input id="f-nim" type="text" name="nim" required 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
                                   placeholder="Contoh: 2112217019">
                            <p class="text-xs text-gray-500 mt-1">Masukkan NPM mahasiswa yang ingin di-sync</p>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="flex items-center">
                                <input type="checkbox" name="download_photo" value="1" checked
                                       class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-700">Unduh foto</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="create_event" value="1" checked
                                       class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-700">Tautkan ke acara wisuda sesuai jadwal SIAKAD</span>
                            </label>
                        </div>
                        <div>
                            <button type="submit" 
                                    class="w-full md:w-auto px-6 py-2.5 bg-primary-600 text-white font-medium rounded-lg hover:bg-primary-700"
                                    onclick="this.disabled=true; this.innerHTML='Memproses...'; this.form.submit();">
                                Sync Sekarang
                            </button>
                        </div>
                    </div>
                </form>

                @if(session('sync_single_result'))
                    @php $result = session('sync_single_result'); @endphp
                    <div class="mt-6 p-4 rounded-lg {{ $result['success'] ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' }}">
                        <h3 class="font-semibold {{ $result['success'] ? 'text-green-800' : 'text-red-800' }} mb-2">
                            {{ $result['success'] ? 'Sync Berhasil' : 'Sync Gagal' }}
                        </h3>
                        <div class="text-sm space-y-1 {{ $result['success'] ? 'text-green-700' : 'text-red-700' }}">
                            <p><strong>NIM:</strong> {{ $result['nim'] }}</p>
                            <p><strong>Nama:</strong> {{ $result['nama'] ?? '-' }}</p>
                            <p><strong>Status:</strong> {{ $result['message'] }}</p>
                            @if(isset($result['photo_downloaded']))
                                <p><strong>Foto:</strong> {{ $result['photo_downloaded'] ? 'Berhasil didownload' : 'Tidak tersedia / gagal didownload' }}</p>
                            @endif
                            @if(isset($result['error']))
                                <p><strong>Error:</strong> {{ $result['error'] }}</p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Sync otomatis -->
        <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-6" aria-labelledby="judul-otomatis">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 id="judul-otomatis" class="text-lg font-semibold text-gray-900">Sync Otomatis</h2>
                        @if($otomatis['aktif'] && $otomatis['periode'])
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Aktif</span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">Nonaktif</span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-600 mt-1">
                        Mengambil ulang data periode terpilih setiap pukul {{ implode(', ', $otomatis['jam']) }} WIB: data akademik, judul tugas akhir, biodata,
                        foto baru, dan foto yang diganti mahasiswa di SIFORTER. Tidak berjalan pada hari pelaksanaan wisuda.
                    </p>
                    <dl class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1 text-sm">
                        @if($otomatis['aktif'] && $otomatis['periode'])
                            <div class="flex gap-2"><dt class="text-gray-500">Berikutnya</dt><dd class="text-gray-900 tabular-nums">{{ $otomatis['berikutnya']->locale('id')->isoFormat('dddd, D MMM, HH.mm') }} WIB</dd></div>
                        @endif
                        @if($otomatis['terakhir'])
                            <div class="flex gap-2"><dt class="text-gray-500">Terakhir dicek</dt>
                                <dd class="text-gray-900">{{ \Illuminate\Support\Carbon::parse($otomatis['terakhir']['waktu'])->locale('id')->diffForHumans() }}
                                    · {{ $otomatis['terakhir']['dijalankan'] ? 'dijalankan' : 'dilewati: '.$otomatis['terakhir']['pesan'] }}</dd></div>
                        @endif
                        @if($otomatis['hasil'])
                            <div class="flex gap-2 sm:col-span-2"><dt class="text-gray-500">Hasil terakhir</dt>
                                <dd class="text-gray-900">
                                    @if($otomatis['hasil']['berhasil'])
                                        Selesai {{ \Illuminate\Support\Carbon::parse($otomatis['hasil']['selesai'])->locale('id')->diffForHumans() }}:
                                        {{ $otomatis['hasil']['stats']['updated'] ?? 0 }} diperbarui, {{ $otomatis['hasil']['stats']['created'] ?? 0 }} baru,
                                        {{ $otomatis['hasil']['stats']['photo_downloaded'] ?? 0 }} foto, {{ $otomatis['hasil']['stats']['failed'] ?? 0 }} gagal
                                    @else
                                        <span class="text-red-700">Gagal {{ \Illuminate\Support\Carbon::parse($otomatis['hasil']['selesai'])->locale('id')->diffForHumans() }}: {{ $otomatis['hasil']['galat'] }}. Dicoba lagi di jadwal berikutnya.</span>
                                    @endif
                                </dd></div>
                        @endif
                    </dl>
                </div>

                <form action="{{ route('admin.siakad-sync.otomatis') }}" method="POST" class="lg:w-80 shrink-0 space-y-3">
                    @csrf
                    @method('PUT')
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $otomatis['aktif'])) class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                        <span class="text-sm text-gray-700">Aktifkan sync otomatis</span>
                    </label>
                    <div>
                        <label for="f-periode-otomatis" class="block text-sm font-medium text-gray-700 mb-1">Periode</label>
                        @if(!empty($periodeList))
                            <select id="f-periode-otomatis" name="periode_otomatis" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                                <option value="">Pilih periode</option>
                                @foreach($periodeList as $periode)
                                    <option value="{{ $periode['id'] }}" @selected(old('periode_otomatis', $otomatis['periode']) === $periode['id'])>{{ $periode['nama'] }} ({{ $periode['id'] }})</option>
                                @endforeach
                            </select>
                        @else
                            <input id="f-periode-otomatis" type="text" name="periode_otomatis" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" value="{{ old('periode_otomatis', $otomatis['periode']) }}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="Contoh: 20252">
                        @endif
                        @error('periode_otomatis') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="w-full px-5 py-2.5 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50">Simpan pengaturan</button>
                </form>
            </div>
        </section>

        <!-- Referensi -->
        @if($referensi['tersedia'])
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Referensi Fakultas &amp; Program Studi</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            {{ $referensi['fakultas'] }} fakultas, {{ $referensi['program_studi'] }} program studi tersimpan.
                            @if($referensi['terakhir'])
                                Terakhir diperbarui {{ \Illuminate\Support\Carbon::parse($referensi['terakhir'])->locale('id')->diffForHumans() }}.
                            @endif
                            Referensi juga diperbarui otomatis setiap kali sync massal dijalankan.
                        </p>
                    </div>
                    <form action="{{ route('admin.siakad-sync.referensi') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-5 py-2.5 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50"
                                onclick="this.disabled=true; this.innerHTML='Memperbarui...'; this.form.submit();">
                            Perbarui dari SIAKAD
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <!-- Program Studi Stats -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900">Distribusi per Program Studi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Program Studi</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase w-1/2">Distribusi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($stats['by_prodi'] as $prodi)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $prodi->program_studi }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600 text-right">{{ $prodi->total }}</td>
                                <td class="px-6 py-4">
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-primary-600 h-2 rounded-full" style="width: {{ $stats['total_mahasiswa'] > 0 ? ($prodi->total / $stats['total_mahasiswa'] * 100) : 0 }}%"></div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-sm text-gray-500">Belum ada data wisudawan</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Info Card -->
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-blue-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="text-sm text-blue-800">
                    <p class="font-semibold mb-1">Data yang diambil dari SIAKAD:</p>
                    <ul class="list-disc list-inside space-y-1">
                        <li>Kelulusan: NIM, nama, program studi, jenjang, IPK, predikat, tanggal kelulusan</li>
                        <li>Tugas akhir: judul dan dosen pembimbing</li>
                        <li>Biodata: email, nomor HP, tempat dan tanggal lahir</li>
                        <li>Referensi: fakultas dan program studi (fakultas mahasiswa terisi otomatis)</li>
                        <li>Jadwal wisuda: acara wisuda dibuat otomatis dan mahasiswa ditautkan ke acaranya</li>
                        <li>Foto wisudawan dari server foto SIAKAD</li>
                    </ul>
                    <p class="mt-2">Data kosong dari SIAKAD tidak menimpa data yang sudah terisi, password mahasiswa yang sudah ada tidak diubah, dan tidak ada data yang dihapus.</p>
                </div>
            </div>
        </div>
    </div>

@push('scripts')
<script>
    function switchTab(tab) {
        // Hide all contents
        document.getElementById('content-bulk').classList.add('hidden');
        document.getElementById('content-single').classList.add('hidden');
        
        // Reset all tabs
        document.getElementById('tab-bulk').classList.remove('border-primary-500', 'text-primary-600');
        document.getElementById('tab-bulk').classList.add('border-transparent', 'text-gray-500');
        document.getElementById('tab-single').classList.remove('border-primary-500', 'text-primary-600');
        document.getElementById('tab-single').classList.add('border-transparent', 'text-gray-500');
        
        // Show selected
        document.getElementById('content-' + tab).classList.remove('hidden');
        document.getElementById('tab-' + tab).classList.remove('border-transparent', 'text-gray-500');
        document.getElementById('tab-' + tab).classList.add('border-primary-500', 'text-primary-600');
    }

    // Tombol pratinjau dikunci setelah ditekan supaya tidak memulai pengambilan data dua kali.
    document.querySelectorAll('form[data-kirim-sekali]').forEach((form) => {
        const tombol = form.querySelector('button[type="submit"]');
        const label = tombol.textContent;

        form.addEventListener('submit', () => {
            tombol.disabled = true;
            tombol.textContent = tombol.dataset.labelProses || 'Memproses…';
        });

        // Kembali lewat tombol Back memulihkan halaman dari cache browser: buka lagi kuncinya.
        window.addEventListener('pageshow', () => {
            tombol.disabled = false;
            tombol.textContent = label;
        });
    });
</script>
@endpush

@endsection
