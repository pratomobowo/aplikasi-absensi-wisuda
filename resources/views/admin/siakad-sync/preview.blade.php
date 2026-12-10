@extends('layouts.admin')

@section('title', 'Pratinjau Data SIAKAD')

@section('content')
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <a href="{{ route('admin.siakad-sync.index') }}" class="text-sm text-gray-600 hover:text-gray-900 mr-4">&larr; Kembali</a>
                <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Pratinjau Data SIAKAD</h1>
            </div>
        </div>

        @if(!empty($warnings))
            <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4">
                <p class="text-sm font-semibold text-yellow-800 mb-1">Sebagian data pelengkap tidak bisa diambil dari SIAKAD</p>
                <ul class="list-disc list-inside text-sm text-yellow-800 space-y-1">
                    @foreach($warnings as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
                <p class="text-sm text-yellow-800 mt-2">
                    Tidak perlu mengulang pratinjau: saat Anda menekan Simpan, data pelengkap ini diambil lagi otomatis di background
                    (dengan jeda menunggu yang lebih panjang) sebelum disimpan. Kolom yang tetap kosong tidak menimpa data yang sudah ada.
                </p>
            </div>
        @endif

        <!-- Summary -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="text-center">
                    <p class="text-sm text-gray-600">Periode</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $periode }}</p>
                </div>
                <div class="text-center">
                    <p class="text-sm text-gray-600">Total Lulusan</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $summary['total'] }}</p>
                </div>
                <div class="text-center">
                    <p class="text-sm text-gray-600">Sudah Ada (diperbarui)</p>
                    <p class="text-2xl font-bold text-amber-700">{{ $summary['existing'] }}</p>
                </div>
                <div class="text-center">
                    <p class="text-sm text-gray-600">Baru</p>
                    <p class="text-2xl font-bold text-green-700">{{ $summary['new'] }}</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Kelengkapan -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Kelengkapan Data dari SIAKAD</h2>
                <div class="space-y-3">
                    @foreach($summary['kelengkapan'] as $label => $jumlah)
                        @php $persen = $summary['total'] > 0 ? round($jumlah / $summary['total'] * 100) : 0; @endphp
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="text-gray-700">{{ $label }}</span>
                                <span class="text-gray-600">{{ $jumlah }} / {{ $summary['total'] }} ({{ $persen }}%)</span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-2">
                                <div class="h-2 rounded-full {{ $persen >= 90 ? 'bg-green-500' : ($persen >= 50 ? 'bg-yellow-500' : 'bg-red-500') }}" style="width: {{ $persen }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Jadwal wisuda -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Jadwal Wisuda di SIAKAD</h2>
                @forelse($summary['jadwal'] as $jadwal)
                    <div class="border border-gray-100 rounded-lg p-4 mb-3">
                        <p class="font-medium text-gray-900">{{ $jadwal['nama'] ?? 'Wisuda' }}</p>
                        <p class="text-sm text-gray-600 mt-1">
                            {{ \Illuminate\Support\Carbon::parse($jadwal['tanggal'])->translatedFormat('l, d F Y') }}@if(!empty($jadwal['waktu'])), pukul {{ substr($jadwal['waktu'], 0, 5) }}@endif
                        </p>
                        @if(!empty($jadwal['lokasi']))
                            <p class="text-sm text-gray-600">{{ $jadwal['lokasi'] }}</p>
                        @endif
                        <p class="text-sm text-gray-600 mt-1">{{ $jadwal['jumlah'] }} lulusan terjadwal</p>
                        <p class="text-sm mt-2">
                            @if($jadwal['event'])
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Ditautkan ke acara yang sudah ada: {{ $jadwal['event']->name }}</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Acara baru akan dibuat (status: akan datang, belum aktif)</span>
                            @endif
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">SIAKAD belum mencantumkan jadwal wisuda untuk lulusan periode ini. Acara wisuda tidak dibuat otomatis.</p>
                @endforelse

                @if($summary['tanpa_jadwal'] > 0 && !empty($summary['jadwal']))
                    <p class="text-sm text-yellow-800 bg-yellow-50 border border-yellow-200 rounded-lg p-3 mt-2">
                        {{ $summary['tanpa_jadwal'] }} lulusan belum punya jadwal wisuda di SIAKAD. Datanya tetap disimpan, tetapi tidak ditautkan
                        ke acara sehingga tidak ikut dibuatkan tiket. Setelah jadwalnya diisi di SIAKAD, jalankan sync ulang.
                    </p>
                @endif

                @if($summary['tidak_ikut_wisuda'] > 0)
                    <p class="text-xs text-gray-500 mt-2">{{ $summary['tidak_ikut_wisuda'] }} lulusan tercatat tidak ikut wisuda di SIAKAD. Datanya tetap disimpan.</p>
                @endif
            </div>
        </div>

        @if($summary['lama_tidak_di_periode_ini'] > 0)
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                <p class="text-sm text-blue-800">
                    Ada <strong>{{ $summary['lama_tidak_di_periode_ini'] }}</strong> mahasiswa di aplikasi yang bukan lulusan periode {{ $periode }}.
                    Mereka tetap disimpan. Data wisudawan dipisah per acara wisuda, jadi wisudawan periode lalu tidak tercampur dengan periode ini
                    di halaman publik, buku wisuda, tiket, maupun export.
                </p>
            </div>
        @endif

        <!-- Per prodi -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Lulusan per Program Studi</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-2">
                @foreach($summary['per_prodi'] as $prodi => $jumlah)
                    <div class="flex justify-between text-sm border-b border-gray-50 py-1">
                        <span class="text-gray-700">{{ $prodi }}</span>
                        <span class="font-medium text-gray-900">{{ $jumlah }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Preview Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900">Contoh Data ({{ count($previewData) }} dari {{ $summary['total'] }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">NIM/NPM</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Program Studi</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fakultas</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">IPK</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Predikat</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Judul Tugas Akhir</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pembimbing</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($previewData as $item)
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900 whitespace-nowrap">{{ $item['nim'] }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $item['nama'] ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ trim(($item['jenjang'] ?? '') . ' ' . ($item['program_studi'] ?? '-')) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $item['fakultas'] ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ is_numeric($item['ipk'] ?? null) ? number_format((float) $item['ipk'], 2) : '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $item['predikat'] ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600 max-w-xs truncate" title="{{ $item['judul_skripsi'] ?? '' }}">{{ $item['judul_skripsi'] ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">
                                    {{ $item['pembimbing_1'] ?? '-' }}
                                    @if(!empty($item['pembimbing_2']))
                                        <br>{{ $item['pembimbing_2'] }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if($item['exists'])
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                            Update{{ $item['has_photo'] ? ' (sudah ada foto)' : '' }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Baru</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <form action="{{ route('admin.siakad-sync.sync') }}" method="POST">
                @csrf
                <input type="hidden" name="periode" value="{{ $periode }}">

                <div class="flex flex-col gap-4">
                    <div class="space-y-2">
                        <label class="flex items-center">
                            <input type="checkbox" name="create_event" value="1" checked class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700">Buat/tautkan acara wisuda sesuai jadwal SIAKAD</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" name="download_photo" value="1" checked class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700">Unduh foto untuk wisudawan yang belum punya foto, dan perbarui foto yang sudah diganti mahasiswa di SIFORTER</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" name="overwrite_photo" value="1" class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700">Unduh ulang semua foto dari SIFORTER, termasuk yang tidak berubah (menimpa foto yang diunggah admin, proses lebih lama)</span>
                        </label>
                    </div>

                    <p class="text-xs text-gray-500">
                        Hasil pratinjau ini berlaku {{ $ttlMinutes }} menit{{ !empty($durasi) ? ' (diambil dari SIAKAD dalam ' . number_format($durasi, 1, ',', '.') . ' detik)' : '' }}. Data kosong dari SIAKAD tidak menimpa data yang sudah terisi,
                        email dan nomor HP hanya diisi bila masih kosong, dan password mahasiswa yang sudah ada tidak diubah.
                    </p>

                    <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                        <a href="{{ route('admin.siakad-sync.index') }}" class="px-6 py-2.5 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50">Batal</a>
                        <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white font-medium rounded-lg hover:bg-primary-700" onclick="return confirm('Simpan {{ $summary['total'] }} data ke database? Proses berjalan di background.')">
                            Simpan ke Database ({{ $summary['total'] }} data)
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
