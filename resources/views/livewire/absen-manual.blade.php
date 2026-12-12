{{-- Absen manual hari-H: cari nama/NPM, data langsung tampil, tandai hadir dan konsumsi. --}}
@php
    $adalahAdmin = auth()->user()?->role === 'admin';
    $tautanPanel = 'text-sm font-semibold text-ink-muted underline underline-offset-4 hover:text-ink';
@endphp
<div class="flex min-h-screen flex-col bg-surface text-ink">
    <header class="border-b border-line bg-white">
        <div class="mx-auto flex max-w-2xl flex-wrap items-center justify-between gap-3 px-4 py-3 md:px-6">
            <div class="flex items-center gap-3">
                <img src="{{ asset('logo-ewisuda.png') }}" alt="" class="hidden h-9 w-auto sm:block">
                <h1 class="font-serif text-lg font-semibold sm:text-xl leading-tight tracking-[-0.01em] text-ink">Absen manual</h1>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('scanner') }}" class="{{ $tautanPanel }}">Scanner QR</a>
                @if ($adalahAdmin)
                    <a href="{{ route('admin.dashboard') }}" class="{{ $tautanPanel }}">Panel admin</a>
                @endif
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-2xl p-4 md:p-6">
        @if (! $acara)
            <div class="rounded-xl border border-line bg-white p-6 text-center">
                <p class="font-semibold">Tidak ada acara wisuda aktif.</p>
            </div>
        @else
            <p class="text-sm text-ink-muted">{{ $acara->name }}</p>
            <p class="mt-1 text-sm text-ink">
                Hadir: <span class="font-semibold">{{ number_format($jumlahHadir, 0, ',', '.') }}</span>
                dari {{ number_format($jumlahPeserta, 0, ',', '.') }} wisudawan
            </p>

            <label for="cari-wisudawan" class="mt-4 block text-sm font-semibold text-ink">Cari nama atau NPM</label>
            <div class="relative mt-2">
                <input id="cari-wisudawan" type="search" wire:model.live.debounce.300ms="cari"
                       autocomplete="off" autocapitalize="off" spellcheck="false" autofocus
                       placeholder="Contoh: Siti atau 2113221007"
                       class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-base text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/25">
                <div wire:loading.delay wire:target="cari" class="absolute right-3 top-1/2 -translate-y-1/2 text-sm text-ink-muted">Mencari…</div>
            </div>

            @if ($pesan)
                <div role="status" class="mt-4 rounded-lg px-4 py-3 text-sm font-semibold {{ $pesanBerhasil ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200' }}">
                    {{ $pesan }}
                </div>
            @endif

            @if (mb_strlen($kata) < 2)
                <p class="mt-6 text-center text-sm text-ink-muted">Ketik minimal 2 huruf atau angka.</p>
            @elseif ($hasil->isEmpty())
                <p class="mt-6 text-center text-sm text-ink-muted">Tidak ada wisudawan yang cocok dengan “{{ $kata }}”.</p>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($hasil as $m)
                        @php
                            $absen = $m->graduationTickets->first()?->attendances->first();
                            $punyaTiket = $m->graduationTickets->isNotEmpty();
                        @endphp
                        <li wire:key="mhs-{{ $m->id }}" class="rounded-xl border bg-white p-4 {{ $absen ? 'border-green-200' : 'border-line' }}">
                            <div class="flex items-start gap-3">
                                @if ($m->foto_wisuda_url)
                                    <img src="{{ $m->foto_wisuda_url }}" alt="" loading="lazy" class="h-16 w-12 shrink-0 rounded object-cover">
                                @else
                                    <div class="h-16 w-12 shrink-0 rounded bg-gray-100"></div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold leading-snug text-ink">{{ $m->nama }}</p>
                                    <p class="text-sm text-ink-muted">{{ $m->npm }} · {{ $m->program_studi }}</p>
                                    <p class="text-sm text-ink-muted">Kursi: <span class="font-semibold text-ink">{{ $m->nomor_kursi ?: '–' }}</span></p>
                                    @php
                                        $tiket = $m->graduationTickets->first();
                                        $pagi = $tiket?->konsumsi_pagi_at;
                                        $siang = $tiket?->konsumsi_siang_at;
                                    @endphp
                                    @if ($absen)
                                        <p class="mt-1 text-sm font-semibold text-green-800">
                                            Sudah hadir · {{ $absen->scanned_at?->format('H:i') }}
                                            @if ($absen->scannedBy) <span class="font-normal text-ink-muted">oleh {{ $absen->scannedBy->name }}</span> @endif
                                        </p>
                                    @elseif (! $punyaTiket)
                                        <p class="mt-1 text-sm font-semibold text-red-800">Belum punya tiket acara ini</p>
                                    @else
                                        <p class="mt-1 text-sm font-semibold text-amber-800">Belum hadir</p>
                                    @endif
                                    @if ($punyaTiket)
                                        <p class="text-sm text-ink-muted">
                                            Konsumsi:
                                            @if (! $adaPagi)
                                                @if ($siang)
                                                    <span class="font-semibold text-green-800">sudah ambil {{ $siang->format('H:i') }}</span>
                                                @else
                                                    <span class="font-semibold text-amber-800">belum ambil</span>
                                                @endif
                                            @elseif ($siang)
                                                <span class="font-semibold text-green-800">pagi {{ $pagi->format('H:i') }}, siang {{ $siang->format('H:i') }} (lengkap)</span>
                                            @elseif ($pagi)
                                                <span class="font-semibold text-green-800">pagi {{ $pagi->format('H:i') }}</span>, siang belum
                                            @else
                                                <span class="font-semibold text-amber-800">belum ambil</span>
                                            @endif
                                        </p>
                                    @endif
                                </div>
                            </div>
                            @if ($punyaTiket)
                                <div class="mt-3 grid grid-cols-2 gap-2">
                                    @if ($absen)
                                        <button type="button" disabled class="flex items-center justify-center rounded-lg border border-gray-300 bg-gray-100 px-3 py-3 text-sm font-semibold text-gray-500 cursor-not-allowed">Sudah hadir</button>
                                    @else
                                        <button type="button" wire:click="hadirkan({{ $m->id }})"
                                                wire:confirm="Tandai {{ $m->nama }} ({{ $m->npm }}) hadir?"
                                                wire:loading.attr="disabled" wire:target="hadirkan({{ $m->id }})"
                                                class="flex items-center justify-center rounded-lg bg-accent px-3 py-3 text-sm font-semibold text-white hover:bg-accent-strong disabled:opacity-60">
                                            Hadir
                                        </button>
                                    @endif
                                    @php $jenisKonsumsi = $adaPagi ? ($pagi ? ' siang' : ' pagi') : ''; @endphp
                                    @if ($siang)
                                        <button type="button" disabled class="flex items-center justify-center rounded-lg border border-gray-300 bg-gray-100 px-3 py-3 text-sm font-semibold text-gray-500 cursor-not-allowed">{{ $adaPagi ? 'Konsumsi lengkap' : 'Sudah konsumsi' }}</button>
                                    @else
                                        <button type="button" wire:click="konsumsi({{ $m->id }})"
                                                wire:confirm="Catat konsumsi{{ $jenisKonsumsi }} untuk {{ $m->nama }} ({{ $m->npm }})?"
                                                wire:loading.attr="disabled" wire:target="konsumsi({{ $m->id }})"
                                                class="flex items-center justify-center rounded-lg bg-green-700 px-3 py-3 text-sm font-semibold text-white hover:bg-green-800 disabled:opacity-60">
                                            Konsumsi{{ $jenisKonsumsi }}
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($hasil->count() >= $batas)
                    <p class="mt-4 text-center text-sm text-ink-muted">Menampilkan {{ $batas }} hasil pertama. Ketik lebih lengkap untuk mempersempit.</p>
                @endif
            @endif
        @endif
    </main>
</div>
