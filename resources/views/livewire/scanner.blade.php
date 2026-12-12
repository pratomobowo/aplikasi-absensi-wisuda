{{-- Scanner hari-H. Id elemen dan wire:ignore di bawah dipakai skrip kamera, jangan diganti. --}}
@php
    $adalahAdmin = auth()->user()?->role === 'admin';
    $kehadiran = $scanMode === 'kehadiran';
    $warnaMode = $kehadiran ? 'border-primary-700' : 'border-green-700';
    $tombolCobaLagi = 'flex items-center justify-center gap-2 rounded-lg bg-accent px-6 py-3 font-semibold text-white hover:bg-accent-strong';
    $tautanPanel = 'text-sm font-semibold text-ink-muted underline underline-offset-4 hover:text-ink';
@endphp
<div class="flex min-h-screen flex-col bg-surface text-ink">
    <!-- Pemberitahuan atur ulang (bawah) -->
    <div id="reset-toast" wire:ignore role="status" class="hidden fixed bottom-4 left-4 right-4 z-50 rounded-xl bg-gray-900 px-5 py-4 text-white shadow-2xl animate-slide-in-up md:right-auto md:w-96">
        <div class="flex items-start gap-3">
            <svg class="mt-0.5 h-6 w-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <div class="min-w-0 flex-1">
                <p class="font-semibold">Scanner diatur ulang</p>
                <p class="mt-1 text-sm text-white/90">Riwayat dikosongkan. Siap memindai lagi.</p>
            </div>
            <button type="button" aria-label="Tutup pemberitahuan" onclick="document.getElementById('reset-toast').classList.add('hidden')" class="-m-2 rounded-md p-2 text-white/80 hover:text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <!-- Pemberitahuan berhasil (bawah) -->
    <div id="success-toast" wire:ignore role="status" class="hidden fixed bottom-4 left-4 right-4 z-50 rounded-xl bg-green-700 px-5 py-4 text-white shadow-2xl animate-slide-in-up md:right-auto md:w-96">
        <div class="flex items-start gap-3">
            <svg class="mt-0.5 h-6 w-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="min-w-0 flex-1">
                <p class="font-semibold">Berhasil</p>
                <p id="success-message" class="mt-1 text-sm text-white/90"></p>
            </div>
            <button type="button" aria-label="Tutup pemberitahuan" onclick="document.getElementById('success-toast').classList.add('hidden')" class="-m-2 rounded-md p-2 text-white/80 hover:text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <!-- Pemberitahuan gagal (bawah) -->
    <div id="error-toast" wire:ignore role="alert" class="hidden fixed bottom-4 left-4 right-4 z-50 rounded-xl bg-red-700 px-5 py-4 text-white shadow-2xl animate-slide-in-up md:right-auto md:w-96">
        <div class="flex items-start gap-3">
            <svg class="mt-0.5 h-6 w-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="min-w-0 flex-1">
                <p class="font-semibold">Gagal</p>
                <p id="error-message" class="mt-1 text-sm text-white/90"></p>
            </div>
            <button type="button" aria-label="Tutup pemberitahuan" onclick="document.getElementById('error-toast').classList.add('hidden')" class="-m-2 rounded-md p-2 text-white/80 hover:text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <!-- Pemberitahuan sudah tercatat (bawah): bukan kegagalan, orangnya sudah beres -->
    <div id="info-toast" wire:ignore role="status" class="hidden fixed bottom-4 left-4 right-4 z-50 rounded-xl bg-amber-800 px-5 py-4 text-white shadow-2xl animate-slide-in-up md:right-auto md:w-96">
        <div class="flex items-start gap-3">
            <svg class="mt-0.5 h-6 w-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="min-w-0 flex-1">
                <p class="font-semibold">Sudah tercatat</p>
                <p id="info-message" class="mt-1 text-sm text-white/90"></p>
            </div>
            <button type="button" aria-label="Tutup pemberitahuan" onclick="document.getElementById('info-toast').classList.add('hidden')" class="-m-2 rounded-md p-2 text-white/80 hover:text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <!-- Kepala halaman: sama untuk semua keadaan -->
    <header class="border-b border-line bg-white">
        <div class="mx-auto flex max-w-2xl flex-wrap items-center justify-between gap-3 px-4 py-3 md:px-6">
            <div class="flex items-center gap-3">
                <img src="{{ asset('logo-ewisuda.png') }}" alt="" class="hidden h-9 w-auto sm:block">
                <h1 class="font-serif text-lg font-semibold sm:text-xl leading-tight tracking-[-0.01em] text-ink">Scanner absensi</h1>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('scanner.manual') }}" class="{{ $tautanPanel }}">Absen manual</a>
                @if ($adalahAdmin)
                    <a href="{{ route('admin.dashboard') }}" class="{{ $tautanPanel }}">Panel admin</a>
                @endif
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-ink hover:bg-surface">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    @if($status === 'ready' || $status === 'scanning')
        <!-- Tampilan kamera -->
        <main class="mx-auto w-full max-w-2xl p-4 md:p-6">
            <!-- Pilihan mode -->
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <p id="label-mode" class="text-sm font-semibold text-ink">Mode pindai</p>
                <div role="group" aria-labelledby="label-mode" class="grid flex-1 grid-cols-2 gap-1 rounded-xl border border-line bg-white p-1 sm:flex-none">
                    <button type="button" wire:click="toggleScanMode('kehadiran')" aria-pressed="{{ $kehadiran ? 'true' : 'false' }}"
                            class="flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold {{ $kehadiran ? 'bg-primary-700 text-white' : 'text-ink hover:bg-gray-100' }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        Kehadiran
                    </button>
                    <button type="button" wire:click="toggleScanMode('konsumsi')" aria-pressed="{{ $kehadiran ? 'false' : 'true' }}"
                            class="flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold {{ $kehadiran ? 'text-ink hover:bg-gray-100' : 'bg-green-700 text-white' }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11h18M5 11a7 7 0 0014 0M12 4v3M8 5l1 2M16 5l-1 2"/></svg>
                        Konsumsi
                    </button>
                </div>
            </div>
            <p class="mt-3 text-sm text-ink-muted">
                @if ($kehadiran)
                    Pindai QR Code di undangan untuk mencatat kehadiran wisudawan, pendamping, atau tamu.
                @else
                    Pindai QR Code di undangan untuk mencatat pengambilan konsumsi.
                @endif
            </p>

            <!-- Wadah kamera; warna bingkai mengikuti mode -->
            <div class="relative mt-4 aspect-square overflow-hidden rounded-2xl border-4 {{ $warnaMode }} bg-black shadow-lg">
                <div id="qr-reader" class="h-full w-full"></div>

                @if($status === 'scanning')
                <div class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-black/60" role="status">
                    <div class="relative inline-flex h-20 w-20">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-white/40" aria-hidden="true"></span>
                        <span class="relative inline-flex h-20 w-20 items-center justify-center rounded-full bg-accent">
                            <svg class="h-10 w-10 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                        </span>
                    </div>
                    <p class="mt-4 text-lg font-semibold text-white">Memproses…</p>
                </div>
                @endif

                <!-- Galat kamera: izin ditolak -->
                <div id="camera-permission-denied" class="hidden absolute inset-0 z-20 flex overflow-y-auto overscroll-contain bg-gray-900 p-3 sm:p-4">
                    <div class="m-auto max-w-md rounded-xl bg-white p-5 text-center sm:p-6">
                        <svg class="mx-auto h-10 w-10 sm:h-12 sm:w-12 text-red-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <h2 class="mt-2 font-serif text-lg font-semibold leading-tight text-ink sm:text-xl">Akses kamera ditolak</h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">Scanner butuh kamera untuk membaca QR Code. Izinkan kamera untuk situs ini, lalu coba lagi.</p>
                        <div class="mt-4 flex flex-col items-center gap-3">
                            <button type="button" onclick="location.reload()" class="w-full {{ $tombolCobaLagi }}">Coba lagi</button>
                            @if ($adalahAdmin)<a href="{{ route('admin.dashboard') }}" class="{{ $tautanPanel }}">Kembali ke panel admin</a>@endif
                        </div>
                        <ol class="mt-4 list-decimal space-y-1 rounded-lg bg-surface py-3 pl-9 pr-4 text-left text-sm text-ink">
                            <li>Ketuk ikon gembok atau info di bilah alamat.</li>
                            <li>Ubah izin Kamera menjadi “Izinkan”.</li>
                            <li>Ketuk “Coba lagi” di atas.</li>
                        </ol>
                    </div>
                </div>

                <!-- Galat kamera: tidak ditemukan atau sedang dipakai -->
                <div id="camera-not-found" class="hidden absolute inset-0 z-20 flex overflow-y-auto overscroll-contain bg-gray-900 p-3 sm:p-4">
                    <div class="m-auto max-w-md rounded-xl bg-white p-5 text-center sm:p-6">
                        <svg class="mx-auto h-10 w-10 sm:h-12 sm:w-12 text-amber-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2zM3 3l18 18"/></svg>
                        <h2 class="mt-2 font-serif text-lg font-semibold leading-tight text-ink sm:text-xl">Kamera tidak bisa dipakai</h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">Kamera tidak ditemukan, atau sedang dipakai aplikasi lain.</p>
                        <div class="mt-4 flex flex-col items-center gap-3">
                            <button type="button" onclick="location.reload()" class="w-full {{ $tombolCobaLagi }}">Coba lagi</button>
                            @if ($adalahAdmin)<a href="{{ route('admin.dashboard') }}" class="{{ $tautanPanel }}">Kembali ke panel admin</a>@endif
                        </div>
                        <ul class="mt-4 list-disc space-y-1 rounded-lg bg-surface py-3 pl-9 pr-4 text-left text-sm text-ink">
                            <li>Tutup aplikasi lain yang memakai kamera.</li>
                            <li>Coba buka di browser lain.</li>
                            <li>Mulai ulang perangkat.</li>
                        </ul>
                    </div>
                </div>

                <!-- Galat kamera: browser tidak mendukung -->
                <div id="camera-not-supported" class="hidden absolute inset-0 z-20 flex overflow-y-auto overscroll-contain bg-gray-900 p-3 sm:p-4">
                    <div class="m-auto max-w-md rounded-xl bg-white p-5 text-center sm:p-6">
                        <svg class="mx-auto h-10 w-10 sm:h-12 sm:w-12 text-red-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        <h2 class="mt-2 font-serif text-lg font-semibold leading-tight text-ink sm:text-xl">Browser tidak mendukung kamera</h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">Buka halaman ini di versi terbaru Chrome, Safari, Firefox, atau Edge.</p>
                        @if ($adalahAdmin)
                            <a href="{{ route('admin.dashboard') }}" class="mt-5 inline-block {{ $tautanPanel }}">Kembali ke panel admin</a>
                        @endif
                    </div>
                </div>

                <!-- Galat kamera: lainnya -->
                <div id="camera-generic-error" class="hidden absolute inset-0 z-20 flex overflow-y-auto overscroll-contain bg-gray-900 p-3 sm:p-4">
                    <div class="m-auto max-w-md rounded-xl bg-white p-5 text-center sm:p-6">
                        <svg class="mx-auto h-10 w-10 sm:h-12 sm:w-12 text-amber-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <h2 class="mt-2 font-serif text-lg font-semibold leading-tight text-ink sm:text-xl">Kamera gagal dibuka</h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">Coba lagi. Bila tetap gagal, laporkan pesan di bawah ini ke admin.</p>
                        <div id="error-details" class="mt-4 hidden rounded-lg bg-surface p-3 text-left">
                            <p class="text-xs font-semibold text-ink">Pesan dari browser:</p>
                            <p class="mt-1 break-all font-mono text-xs text-ink-muted" id="error-message-text"></p>
                        </div>
                        <div class="mt-5 flex flex-col items-center gap-3">
                            <button type="button" onclick="location.reload()" class="w-full {{ $tombolCobaLagi }}">Coba lagi</button>
                            @if ($adalahAdmin)<a href="{{ route('admin.dashboard') }}" class="{{ $tautanPanel }}">Kembali ke panel admin</a>@endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Riwayat pindaian -->
            <section class="mt-6 overflow-hidden rounded-2xl border border-line bg-white" aria-labelledby="judul-riwayat">
                <div class="flex items-center gap-2 border-b border-line px-5 py-3">
                    <svg class="h-5 w-5 text-ink-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <h2 id="judul-riwayat" class="font-semibold">Pindaian terakhir</h2>
                </div>

                <div class="max-h-96 overflow-y-auto overscroll-contain">
                    @if(count($scanHistory) > 0)
                        <ul class="divide-y divide-line">
                            @foreach(array_reverse($scanHistory) as $scan)
                                @php
                                    $nama = $scan['mahasiswa_name'] ?? null;
                                    $nama = ($nama === null || $nama === 'Unknown') ? 'Tanpa nama' : $nama;
                                    $jenis = $scan['success'] ? 'sukses' : (($scan['sudah_tercatat'] ?? false) ? 'sudah' : 'gagal');
                                    $gaya = [
                                        'sukses' => ['baris' => 'border-green-600 bg-green-50', 'ikon' => 'text-green-700', 'judul' => 'text-green-900', 'teks' => 'text-green-800'],
                                        'sudah' => ['baris' => 'border-amber-500 bg-amber-50', 'ikon' => 'text-amber-800', 'judul' => 'text-amber-950', 'teks' => 'text-amber-900'],
                                        'gagal' => ['baris' => 'border-red-600 bg-red-50', 'ikon' => 'text-red-700', 'judul' => 'text-red-900', 'teks' => 'text-red-800'],
                                    ][$jenis];
                                @endphp
                                <li class="flex items-start gap-3 border-l-4 px-5 py-3 {{ $gaya['baris'] }}">
                                    @if($jenis === 'sukses')
                                        <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $gaya['ikon'] }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    @elseif($jenis === 'sudah')
                                        <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $gaya['ikon'] }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                                    @else
                                        <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $gaya['ikon'] }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                                            <p class="break-words text-sm font-semibold {{ $gaya['judul'] }}">{{ $nama }}</p>
                                            <span class="text-xs tabular-nums {{ $gaya['teks'] }}">{{ $scan['timestamp'] ?? '-' }}</span>
                                        </div>
                                        <p class="mt-0.5 text-xs {{ $gaya['teks'] }}">
                                            {{ $scan['role_label'] ?? 'Peserta' }} <span aria-hidden="true">·</span> {{ $scan['message'] }}
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="px-5 py-10 text-center">
                            <p class="text-sm font-semibold">Belum ada pindaian</p>
                            <p class="mt-1 text-sm text-ink-muted">Hasil setiap pindaian tampil di sini, yang terbaru paling atas.</p>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface px-5 py-3 text-sm text-ink-muted">
                    <span class="tabular-nums">{{ count($scanHistory) }} pindaian terakhir</span>
                    <button
                        type="button"
                        wire:click="forceReset"
                        onclick="@this.set('scanHistory', []); @this.call('forceReset')"
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-ink hover:bg-gray-100"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Kosongkan &amp; atur ulang
                    </button>
                </div>
            </section>
        </main>

    @elseif($status === 'success')
        <!-- Layar berhasil -->
        <main class="mx-auto flex w-full max-w-2xl flex-1 items-center justify-center p-4 md:p-6">
            <div role="status" class="w-full rounded-2xl border-4 border-green-600 bg-green-50 p-6 text-center shadow-lg animate-scale-in md:p-8">
                <div class="animate-bounce-once">
                    <svg class="mx-auto h-16 w-16 text-green-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h2 class="mt-3 font-serif text-2xl font-semibold text-green-900">
                    {{ $kehadiran ? 'Kehadiran tercatat' : 'Konsumsi tercatat' }}
                </h2>

                @if($scanResult)
                    <p class="mt-3 break-words text-lg font-semibold text-ink">
                        {{ $scanResult['mahasiswa_name'] ?? $scanResult['mahasiswa_nama'] ?? 'Wisudawan' }}
                    </p>
                    <p class="mt-1 text-sm text-ink-muted">
                        @if($kehadiran)
                            @switch($scanResult['role'] ?? 'mahasiswa')
                                @case('mahasiswa')
                                    Wisudawan
                                    @break
                                @case('pendamping1')
                                    Pendamping 1
                                    @break
                                @case('pendamping2')
                                    Pendamping 2
                                    @break
                                @case('tamu')
                                    Tamu Undangan{{ !empty($scanResult['keterangan']) ? ' · ' . $scanResult['keterangan'] : '' }}
                                    @break
                                @default
                                    Peserta
                            @endswitch
                        @else
                            Konsumsi
                        @endif
                    </p>
                @endif

                <p class="mt-4 text-sm text-green-800">Scanner siap lagi dalam 3 detik…</p>
            </div>
        </main>

    @elseif($status === 'error' && $sudahTercatat)
        <!-- Layar sudah tercatat: orangnya sudah beres, bukan kegagalan -->
        <main class="mx-auto flex w-full max-w-2xl flex-1 items-center justify-center p-4 md:p-6">
            <div role="status" class="w-full rounded-2xl border-4 border-amber-500 bg-amber-50 p-6 text-center shadow-lg md:p-8">
                <svg class="mx-auto h-16 w-16 text-amber-800" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <h2 class="mt-3 font-serif text-2xl font-semibold text-amber-950">Sudah tercatat</h2>
                <p class="mt-2 text-base leading-relaxed text-ink">{{ $errorMessage }}</p>
                <p class="mt-4 text-sm text-amber-900">Scanner segera siap lagi…</p>
            </div>
        </main>

    @elseif($status === 'error')
        <!-- Layar gagal -->
        <main class="mx-auto flex w-full max-w-2xl flex-1 items-center justify-center p-4 md:p-6">
            <div role="alert" class="w-full rounded-2xl border-4 border-red-600 bg-red-50 p-6 text-center shadow-lg animate-shake md:p-8">
                <svg class="mx-auto h-16 w-16 text-red-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <h2 class="mt-3 font-serif text-2xl font-semibold text-red-900">Tidak tercatat</h2>
                <p class="mt-2 text-base leading-relaxed text-ink">{{ $errorMessage }}</p>
                <p class="mt-4 text-sm text-red-800">Scanner segera siap lagi…</p>
            </div>
        </main>
    @endif
