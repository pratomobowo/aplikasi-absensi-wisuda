@php
    $kolom = 'mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:ring-2 focus:ring-primary-500';
@endphp
<form wire:submit="simpan" class="space-y-6">
    <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900">Program</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            <div>
                <label for="p-kategori" class="block text-sm font-medium text-gray-700">Kategori</label>
                <input id="p-kategori" type="text" wire:model="kategori" maxlength="40" placeholder="Misalnya: Pendidikan" class="{{ $kolom }}"
                       @error('kategori') aria-invalid="true" aria-describedby="galat-p-kategori" @enderror>
                @error('kategori') <p id="galat-p-kategori" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-2">
                <label for="p-nama" class="block text-sm font-medium text-gray-700">Nama program</label>
                <input id="p-nama" type="text" wire:model="nama" maxlength="120" placeholder="Misalnya: Beasiswa Pendidikan" class="{{ $kolom }}"
                       @error('nama') aria-invalid="true" aria-describedby="galat-p-nama" @enderror>
                @error('nama') <p id="galat-p-nama" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-3">
                <label for="p-deskripsi" class="block text-sm font-medium text-gray-700">Deskripsi <span class="font-normal text-gray-500">(opsional, maks. 500 karakter)</span></label>
                <textarea id="p-deskripsi" wire:model="deskripsi" rows="3" maxlength="500" class="{{ $kolom }}"
                          @error('deskripsi') aria-invalid="true" aria-describedby="galat-p-deskripsi" @enderror></textarea>
                @error('deskripsi') <p id="galat-p-deskripsi" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="p-urutan" class="block text-sm font-medium text-gray-700">Urutan tampil</label>
                <input id="p-urutan" type="number" wire:model="urutan" min="0" max="999" class="{{ $kolom }}"
                       @error('urutan') aria-invalid="true" aria-describedby="galat-p-urutan" @enderror>
                @error('urutan') <p id="galat-p-urutan" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-2">
                <label for="p-gambar" class="block text-sm font-medium text-gray-700">Gambar <span class="font-normal text-gray-500">(opsional, rasio 4:3, maks. 2 MB)</span></label>
                <div class="mt-1 flex flex-wrap items-center gap-4">
                    @if ($gambar && ! $errors->has('gambar'))
                        <img src="{{ $gambar->temporaryUrl() }}" alt="Pratinjau gambar baru" class="h-20 w-28 rounded-lg object-cover outline-1 -outline-offset-1 outline-black/10">
                    @elseif ($gambarLama && ! $hapusGambar)
                        <img src="{{ Storage::disk('public')->url($gambarLama) }}" alt="Gambar program saat ini" class="h-20 w-28 rounded-lg object-cover outline-1 -outline-offset-1 outline-black/10">
                    @endif
                    <div class="min-w-0 flex-1">
                        <input id="p-gambar" type="file" wire:model="gambar" accept="image/jpeg,image/png,image/webp"
                               class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:font-semibold file:text-gray-800"
                               @error('gambar') aria-invalid="true" aria-describedby="galat-p-gambar" @enderror>
                        <p wire:loading wire:target="gambar" class="mt-1 text-sm text-gray-600">Mengunggah…</p>
                        @error('gambar') <p id="galat-p-gambar" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        @if ($gambarLama && ! $gambar)
                            <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" wire:model.live="hapusGambar" class="h-4 w-4 rounded border-gray-300 text-primary-600"> Hapus gambar, pakai ikon kado saja
                            </label>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <label class="mt-5 inline-flex items-center gap-3 text-sm text-gray-800">
            <input type="checkbox" wire:model="aktif" class="h-5 w-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            Tampilkan program ini di beranda
        </label>
    </div>

    <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-gray-900">Paket</h2>
                <p class="text-sm text-gray-600">Pengirim memilih jumlah tiap paket. Harga ditulis dengan angka saja, misalnya 50000.</p>
            </div>
            <button type="button" wire:click="tambahPaket" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-50">+ Tambah paket</button>
        </div>
        @error('paket') <p class="mt-3 text-sm text-red-600" role="alert">{{ $message }}</p> @enderror

        <ol class="mt-4 space-y-3">
            @foreach ($paket as $i => $p)
                <li wire:key="paket-{{ $p['id'] ?? 'baru' }}-{{ $i }}" class="rounded-lg border border-gray-200 p-4">
                    <div class="grid gap-3 md:grid-cols-12">
                        <div class="md:col-span-4">
                            <label for="pk-nama-{{ $i }}" class="block text-sm font-medium text-gray-700">Nama paket {{ $i + 1 }}</label>
                            <input id="pk-nama-{{ $i }}" type="text" wire:model="paket.{{ $i }}.nama" maxlength="120" placeholder="Misalnya: Bibit pohon mangga" class="{{ $kolom }}"
                                   @error("paket.$i.nama") aria-invalid="true" aria-describedby="galat-pk-nama-{{ $i }}" @enderror>
                            @error("paket.$i.nama") <p id="galat-pk-nama-{{ $i }}" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-4">
                            <label for="pk-ket-{{ $i }}" class="block text-sm font-medium text-gray-700">Keterangan <span class="font-normal text-gray-500">(opsional)</span></label>
                            <input id="pk-ket-{{ $i }}" type="text" wire:model="paket.{{ $i }}.keterangan" maxlength="255" class="{{ $kolom }}">
                        </div>
                        <div class="md:col-span-2">
                            <label for="pk-harga-{{ $i }}" class="block text-sm font-medium text-gray-700">Harga (Rp)</label>
                            <input id="pk-harga-{{ $i }}" type="number" inputmode="numeric" min="1000" step="1" wire:model="paket.{{ $i }}.harga" class="{{ $kolom }} tabular-nums"
                                   @error("paket.$i.harga") aria-invalid="true" aria-describedby="galat-pk-harga-{{ $i }}" @enderror>
                            @error("paket.$i.harga") <p id="galat-pk-harga-{{ $i }}" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex items-end md:col-span-2">
                            <label class="inline-flex h-10 items-center gap-2 text-sm text-gray-800">
                                <input type="checkbox" wire:model="paket.{{ $i }}.aktif" class="h-4 w-4 rounded border-gray-300 text-primary-600"> Aktif
                            </label>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-4 text-sm">
                        <button type="button" wire:click="geserPaket({{ $i }}, -1)" @disabled($i === 0) class="font-semibold text-gray-700 hover:text-gray-900 disabled:opacity-40">Naikkan<span class="sr-only"> paket {{ $i + 1 }}</span></button>
                        <button type="button" wire:click="geserPaket({{ $i }}, 1)" @disabled($i === count($paket) - 1) class="font-semibold text-gray-700 hover:text-gray-900 disabled:opacity-40">Turunkan<span class="sr-only"> paket {{ $i + 1 }}</span></button>
                        <button type="button" wire:click="hapusPaket({{ $i }})" class="font-semibold text-red-600 hover:text-red-800">Hapus<span class="sr-only"> paket {{ $i + 1 }}</span></button>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="rounded-lg bg-primary-600 px-5 py-2.5 font-semibold text-white hover:bg-primary-700" wire:loading.attr="disabled" wire:target="simpan,gambar">
            <span wire:loading.remove wire:target="simpan">Simpan program</span>
            <span wire:loading wire:target="simpan">Menyimpan…</span>
        </button>
        <a href="{{ route('admin.program-donasi.index') }}" class="px-4 py-2 text-gray-700 hover:text-gray-900">Batal</a>
        @if ($errors->any())
            <p class="text-sm text-red-600" role="alert">Ada isian yang perlu diperbaiki.</p>
        @endif
    </div>
</form>
