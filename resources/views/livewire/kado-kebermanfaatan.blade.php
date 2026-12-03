@php
    use App\Models\Donasi;
    $rp = fn (int $n) => Donasi::rupiah($n);
@endphp
<div>
@if ($dibuka)
    @php
        $langkahLabel = [1 => 'Paket', 2 => 'Data pengirim', 3 => 'Bayar'];
        $total = $kodeUnik !== null ? $ringkasan['subtotal'] + $kodeUnik : null;
        $tombolUtama = 'inline-flex h-11 items-center justify-center gap-2 rounded-md bg-accent px-5 text-[0.9375rem] font-semibold text-white transition-colors duration-150 hover:bg-accent-strong disabled:cursor-not-allowed disabled:opacity-60';
        $tombolKedua = 'inline-flex h-11 items-center justify-center rounded-md border border-ink/25 px-5 text-[0.9375rem] font-semibold text-ink transition-colors duration-150 hover:bg-ink/5';
        $kolom = 'mt-1.5 block w-full rounded-md border border-ink/25 bg-white px-3 py-2.5 text-base text-ink placeholder:text-ink-muted/70 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/25';
    @endphp

    <section id="kado" aria-labelledby="judul-kado" class="scroll-mt-20 border-t border-line"
             x-data @kado-dibuka.window="$refs.dialog.showModal(); $nextTick(() => $refs.judulDialog.focus())">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
            <div class="grid gap-8 lg:grid-cols-12 lg:items-end lg:gap-12">
                <div class="lg:col-span-7">
                    <p class="text-sm font-semibold uppercase tracking-[0.05em] text-accent-strong">Kado kebermanfaatan</p>
                    <h2 id="judul-kado" class="mt-3 text-balance font-serif text-3xl font-semibold leading-tight tracking-[-0.01em] text-ink sm:text-4xl">
                        Rayakan wisuda dengan kado yang manfaatnya berlanjut
                    </h2>
                    <p class="mt-4 max-w-2xl text-pretty text-lg leading-relaxed text-ink-muted">
                        Ganti karangan bunga dengan kado untuk program kampus. Pilih program, transfer sesuai nominal, lalu unggah bukti transfernya.
                    </p>
                </div>

                @if ($totalTerkumpul > 0)
                    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-line bg-line lg:col-span-5">
                        <div class="bg-white p-5">
                            <dt class="text-sm text-ink-muted">Terkumpul</dt>
                            <dd class="mt-1 font-serif text-2xl font-semibold tabular-nums text-ink">{{ $rp($totalTerkumpul) }}</dd>
                        </div>
                        <div class="bg-white p-5">
                            <dt class="text-sm text-ink-muted">Donatur</dt>
                            <dd class="mt-1 font-serif text-2xl font-semibold tabular-nums text-ink">{{ number_format($jumlahDonatur, 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                @endif
            </div>

            <ul class="mt-10 grid gap-6 sm:grid-cols-2 {{ [1 => 'lg:grid-cols-2', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3'][$daftarProgram->count()] ?? 'lg:grid-cols-4' }}">
                @foreach ($daftarProgram as $program)
                    <li class="flex flex-col overflow-hidden rounded-lg border border-line bg-white">
                        @if ($program->urlGambar())
                            <img src="{{ $program->urlGambar() }}" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover">
                        @else
                            <div class="flex aspect-video items-center justify-center bg-accent-soft" aria-hidden="true">
                                <svg class="h-14 w-14 text-accent" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8M2 7h20v5H2zM12 22V7m0 0H7.5a2.5 2.5 0 1 1 2.5-2.5C10 6 12 7 12 7Zm0 0h4.5A2.5 2.5 0 1 0 14 4.5C14 6 12 7 12 7Z"/></svg>
                            </div>
                        @endif
                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-xs font-semibold uppercase tracking-[0.05em] text-accent-strong">{{ $program->kategori }}</p>
                            <h3 class="mt-1.5 text-lg font-semibold leading-snug text-ink">{{ $program->nama }}</h3>
                            @if ($program->deskripsi)
                                <p class="mt-2 text-pretty text-[0.9375rem] leading-relaxed text-ink-muted">{{ $program->deskripsi }}</p>
                            @endif
                            <div class="mt-auto pt-5">
                                @if (($terkumpul[$program->id] ?? 0) > 0)
                                    <p class="mb-3 text-sm text-ink-muted"><span class="font-semibold tabular-nums text-ink">{{ $rp((int) $terkumpul[$program->id]) }}</span> terkumpul</p>
                                @endif
                                <button type="button" wire:click="mulai({{ $program->id }})" class="{{ $tombolUtama }} w-full">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8M2 7h20v5H2zM12 22V7m0 0H7.5a2.5 2.5 0 1 1 2.5-2.5C10 6 12 7 12 7Zm0 0h4.5A2.5 2.5 0 1 0 14 4.5C14 6 12 7 12 7Z"/></svg>
                                    Kirim kado<span class="sr-only"> untuk {{ $program->nama }}</span>
                                </button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($ucapanTerbaru->isNotEmpty())
                <div class="mt-14">
                    <h3 class="font-serif text-2xl font-semibold leading-tight text-ink">Ucapan dari para donatur</h3>
                    <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($ucapanTerbaru as $u)
                            <li class="rounded-lg border border-line bg-surface p-5">
                                <p class="whitespace-pre-line text-pretty leading-relaxed text-ink">{{ $u->ucapan }}</p>
                                <p class="mt-4 text-sm font-semibold text-ink">{{ $u->namaTampil() }}</p>
                                <p class="text-sm text-ink-muted">Kado {{ $u->program->nama }} · {{ $u->diverifikasi_at?->locale('id')->isoFormat('D MMM YYYY') }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Formulir kirim kado --}}
        <dialog x-ref="dialog" wire:ignore.self aria-labelledby="judul-dialog-kado"
                class="m-auto w-[min(56rem,calc(100%-1rem))] overflow-hidden rounded-xl bg-white p-0 text-ink shadow-xl backdrop:bg-ink/50 open:flex open:max-h-[calc(100dvh-1rem)] open:flex-col">
            <div class="shrink-0 bg-accent px-5 py-4 text-white sm:px-6">
                <div class="flex items-center justify-between gap-4">
                    <h2 id="judul-dialog-kado" x-ref="judulDialog" tabindex="-1" class="font-serif text-xl font-semibold focus:outline-none">Kirim kado kebermanfaatan</h2>
                    <button type="button" @click="$refs.dialog.close()" class="grid h-10 w-10 shrink-0 place-items-center rounded-full hover:bg-white/15" aria-label="Tutup formulir">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                @if ($langkah < 4)
                    <ol aria-label="Langkah" class="mt-3 flex flex-wrap gap-2 text-sm font-semibold">
                        @foreach ($langkahLabel as $n => $label)
                            <li @if ($n === $langkah) aria-current="step" @endif
                                class="rounded-full px-3 py-1 {{ $n === $langkah ? 'bg-white text-accent-strong' : ($n < $langkah ? 'bg-white/25 text-white' : 'bg-white/10 text-white/80') }}">
                                {{ $n }}. {{ $label }}
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
                @if ($langkah === 4)
                    <div class="px-5 py-10 text-center sm:px-6" role="status">
                        <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-green-100 text-green-800" aria-hidden="true">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                        </span>
                        <h3 class="mt-4 font-serif text-2xl font-semibold text-ink">Terima kasih, bukti transfer sudah terkirim</h3>
                        <p class="mx-auto mt-3 max-w-md text-pretty leading-relaxed text-ink-muted">
                            Panitia akan mencocokkan transfer {{ $rp((int) $totalSelesai) }} dengan rekening.
                            @if (filled($ucapan)) Ucapan Anda tampil setelah kado diverifikasi. @endif
                        </p>
                        <p class="mt-5 text-sm text-ink-muted">Kode kado Anda</p>
                        <p class="font-mono text-2xl font-semibold tracking-wider text-ink">{{ $kodeSelesai }}</p>
                        <p class="mx-auto mt-2 max-w-sm text-sm text-ink-muted">Sebutkan kode ini bila menghubungi panitia di {{ config('kampus.email') }}.</p>
                    </div>
                @else
                    <div class="grid lg:grid-cols-[minmax(0,1fr)_18rem]">
                        <div class="px-5 py-5 sm:px-6">
                            @if ($langkah === 1)
                                <fieldset>
                                    <legend class="text-base font-semibold text-ink">Program</legend>
                                    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        @foreach ($daftarProgram as $program)
                                            <button type="button" wire:click="pilihProgram({{ $program->id }})" aria-pressed="{{ $program->id === $programId ? 'true' : 'false' }}"
                                                    class="rounded-lg border-2 p-3 text-left transition-colors duration-150 {{ $program->id === $programId ? 'border-accent bg-accent-soft' : 'border-line hover:border-ink/30' }}">
                                                <span class="block text-xs font-semibold uppercase tracking-[0.05em] text-ink-muted">{{ $program->kategori }}</span>
                                                <span class="mt-0.5 block font-semibold text-ink">{{ $program->nama }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </fieldset>

                                @if ($programAktif)
                                    @if ($programAktif->deskripsi)
                                        <p class="mt-4 text-pretty text-[0.9375rem] leading-relaxed text-ink-muted">{{ $programAktif->deskripsi }}</p>
                                    @endif
                                    <h3 class="mt-6 text-base font-semibold text-ink">Paket {{ $programAktif->nama }}</h3>
                                    <ul class="mt-3 space-y-2">
                                        @foreach ($programAktif->paketAktif as $paket)
                                            @php $n = (int) ($jumlah[$paket->id] ?? 0); @endphp
                                            <li class="flex items-center gap-4 rounded-lg border p-3 sm:p-4 {{ $n > 0 ? 'border-accent bg-accent-soft' : 'border-line' }}">
                                                <div class="min-w-0 flex-1">
                                                    <p class="font-semibold text-ink">{{ $paket->nama }}</p>
                                                    @if ($paket->keterangan)<p class="text-sm text-ink-muted">{{ $paket->keterangan }}</p>@endif
                                                    <p class="mt-0.5 text-sm font-semibold tabular-nums text-accent-strong">{{ $rp($paket->harga) }}</p>
                                                </div>
                                                <div class="flex shrink-0 items-center gap-1" role="group" aria-label="Jumlah {{ $paket->nama }}">
                                                    <button type="button" wire:click="ubahJumlah({{ $paket->id }}, -1)" @disabled($n === 0)
                                                            class="grid h-10 w-10 place-items-center rounded-full border border-ink/25 text-ink hover:bg-ink/5 disabled:opacity-40" aria-label="Kurangi {{ $paket->nama }}">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M5 12h14"/></svg>
                                                    </button>
                                                    <output class="w-8 text-center font-semibold tabular-nums text-ink" aria-live="polite">{{ $n }}</output>
                                                    <button type="button" wire:click="ubahJumlah({{ $paket->id }}, 1)" @disabled($n >= \App\Livewire\KadoKebermanfaatan::MAKS_PER_PAKET)
                                                            class="grid h-10 w-10 place-items-center rounded-full bg-accent text-white hover:bg-accent-strong disabled:opacity-40" aria-label="Tambah {{ $paket->nama }}">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                                                    </button>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                    @error('jumlah') <p class="mt-3 text-sm font-medium text-red-700" role="alert">{{ $message }}</p> @enderror
                                @endif
                            @elseif ($langkah === 2)
                                <div class="space-y-5">
                                    <div>
                                        <label for="kado-nama" class="text-sm font-semibold text-ink">Nama pengirim</label>
                                        <input id="kado-nama" type="text" wire:model="nama" autocomplete="name" maxlength="100" class="{{ $kolom }}"
                                               @error('nama') aria-invalid="true" aria-describedby="galat-kado-nama" @enderror>
                                        @error('nama') <p id="galat-kado-nama" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="grid gap-5 sm:grid-cols-2">
                                        <div>
                                            <label for="kado-email" class="text-sm font-semibold text-ink">Email <span class="font-normal text-ink-muted">(opsional)</span></label>
                                            <input id="kado-email" type="email" wire:model="email" autocomplete="email" inputmode="email" placeholder="nama@contoh.com" class="{{ $kolom }}"
                                                   @error('email') aria-invalid="true" aria-describedby="galat-kado-email" @enderror>
                                            @error('email') <p id="galat-kado-email" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label for="kado-hp" class="text-sm font-semibold text-ink">Nomor WhatsApp <span class="font-normal text-ink-muted">(opsional)</span></label>
                                            <input id="kado-hp" type="tel" wire:model="noHp" autocomplete="tel" inputmode="tel" placeholder="0812 3456 7890" class="{{ $kolom }}"
                                                   @error('noHp') aria-invalid="true" aria-describedby="galat-kado-hp" @enderror>
                                            @error('noHp') <p id="galat-kado-hp" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                    <p class="-mt-2 text-sm text-ink-muted">Dipakai panitia bila perlu mengonfirmasi transfer. Tidak ditampilkan di halaman.</p>
                                    <div>
                                        <label for="kado-ucapan" class="text-sm font-semibold text-ink">Ucapan untuk para wisudawan <span class="font-normal text-ink-muted">(opsional)</span></label>
                                        <textarea id="kado-ucapan" wire:model="ucapan" rows="3" maxlength="500" class="{{ $kolom }}"
                                                  @error('ucapan') aria-invalid="true" aria-describedby="galat-kado-ucapan" @enderror></textarea>
                                        @error('ucapan') <p id="galat-kado-ucapan" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                    </div>
                                    <label class="flex items-start gap-3">
                                        <input type="checkbox" wire:model="tampilkanNama" class="mt-1 h-5 w-5 rounded border-ink/30 text-accent focus:ring-accent">
                                        <span class="text-[0.9375rem] text-ink">Tampilkan nama saya bersama ucapan<span class="block text-sm text-ink-muted">Bila tidak dicentang, ucapan tampil sebagai Donatur anonim.</span></span>
                                    </label>
                                </div>
                            @else
                                <div class="space-y-5">
                                    <div class="rounded-lg border border-line bg-surface p-4 sm:p-5" x-data="{ salin: null }">
                                        <h3 class="text-base font-semibold text-ink">Transfer ke rekening</h3>
                                        <dl class="mt-3 space-y-3">
                                            <div>
                                                <dt class="text-sm text-ink-muted">{{ $rekening['bank'] }} a.n. {{ $rekening['atas_nama'] }}</dt>
                                                <dd class="mt-0.5 flex flex-wrap items-center gap-3">
                                                    <span class="font-mono text-xl font-semibold tracking-wide text-ink">{{ $rekening['nomor'] }}</span>
                                                    <button type="button" class="text-sm font-semibold text-accent-strong underline underline-offset-4"
                                                            @click="navigator.clipboard.writeText(@js(preg_replace('/\D/', '', $rekening['nomor']))); salin = 'rek'"
                                                            x-text="salin === 'rek' ? 'Tersalin' : 'Salin nomor'">Salin nomor</button>
                                                </dd>
                                            </div>
                                            <div>
                                                <dt class="text-sm text-ink-muted">Nominal transfer</dt>
                                                <dd class="mt-0.5 flex flex-wrap items-center gap-3">
                                                    <span class="font-serif text-2xl font-semibold tabular-nums text-ink">{{ $rp($total) }}</span>
                                                    <button type="button" class="text-sm font-semibold text-accent-strong underline underline-offset-4"
                                                            @click="navigator.clipboard.writeText('{{ $total }}'); salin = 'nominal'"
                                                            x-text="salin === 'nominal' ? 'Tersalin' : 'Salin nominal'">Salin nominal</button>
                                                </dd>
                                            </div>
                                        </dl>
                                        <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                                            Transfer tepat sampai tiga angka terakhir. Angka <span class="font-semibold tabular-nums text-ink">{{ $kodeUnik }}</span> adalah kode unik supaya panitia bisa mencocokkan transfer Anda; ikut menjadi bagian dari kado.
                                        </p>
                                    </div>

                                    <div>
                                        <label for="kado-bukti" class="text-sm font-semibold text-ink">Bukti transfer</label>
                                        <p id="bantuan-kado-bukti" class="text-sm text-ink-muted">Foto atau tangkapan layar bukti transfer. JPG, PNG, WEBP, atau PDF, maksimal 5 MB.</p>
                                        <input id="kado-bukti" type="file" wire:model="bukti" accept="image/jpeg,image/png,image/webp,application/pdf"
                                               aria-describedby="bantuan-kado-bukti @error('bukti') galat-kado-bukti @enderror" @error('bukti') aria-invalid="true" @enderror
                                               class="mt-2 block w-full rounded-md border border-ink/25 bg-white text-base text-ink file:mr-4 file:h-11 file:border-0 file:bg-accent-soft file:px-4 file:font-semibold file:text-accent-strong">
                                        <p wire:loading wire:target="bukti" class="mt-2 text-sm text-ink-muted">Mengunggah…</p>
                                        @error('bukti') <p id="galat-kado-bukti" class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Ringkasan --}}
                        <aside class="border-t border-line bg-surface px-5 py-5 sm:px-6 lg:border-l lg:border-t-0" aria-label="Ringkasan kado">
                            <p class="text-xs font-semibold uppercase tracking-[0.05em] text-ink-muted">Ringkasan kado</p>
                            @if ($ringkasan['item'] === [])
                                <p class="mt-2 text-[0.9375rem] text-ink-muted">Belum ada paket dipilih.</p>
                            @else
                                <p class="mt-2 font-semibold text-ink">{{ $programAktif?->nama }}</p>
                                <ul class="mt-2 space-y-1.5 text-[0.9375rem]">
                                    @foreach ($ringkasan['item'] as $item)
                                        <li class="flex justify-between gap-3">
                                            <span class="min-w-0 text-ink">{{ $item['paket']->nama }} <span class="tabular-nums text-ink-muted">×{{ $item['jumlah'] }}</span></span>
                                            <span class="shrink-0 tabular-nums text-ink">{{ $rp($item['subtotal']) }}</span>
                                        </li>
                                    @endforeach
                                    @if ($total !== null && $langkah === 3)
                                        <li class="flex justify-between gap-3 text-ink-muted">
                                            <span>Kode unik</span><span class="tabular-nums">{{ $kodeUnik }}</span>
                                        </li>
                                    @endif
                                </ul>
                            @endif
                            <p class="mt-4 border-t border-line pt-3 text-sm text-ink-muted">{{ $langkah === 3 ? 'Total transfer' : 'Subtotal' }}</p>
                            <p class="font-serif text-2xl font-semibold tabular-nums text-ink">{{ $rp($langkah === 3 && $total !== null ? $total : $ringkasan['subtotal']) }}</p>
                        </aside>
                    </div>
                @endif
            </div>

            <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-4 sm:px-6">
                @if ($langkah === 4)
                    <span></span>
                    <button type="button" @click="$refs.dialog.close()" class="{{ $tombolUtama }}">Tutup</button>
                @else
                    @if ($langkah > 1)
                        <button type="button" wire:click="kembali" class="{{ $tombolKedua }}">Kembali</button>
                    @else
                        <button type="button" @click="$refs.dialog.close()" class="{{ $tombolKedua }}">Batal</button>
                    @endif

                    @if ($langkah === 1)
                        <button type="button" wire:click="keData" class="{{ $tombolUtama }}">Lanjut isi data</button>
                    @elseif ($langkah === 2)
                        <button type="button" wire:click="kePembayaran" class="{{ $tombolUtama }}">Lanjut ke pembayaran</button>
                    @else
                        <button type="button" wire:click="kirim" wire:loading.attr="disabled" wire:target="kirim,bukti" class="{{ $tombolUtama }}">
                            <span wire:loading.remove wire:target="kirim">Kirim bukti transfer</span>
                            <span wire:loading wire:target="kirim">Mengirim…</span>
                        </button>
                    @endif
                @endif
            </div>
        </dialog>
    </section>
@endif
</div>