</div>

@push('styles')
<style>
    @keyframes scale-in {
        from { opacity: 0; transform: scale(0.9); }
        to { opacity: 1; transform: scale(1); }
    }
    
    @keyframes bounce-once {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-20px); }
    }
    
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-10px); }
        20%, 40%, 60%, 80% { transform: translateX(10px); }
    }
    
    @keyframes slide-in-right {
        from { opacity: 0; transform: translateX(100%); }
        to { opacity: 1; transform: translateX(0); }
    }
    
    @keyframes slide-out-right {
        from { opacity: 1; transform: translateX(0); }
        to { opacity: 0; transform: translateX(100%); }
    }
    
    @keyframes spin-once {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    @keyframes slide-in-up {
        from { opacity: 0; transform: translateY(100%); }
        to { opacity: 1; transform: translateY(0); }
    }

    @keyframes slide-out-up {
        from { opacity: 1; transform: translateY(0); }
        to { opacity: 0; transform: translateY(100%); }
    }

    .animate-scale-in { animation: scale-in 0.3s ease-out; }
    .animate-bounce-once { animation: bounce-once 0.6s ease-out; }
    .animate-shake { animation: shake 0.5s ease-out; }
    .animate-slide-in-right { animation: slide-in-right 0.3s ease-out; }
    .animate-slide-out-right { animation: slide-out-right 0.3s ease-out; }
    .animate-spin-once { animation: spin-once 0.5s ease-out; }
    .animate-slide-in-up { animation: slide-in-up 0.3s ease-out; }
    .animate-slide-out-up { animation: slide-out-up 0.3s ease-out; }
</style>
@endpush

@push('scripts')
{{-- Disimpan di server sendiri supaya scanner tetap jalan walau CDN lambat atau diblokir WiFi gedung. --}}
<script src="{{ asset('js/html5-qrcode-2.3.8.min.js') }}"></script>

<script>
document.addEventListener('livewire:initialized', () => {
    let html5QrCode = null;
    let isProcessing = false;
    let resetTimeout = null;

    // QR yang sama di mode yang sama diabaikan selama 10 detik, supaya QR yang masih
    // ditahan di depan kamera setelah berhasil tidak memunculkan pesan berulang.
    // Kuncinya mode + QR, jadi pindah ke mode konsumsi tetap bisa langsung memindai.
    const recentScans = new Map(); // Format: { 'mode|qrData': timestamp }
    const DUPLICATE_PREVENTION_TTL_MS = 10000;


    /**
     * Check if QR code was recently scanned (within 5 seconds)
     * @param {string} qrData
     * @returns {boolean}
     */
    function isDuplicateScan(qrData) {
        if (recentScans.has(qrData)) {
            const lastScanTime = recentScans.get(qrData);
            const timeSinceScan = Date.now() - lastScanTime;

            if (timeSinceScan < DUPLICATE_PREVENTION_TTL_MS) {
                console.log('Scanner: Frontend duplicate prevention - QR code scanned too recently', {
                    qr_data_preview: qrData.substring(0, 30) + '...',
                    time_since_scan_ms: timeSinceScan,
                    ttl_ms: DUPLICATE_PREVENTION_TTL_MS,
                });
                return true;
            }
        }

        return false;
    }

    /**
     * Record QR code scan in cache
     * @param {string} qrData
     */
    function recordScan(qrData) {
        recentScans.set(qrData, Date.now());
        console.log('Scanner: QR code recorded in frontend cache', {
            qr_data_preview: qrData.substring(0, 30) + '...',
            cache_size: recentScans.size,
        });
    }

    /**
     * Clean up expired entries from cache
     */
    function cleanupExpiredScans() {
        const now = Date.now();
        let cleaned = 0;

        for (const [qrData, timestamp] of recentScans.entries()) {
            if (now - timestamp > DUPLICATE_PREVENTION_TTL_MS) {
                recentScans.delete(qrData);
                cleaned++;
            }
        }

        if (cleaned > 0) {
            console.log('Scanner: Cleaned up expired scans from cache', {
                cleaned_count: cleaned,
                cache_size: recentScans.size,
            });
        }
    }

    // Clean up cache every 5 seconds
    setInterval(cleanupExpiredScans, DUPLICATE_PREVENTION_TTL_MS);

    /**
     * Tampilkan satu toast dan sembunyikan toast hasil scan lain, supaya tidak bertumpuk.
     * Timer lama dibatalkan agar toast baru tidak ikut tertutup lebih awal.
     */
    const TOAST_HASIL = { success: ['success-toast', 'success-message'], info: ['info-toast', 'info-message'], error: ['error-toast', 'error-message'] };

    function showToast(type, message) {
        const [toastId, messageId] = TOAST_HASIL[type] || TOAST_HASIL.error;

        for (const [id] of Object.values(TOAST_HASIL)) {
            const lain = document.getElementById(id);
            if (lain && id !== toastId) {
                clearTimeout(Number(lain.dataset.timeoutId));
                lain.classList.add('hidden');
            }
        }

        const toast = document.getElementById(toastId);
        const messageEl = document.getElementById(messageId);
        if (!toast || !messageEl) return;

        clearTimeout(Number(toast.dataset.timeoutId));
        messageEl.textContent = message;
        toast.classList.remove('hidden', 'animate-slide-out-up');
        toast.classList.add('animate-slide-in-up');

        toast.dataset.timeoutId = setTimeout(() => {
            toast.classList.remove('animate-slide-in-up');
            toast.classList.add('animate-slide-out-up');
            setTimeout(() => toast.classList.add('hidden'), 300);
        }, 4000);
    }

    // Initialize scanner with comprehensive error handling
    function initScanner() {
        console.log('Scanner: Initializing camera scanner...');
        
        // Check if browser supports getUserMedia
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            console.error('Scanner: Browser does not support camera access');
            showCameraError('not-supported');
            return;
        }
        
        // Pembacaan dibuat peka: area baca 90% sisi terpendek kamera, kamera mode Full HD (1080p),
        // hanya format QR, tanpa percobaan gambar terbalik, dan pakai pembaca bawaan browser (BarcodeDetector) bila ada.
        // QR undangan sudah berupa kode pendek (longgar), jadi resolusi lebih tinggi tidak perlu dan hanya memperberat.
        const config = {
            fps: 15,
            qrbox: (lebar, tinggi) => {
                const sisi = Math.max(200, Math.floor(Math.min(lebar, tinggi) * 0.9));
                return { width: sisi, height: sisi };
            },
            aspectRatio: 1.0,
            disableFlip: true,
            videoConstraints: {
                facingMode: 'environment',
                aspectRatio: 1.0,
                // Full HD: kamera dibuka di mode 1080p lalu dipotong kotak 1080x1080 sesuai tampilan scanner.
                width: { ideal: 1080 },
                height: { ideal: 1080 },
                advanced: [{ focusMode: 'continuous' }]
            }
        };

        html5QrCode = new Html5Qrcode("qr-reader", {
            formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
            experimentalFeatures: { useBarCodeDetectorIfSupported: true },
            verbose: false
        });
        
        console.log('Scanner: Starting camera with config:', config);
        
        html5QrCode.start(
            { facingMode: "environment" },
            config,
            onScanSuccess,
            onScanFailure
        ).then(() => {
            console.log('Scanner: Camera started successfully');
        }).catch(err => {
            // Kamera yang menolak resolusi/fokus tambahan dicoba lagi dengan pengaturan dasar.
            const errName = (err && err.name) || '';
            if (errName === 'OverconstrainedError' || errName === 'ConstraintNotSatisfiedError' || errName === 'TypeError') {
                console.warn('Scanner: Retrying with basic camera settings:', err);
                delete config.videoConstraints;
                html5QrCode.start({ facingMode: "environment" }, config, onScanSuccess, onScanFailure)
                    .then(() => console.log('Scanner: Camera started with basic settings'))
                    .catch(err2 => {
                        console.error('Scanner: Failed to start camera:', err2);
                        handleCameraError(err2);
                    });
                return;
            }
            console.error('Scanner: Failed to start camera:', err);
            handleCameraError(err);
        });
    }
    
    // Handle different camera error types
    function handleCameraError(error) {
        console.error('Scanner: Camera error details:', {
            name: error.name,
            message: error.message,
            type: typeof error,
            error: error
        });
        
        const errorMessage = error.message || error.toString();
        const errorName = error.name || '';
        
        // Determine error type and show appropriate message
        if (errorName === 'NotAllowedError' || errorMessage.includes('Permission denied') || errorMessage.includes('permission')) {
            console.log('Scanner: Camera permission denied by user');
            showCameraError('permission-denied');
        } else if (errorName === 'NotFoundError' || errorMessage.includes('not found') || errorMessage.includes('No camera')) {
            console.log('Scanner: No camera found on device');
            showCameraError('not-found');
        } else if (errorName === 'NotSupportedError' || errorMessage.includes('not supported')) {
            console.log('Scanner: Camera not supported by browser');
            showCameraError('not-supported');
        } else if (errorName === 'NotReadableError' || errorMessage.includes('Could not start video source')) {
            console.log('Scanner: Camera is already in use or hardware error');
            showCameraError('not-found'); // Show not-found error with solutions
        } else {
            console.log('Scanner: Generic camera error');
            showCameraError('generic', errorMessage);
        }
    }
    
    // Show appropriate camera error message
    function showCameraError(errorType, errorMessage = '') {
        console.log('Scanner: Showing camera error UI:', errorType);
        
        // Hide all error messages first
        document.getElementById('camera-permission-denied')?.classList.add('hidden');
        document.getElementById('camera-not-found')?.classList.add('hidden');
        document.getElementById('camera-not-supported')?.classList.add('hidden');
        document.getElementById('camera-generic-error')?.classList.add('hidden');
        
        // Show the appropriate error message
        switch(errorType) {
            case 'permission-denied':
                document.getElementById('camera-permission-denied')?.classList.remove('hidden');
                break;
            case 'not-found':
                document.getElementById('camera-not-found')?.classList.remove('hidden');
                break;
            case 'not-supported':
                document.getElementById('camera-not-supported')?.classList.remove('hidden');
                break;
            case 'generic':
            default:
                const genericError = document.getElementById('camera-generic-error');
                if (genericError) {
                    genericError.classList.remove('hidden');
                    
                    // Show error details if available
                    if (errorMessage) {
                        const errorDetails = document.getElementById('error-details');
                        const errorMessageText = document.getElementById('error-message-text');
                        if (errorDetails && errorMessageText) {
                            errorMessageText.textContent = errorMessage;
                            errorDetails.classList.remove('hidden');
                        }
                    }
                }
                break;
        }
    }
    
    function onScanSuccess(decodedText) {
        // Abaikan QR yang sama di mode yang sama dalam 10 detik terakhir
        const scanKey = @this.scanMode + '|' + decodedText;
        if (isDuplicateScan(scanKey)) {
            console.log('Scanner: Ignoring duplicate scan detected by frontend cache', {
                qr_length: decodedText.length,
            });
            return;
        }

        // Only check if already processing to prevent duplicate scans during processing
        if (isProcessing) {
            console.log('Scanner: Already processing, ignoring scan');
            return;
        }

        // Check if status is ready before processing
        if (@this.status !== 'ready') {
            console.log('Scanner: Status not ready (' + @this.status + '), ignoring scan');
            return;
        }

        console.log('Scanner: QR detected, length=' + decodedText.length);

        // Record this scan in the frontend cache
        recordScan(scanKey);
        
        // Immediately pause scanner to prevent duplicate scans
        if (html5QrCode) {
            try {
                html5QrCode.pause(true);
                console.log('Scanner: Paused successfully');
            } catch (err) {
                console.error('Scanner: Failed to pause:', err);
            }
        }
        
        // Set processing flag
        isProcessing = true;
        
        // Call Livewire method to process the scan
        @this.scanQRCode(decodedText);
    }
    
    function onScanFailure(error) {
        // Silent - called frequently during scanning
    }
    
    /**
     * Resume scanner after pausing for a scan
     * Performs full stop and restart for clean state
     */
    function resumeScanner() {
        const resetStartTime = performance.now();

        console.log('Scanner: Resuming scanner...', {
            isProcessing: isProcessing,
            timestamp: new Date().toISOString()
        });

        // Clear processing flag
        isProcessing = false;

        // Full restart for clean state
        resumeScannerStandardMode(resetStartTime);
    }

    /**
     * Full restart - complete stop and reinitialize
     * Ensures clean state for reliable scanning
     */
    function resumeScannerStandardMode(startTime) {
        if (!html5QrCode) {
            console.error('Scanner: html5QrCode not initialized for standard resume');
            initScanner();
            return;
        }

        try {
            const state = html5QrCode.getState();
            console.log('Scanner: Standard mode - current state:', state);

            // Stop the scanner completely with error handling
            // Note: html5-qrcode has a bug with removeChild that we need to gracefully handle
            html5QrCode.stop()
                .then(() => {
                    console.log('Scanner: Stopped successfully for standard mode restart');

                    // Wait before restarting to ensure clean state
                    setTimeout(() => {
                        console.log('Scanner: Restarting scanner for standard mode fresh state...');
                        initScanner();

                        const duration = (performance.now() - startTime).toFixed(2);
                        console.log('Scanner: Standard mode restart completed', {
                            duration_ms: duration,
                            timestamp: new Date().toISOString()
                        });
                    }, 100); // Optimized: 100ms delay before restart
                })
                .catch(err => {
                    // html5-qrcode has a known bug with removeChild during stop()
                    // This is not a critical error - camera is still working
                    console.warn('Scanner: Minor error during stop (html5-qrcode library issue):', err.message);
                    console.log('Scanner: Continuing with reinitialization despite stop error...');

                    // Still reinitialize - the camera is in a usable state
                    setTimeout(() => {
                        try {
                            initScanner();
                        } catch (reinitErr) {
                            console.error('Scanner: Error during reinitialize:', reinitErr);
                        }
                    }, 100);
                });

        } catch (err) {
            console.error('Scanner: Error during standard mode restart:', err);
            // If error, try to reinitialize
            console.log('Scanner: Attempting to reinitialize...');
            setTimeout(() => {
                try {
                    initScanner();
                } catch (reinitErr) {
                    console.error('Scanner: Error during reinitialize:', reinitErr);
                }
            }, 100);
        }
    }

    // Function to properly stop and restart scanner when mode changes
    function restartScannerForModeChange() {
        console.log('Scanner: Restarting for mode change...');

        if (!html5QrCode) {
            console.log('Scanner: No html5QrCode instance, initializing...');
            initScanner();
            return;
        }

        try {
            const state = html5QrCode.getState();
            console.log('Scanner: Current state before restart:', state);

            // Stop the scanner completely with error handling
            html5QrCode.stop()
                .then(() => {
                    console.log('Scanner: Stopped successfully, reinitializing...');

                    // Small delay to ensure proper cleanup
                    setTimeout(() => {
                        console.log('Scanner: Reinitializing scanner after mode change...');
                        initScanner();
                    }, 100);
                })
                .catch(err => {
                    // html5-qrcode has a known bug with removeChild during stop()
                    // This is not critical - just continue with reinitialization
                    console.warn('Scanner: Minor error during stop (html5-qrcode library issue):', err.message);
                    console.log('Scanner: Continuing with reinitialization...');

                    // Reinitialize after brief delay
                    setTimeout(() => {
                        try {
                            initScanner();
                        } catch (reinitErr) {
                            console.error('Scanner: Error during reinitialize:', reinitErr);
                        }
                    }, 100);
                });

        } catch (err) {
            console.error('Scanner: Error getting state:', err);
            // Force reinitialize
            console.log('Scanner: Force reinitializing scanner...');
            try {
                initScanner();
            } catch (initErr) {
                console.error('Scanner: Error during reinitialize:', initErr);
            }
        }
    }

    // Listen for mode change event
    Livewire.on('update-scanMode', () => {
        console.log('Scanner: Mode changed, restarting scanner...', {
            new_mode: @this.scanMode,
            timestamp: new Date().toISOString()
        });

        // Clear any pending resets
        if (resetTimeout) {
            clearTimeout(resetTimeout);
            resetTimeout = null;
        }

        // Clear processing flag
        isProcessing = false;

        // Restart scanner for new mode
        restartScannerForModeChange();
    });

    // Listen for scanner-ready event to resume scanning
    Livewire.on('scanner-ready', () => {
        const currentStatus = @this.status;
        
        console.log('Scanner: Received scanner-ready event', {
            current_status: currentStatus,
            isProcessing: isProcessing,
            timestamp: new Date().toISOString()
        });
        
        // Add minimal delay to ensure UI has fully updated and state is stable
        setTimeout(() => {
            // Double-check status before resuming
            const verifiedStatus = @this.status;

            if (verifiedStatus === 'ready') {
                console.log('Scanner: Status verified as ready, resuming...', {
                    verified_status: verifiedStatus,
                    delay_completed: true
                });
                resumeScanner();
            } else {
                console.log('Scanner: Status not ready, skipping resume', {
                    expected: 'ready',
                    actual: verifiedStatus,
                    reason: 'status_mismatch'
                });
            }
        }, 200); // Optimized: 200ms delay for faster scanning
    });

    // Protect toast elements from Livewire re-rendering
    // Add wire:ignore to toast elements in template to prevent Livewire from touching them
    // This ensures toast stays visible even during state updates

    // Listen for scan notification to show toast
    Livewire.on('show-scan-notification', (data) => {
        console.log('[Notification] Raw event data:', data);
        console.log('[Notification] Data type:', typeof data);
        console.log('[Notification] Data keys:', Object.keys(data));

        let notificationType = 'success';
        let notificationMessage = '';

        // Handle data - could be array with object inside or direct object
        if (typeof data === 'object' && data !== null) {
            // Check if it's an array with object inside: [{type: '...', message: '...'}]
            if (Array.isArray(data) && data.length > 0 && typeof data[0] === 'object') {
                notificationType = data[0].type || 'success';
                notificationMessage = data[0].message || '';
                console.log('[Notification] Got data from array with object inside');
            }
            // Try to get from object properties directly
            else if (data.type !== undefined && data.message !== undefined) {
                notificationType = data.type;
                notificationMessage = data.message;
                console.log('[Notification] Got data from object properties');
            }
        }

        console.log('[Notification] Processed - Type:', notificationType, 'Message:', notificationMessage);

        if (notificationMessage && notificationMessage.trim()) {
            console.log('[Notification] ✓ Showing', notificationType, 'toast with message:', notificationMessage);

            showToast(notificationType, notificationMessage);
        } else {
            console.warn('[Notification] ✗ Message is empty, skipping toast');
        }
    });

    // Auto-reset after success/error
    Livewire.on('scanner-auto-reset', (event) => {
        const delay = event.delay || 3000;
        const currentStatus = @this.status;
        
        console.log('Scanner: Auto-reset scheduled', {
            delay_ms: delay,
            current_status: currentStatus,
            timestamp: new Date().toISOString()
        });
        
        // Clear any existing timeout to prevent multiple resets
        if (resetTimeout) {
            console.log('Scanner: Clearing previous reset timeout');
            clearTimeout(resetTimeout);
            resetTimeout = null;
        }
        
        // Verify scanner is paused (should be from onScanSuccess)
        if (html5QrCode) {
            try {
                const state = html5QrCode.getState();
                console.log('Scanner: Current scanner state:', state);
                
                // Ensure scanner is paused during the delay period
                if (state !== Html5QrcodeScannerState.PAUSED) {
                    console.log('Scanner: Pausing scanner for auto-reset delay');
                    html5QrCode.pause(true);
                }
            } catch (err) {
                console.error('Scanner: Error checking scanner state:', err);
            }
        }
        
        // Schedule the reset with exact 3 second delay
        resetTimeout = setTimeout(() => {
            console.log('Scanner: Executing auto-reset after delay', {
                delay_ms: delay,
                previous_status: currentStatus,
                timestamp: new Date().toISOString()
            });
            
            // Clear the timeout reference
            resetTimeout = null;
            
            // Call doReset to clean state and return to ready
            @this.doReset();
        }, delay);
    });
    
    // Listen for force reset completion to show feedback
    Livewire.on('scanner-force-reset-complete', () => {
        const previousState = {
            isProcessing: isProcessing,
            hasResetTimeout: !!resetTimeout
        };
        
        console.log('Scanner: Force reset completed, showing feedback toast', {
            previous_state: previousState,
            timestamp: new Date().toISOString()
        });
        
        // Clear any pending auto-reset timeout
        if (resetTimeout) {
            console.log('Scanner: Clearing auto-reset timeout due to force reset', {
                timeout_id: resetTimeout
            });
            clearTimeout(resetTimeout);
            resetTimeout = null;
        }
        
        // Clear all JavaScript state immediately on force reset
        isProcessing = false;
        
        console.log('Scanner: JavaScript state cleared on force reset', {
            previous_state: previousState,
            new_state: {
                isProcessing: false,
                hasResetTimeout: false
            },
            state_fully_cleared: true
        });
        
        // Verify scanner state and ensure it's ready to scan
        if (html5QrCode) {
            try {
                const scannerState = html5QrCode.getState();
                console.log('Scanner: Current scanner state after force reset:', scannerState);
                
                // If scanner is paused, it will be resumed by scanner-ready event
                if (scannerState === Html5QrcodeScannerState.PAUSED) {
                    console.log('Scanner: Scanner is paused, will be resumed by scanner-ready event');
                }
            } catch (err) {
                console.error('Scanner: Error checking scanner state after force reset:', err);
            }
        }
        
        // Show feedback toast with enhanced styling
        const toast = document.getElementById('reset-toast');
        if (toast) {
            console.log('Scanner: Displaying reset feedback toast');
            
            toast.classList.remove('hidden');
            toast.classList.remove('animate-slide-out-right');
            toast.classList.add('animate-slide-in-right');
            
            // Hide toast after 3 seconds (longer to ensure user sees it)
            setTimeout(() => {
                console.log('Scanner: Hiding reset feedback toast');
                toast.classList.remove('animate-slide-in-right');
                toast.classList.add('animate-slide-out-right');
                
                // Remove from DOM after animation completes
                setTimeout(() => {
                    toast.classList.add('hidden');
                }, 300);
            }, 3000);
        } else {
            console.error('Scanner: Reset toast element not found in DOM');
        }
    });


    // Initialize on load
    initScanner();
});
</script>
@endpush
