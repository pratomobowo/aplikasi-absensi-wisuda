<form wire:submit="simpan" class="space-y-6">
    @if (session('konten_tersimpan'))
        <div role="status" class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('konten_tersimpan') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            Belum tersimpan. Perbaiki isian yang ditandai merah di bawah.
        </div>
    @endif

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h2 class="text-lg font-semibold text-gray-900">Tautan</h2>
        <p class="text-sm text-gray-600 mt-1">Kosongkan bila belum ada. Tautan yang kosong tidak ditampilkan di halaman depan.</p>

        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <div>
                <label for="rundown-url" class="block text-sm font-medium text-gray-700 mb-1">Rundown acara</label>
                <input id="rundown-url" type="url" wire:model="rundownUrl" placeholder="https://drive.google.com/file/d/…/view"
                       class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-primary-500 {{ $errors->has('rundownUrl') ? 'border-red-500' : 'border-gray-300' }}">
                @error('rundownUrl') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="video-url" class="block text-sm font-medium text-gray-700 mb-1">Video tata cara dan dress code</label>
                <input id="video-url" type="url" wire:model="videoUrl" placeholder="https://drive.google.com/file/d/…/view"
                       class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-primary-500 {{ $errors->has('videoUrl') ? 'border-red-500' : 'border-gray-300' }}">
                @error('videoUrl')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @else
                    <p class="text-xs text-gray-500 mt-1">Google Drive atau YouTube. Untuk Drive, atur akses ke "Siapa saja yang memiliki link".</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Susunan acara</h2>
                <p class="text-sm text-gray-600 mt-1">Tampil di halaman Alur Wisuda. Nomor langkah dihitung otomatis.</p>
            </div>
            <button type="button" wire:click="tambahBagian" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 text-sm font-medium">
                Tambah bagian
            </button>
        </div>

        @if ($disalinDari)
            <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Acara ini belum punya susunan sendiri. Isian di bawah disalin dari <strong>{{ $disalinDari }}</strong>, dan baru berlaku setelah disimpan.
            </p>
        @endif

        @if ($susunan === [])
            <p class="mt-6 text-sm text-gray-600">Belum ada susunan acara. Halaman Alur Wisuda akan menulis bahwa susunan acara belum diumumkan.</p>
        @endif

        @php $nomor = 0; @endphp
        <div class="mt-6 space-y-6">
            @foreach ($susunan as $b => $bagian)
                <fieldset wire:key="bagian-{{ $b }}" class="rounded-lg border border-gray-200">
                    <legend class="sr-only">Bagian {{ $b + 1 }}</legend>
                    <div class="flex flex-wrap items-end gap-3 border-b border-gray-200 bg-gray-50 px-4 py-3 rounded-t-lg">
                        <div class="flex-1 min-w-48">
                            <label for="bagian-{{ $b }}" class="block text-xs font-medium text-gray-600 mb-1">Judul bagian {{ $b + 1 }}</label>
                            <input id="bagian-{{ $b }}" type="text" wire:model="susunan.{{ $b }}.judul" placeholder="Contoh: Persiapan dan pembukaan"
                                   class="w-full px-3 py-2 border rounded-lg bg-white font-medium focus:ring-2 focus:ring-primary-500 {{ $errors->has("susunan.$b.judul") ? 'border-red-500' : 'border-gray-300' }}">
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" wire:click="geserBagian({{ $b }}, -1)" @disabled($loop->first) aria-label="Naikkan bagian {{ $b + 1 }}" class="h-9 w-9 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 disabled:opacity-40">↑</button>
                            <button type="button" wire:click="geserBagian({{ $b }}, 1)" @disabled($loop->last) aria-label="Turunkan bagian {{ $b + 1 }}" class="h-9 w-9 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 disabled:opacity-40">↓</button>
                            <button type="button" wire:click="hapusBagian({{ $b }})" wire:confirm="Hapus bagian ini beserta semua langkahnya?" class="h-9 rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50">Hapus bagian</button>
                        </div>
                    </div>
                    @error("susunan.$b.judul") <p class="px-4 pt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    @error("susunan.$b.langkah") <p class="px-4 pt-2 text-sm text-red-600">{{ $message }}</p> @enderror

                    <ol class="divide-y divide-gray-100">
                        @foreach ($bagian['langkah'] as $l => $langkah)
                            @php $nomor++; @endphp
                            <li wire:key="langkah-{{ $b }}-{{ $l }}" class="flex flex-wrap items-start gap-3 px-4 py-3">
                                <span class="mt-2 w-7 shrink-0 text-right text-sm font-semibold tabular-nums text-gray-500">{{ $nomor }}.</span>
                                <div class="w-full md:w-36">
                                    <label for="waktu-{{ $b }}-{{ $l }}" class="sr-only">Waktu langkah {{ $nomor }}</label>
                                    <input id="waktu-{{ $b }}-{{ $l }}" type="text" wire:model="susunan.{{ $b }}.langkah.{{ $l }}.waktu" placeholder="07.20–07.25"
                                           class="w-full px-3 py-2 border rounded-lg tabular-nums focus:ring-2 focus:ring-primary-500 {{ $errors->has("susunan.$b.langkah.$l.waktu") ? 'border-red-500' : 'border-gray-300' }}">
                                    @error("susunan.$b.langkah.$l.waktu") <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div class="flex-1 min-w-56 grid gap-2 md:grid-cols-2">
                                    <div>
                                        <label for="langkah-{{ $b }}-{{ $l }}" class="sr-only">Nama langkah {{ $nomor }}</label>
                                        <input id="langkah-{{ $b }}-{{ $l }}" type="text" wire:model="susunan.{{ $b }}.langkah.{{ $l }}.judul" placeholder="Nama langkah"
                                               class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-primary-500 {{ $errors->has("susunan.$b.langkah.$l.judul") ? 'border-red-500' : 'border-gray-300' }}">
                                        @error("susunan.$b.langkah.$l.judul") <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="keterangan-{{ $b }}-{{ $l }}" class="sr-only">Keterangan langkah {{ $nomor }}</label>
                                        <input id="keterangan-{{ $b }}-{{ $l }}" type="text" wire:model="susunan.{{ $b }}.langkah.{{ $l }}.keterangan" placeholder="Keterangan singkat (opsional)"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                                    </div>
                                </div>
                                <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" wire:model="susunan.{{ $b }}.langkah.{{ $l }}.sorotan" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                    Momen utama
                                </label>
                                <div class="flex items-center gap-1">
                                    <button type="button" wire:click="geserLangkah({{ $b }}, {{ $l }}, -1)" @disabled($loop->first) aria-label="Naikkan langkah {{ $nomor }}" class="h-9 w-9 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 disabled:opacity-40">↑</button>
                                    <button type="button" wire:click="geserLangkah({{ $b }}, {{ $l }}, 1)" @disabled($loop->last) aria-label="Turunkan langkah {{ $nomor }}" class="h-9 w-9 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 disabled:opacity-40">↓</button>
                                    <button type="button" wire:click="hapusLangkah({{ $b }}, {{ $l }})" aria-label="Hapus langkah {{ $nomor }}" class="h-9 rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50">Hapus</button>
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    <div class="px-4 pb-3">
                        <button type="button" wire:click="tambahLangkah({{ $b }})" class="text-sm font-medium text-primary-700 hover:text-primary-900">+ Tambah langkah</button>
                    </div>
                </fieldset>
            @endforeach
        </div>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" wire:loading.attr="disabled" wire:target="simpan" class="px-6 py-2.5 bg-primary-600 text-white font-medium rounded-lg hover:bg-primary-700 disabled:opacity-60">
            <span wire:loading.remove wire:target="simpan">Simpan konten</span>
            <span wire:loading wire:target="simpan">Menyimpan…</span>
        </button>
        <a href="{{ route('alur-wisuda') }}" target="_blank" rel="noopener" class="text-sm font-medium text-gray-600 hover:text-gray-900 underline underline-offset-4">Lihat halaman Alur Wisuda</a>
    </div>
</form>
