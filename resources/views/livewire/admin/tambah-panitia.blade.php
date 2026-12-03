<div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
    <h2 class="text-lg font-semibold text-gray-900">Tambah Panitia dari SIAKAD</h2>
    <p class="text-sm text-gray-600 mt-1">Pilih jenisnya, cari nama atau NIM/NIP, lalu tambahkan dari hasil pencarian.</p>

    <form wire:submit="cari" class="flex flex-col md:flex-row md:items-end gap-4 mt-4">
        <div class="md:w-44">
            <label for="f-jenis" class="block text-sm font-medium text-gray-700 mb-1">Jenis</label>
            <select id="f-jenis" wire:model.live="jenis" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                @foreach(\App\Models\Panitia::JENIS as $kunci => $label)
                    <option value="{{ $kunci }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1">
            <label for="f-kata" class="block text-sm font-medium text-gray-700 mb-1">Cari di SIAKAD</label>
            <input id="f-kata" type="text" wire:model="kata" placeholder="{{ $jenis === 'mahasiswa' ? 'Nama atau NIM' : 'Nama atau NIP' }}"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
        </div>
        <div class="md:w-44">
            <label for="f-peran" class="block text-sm font-medium text-gray-700 mb-1">Peran</label>
            <select id="f-peran" wire:model="peran" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                @foreach(\App\Models\Panitia::PERAN as $kunci => $label)
                    <option value="{{ $kunci }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:w-72">
            <label for="f-tugas" class="block text-sm font-medium text-gray-700 mb-1">Tugas (opsional)</label>
            <input id="f-tugas" type="text" wire:model="tugas" placeholder="Contoh: Penerima tamu"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
        </div>
        <button type="submit" wire:loading.attr="disabled" wire:target="cari" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
            <span wire:loading.remove wire:target="cari">Cari</span>
            <span wire:loading wire:target="cari">Mencari...</span>
        </button>
    </form>

    @error('kata') <p class="text-sm text-red-600 mt-2">{{ $message }}</p> @enderror
    @error('tugas') <p class="text-sm text-red-600 mt-2">{{ $message }}</p> @enderror

    @if($galat)
        <div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg">
            <p class="text-sm text-red-700">{{ $galat }}</p>
        </div>
    @endif

    @if($sudahCari && ! $galat)
        <div class="mt-4 border border-gray-100 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ $jenis === 'mahasiswa' ? 'NIM' : 'NIP' }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ $jenis === 'mahasiswa' ? 'Program Studi' : 'Unit' }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($hasil as $indeks => $orang)
                            <tr class="hover:bg-gray-50" wire:key="hasil-{{ $orang['jenis'] }}-{{ $orang['nomor_induk'] }}">
                                <td class="px-6 py-3 text-sm font-medium text-gray-900">
                                    {{ $orang['nama'] }}
                                    @if($orang['email'])<span class="block text-xs text-gray-500">{{ $orang['email'] }}</span>@endif
                                </td>
                                <td class="px-6 py-3 text-sm text-gray-600 whitespace-nowrap">{{ $orang['nomor_induk'] }}</td>
                                <td class="px-6 py-3 text-sm text-gray-600">{{ $orang['unit'] ?? '-' }}</td>
                                <td class="px-6 py-3 text-sm text-gray-600">{{ $orang['status'] ?? '-' }}</td>
                                <td class="px-6 py-3 text-sm whitespace-nowrap">
                                    @if(in_array($orang['nomor_induk'], $terdaftar, true))
                                        <span class="text-gray-500">Sudah panitia</span>
                                        <button type="button" wire:click="tambah({{ $indeks }})" class="ml-3 text-primary-600 hover:text-primary-800">Perbarui peran</button>
                                    @else
                                        <button type="button" wire:click="tambah({{ $indeks }})" class="text-green-700 hover:text-green-900">+ Tambahkan</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">
                                    Tidak ada {{ strtolower(\App\Models\Panitia::JENIS[$jenis] ?? 'data') }} yang cocok di SIAKAD. Coba kata kunci lain.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if(count($hasil) >= 15)
            <p class="text-xs text-gray-500 mt-2">Menampilkan 15 hasil pertama. Persempit pencarian bila orangnya belum muncul.</p>
        @endif
    @endif
</div>
