@php
    $menu = [
        'informasi' => ['Data wisudawan', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
        'undangan' => ['Undangan wisuda', 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z'],
        'buku-wisuda' => ['Buku wisuda', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
        'keamanan' => ['Keamanan akun', 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
    ];
    $judulBagian = 'font-serif text-xl font-semibold leading-tight tracking-[-0.01em] text-ink';
    $tombolUtama = 'inline-flex items-center justify-center gap-2 rounded-lg bg-accent px-5 py-3 font-semibold text-white hover:bg-accent-strong';
    $tombolKedua = 'inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-3 font-semibold text-ink hover:bg-surface';
    $tanggalAcara = $acara?->date ? $acara->date->locale('id')->isoFormat('dddd, D MMMM YYYY') : null;
@endphp
<div class="min-h-screen bg-surface text-ink">
    <header class="bg-accent">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="shrink-0">
                <img src="{{ asset('logo-ewisuda-putih.png') }}" alt="E-Wisuda {{ config('kampus.nama') }}, ke beranda" class="h-10 w-auto">
            </a>
            <form method="POST" action="{{ route('student.logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-white/40 px-4 py-2 text-sm font-semibold text-white hover:bg-white/10">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <main id="konten" class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        <p class="text-xs font-semibold uppercase tracking-[0.05em] text-accent-strong">Dashboard wisudawan</p>
        <h1 class="mt-1 break-words font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-ink sm:text-3xl">
            Halo, {{ $mahasiswa->nama }}
        </h1>
        <p class="mt-1 text-sm text-ink-muted">
            NPM <span class="font-semibold text-ink">{{ $mahasiswa->npm }}</span>
            <span aria-hidden="true">·</span> {{ $mahasiswa->program_studi }}
        </p>

        @if (session()->has('success'))
            <div role="status" class="mt-6 flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p>{{ session('success') }}</p>
            </div>
        @endif

        <div class="mt-8 flex flex-col gap-6 lg:flex-row lg:gap-8">
            <nav aria-label="Bagian dashboard" class="lg:w-60 lg:shrink-0">
                <ul class="grid grid-cols-2 gap-2 lg:grid-cols-1">
                    @foreach ($menu as $kunci => [$label, $ikon])
                        @php $aktif = $activeMenu === $kunci; @endphp
                        <li>
                            <button type="button" wire:click="setActiveMenu('{{ $kunci }}')" @if ($aktif) aria-current="true" @endif
                                    class="flex h-full w-full items-center gap-3 rounded-lg border px-3 py-3 text-left text-sm {{ $aktif ? 'border-primary-200 bg-primary-50 font-semibold text-primary-800' : 'border-line bg-white font-medium text-ink hover:bg-gray-50' }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon }}"/></svg>
                                <span class="min-w-0">
                                    {{ $label }}
                                    @if ($kunci === 'undangan')
                                        <span class="mt-0.5 block text-xs font-medium {{ $undanganWisuda ? 'text-green-700' : 'text-amber-700' }}">
                                            {{ $undanganWisuda ? 'Sudah tersedia' : 'Belum tersedia' }}
                                        </span>
                                    @endif
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <section class="min-w-0 flex-1 rounded-2xl border border-line bg-white p-5 sm:p-7">
                @if ($activeMenu === 'informasi')
                    <h2 class="{{ $judulBagian }}">Data wisudawan</h2>
                    <dl class="mt-5 grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm text-ink-muted">NPM</dt>
                            <dd class="mt-0.5 font-semibold tabular-nums">{{ $mahasiswa->npm }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-ink-muted">IPK</dt>
                            <dd class="mt-0.5 font-semibold tabular-nums">{{ number_format((float) $mahasiswa->ipk, 2, ',', '') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-ink-muted">Nama lengkap</dt>
                            <dd class="mt-0.5 break-words font-semibold">{{ $mahasiswa->nama }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-ink-muted">Program studi</dt>
                            <dd class="mt-0.5 font-semibold">{{ $mahasiswa->program_studi }}</dd>
                        </div>
                        @if ($mahasiswa->yudisium)
                            <div>
                                <dt class="text-sm text-ink-muted">Yudisium</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $mahasiswa->yudisium === 'Dengan Pujian' ? 'bg-amber-100 text-amber-900' : ($mahasiswa->yudisium === 'Sangat Memuaskan' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800') }}">
                                        {{ $mahasiswa->yudisium }}
                                    </span>
                                </dd>
                            </div>
                        @endif
                        @if ($mahasiswa->judul_skripsi)
                            <div class="sm:col-span-2">
                                <dt class="text-sm text-ink-muted">Judul skripsi/tugas akhir</dt>
                                <dd class="mt-0.5 max-w-prose leading-relaxed">{{ strip_tags($mahasiswa->judul_skripsi) }}</dd>
                            </div>
                        @endif
                    </dl>
                    <p class="mt-6 border-t border-line pt-4 text-sm text-ink-muted">
                        Ada data yang keliru? Hubungi panitia di
                        <a href="mailto:{{ config('kampus.email') }}" class="font-semibold text-accent-strong underline underline-offset-4 hover:text-ink">{{ config('kampus.email') }}</a>.
                    </p>
                @endif

                @if ($activeMenu === 'undangan')
                    <h2 class="{{ $judulBagian }}">Undangan wisuda</h2>

                    @if ($undanganWisuda)
                        <div class="mt-5 rounded-xl border border-line bg-surface p-5">
                            <p class="inline-flex items-center gap-1.5 text-sm font-semibold text-green-800">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Undangan sudah tersedia
                            </p>
                            @if ($acara)
                                <p class="mt-3 font-semibold">{{ $acara->name }}</p>
                                <p class="mt-0.5 text-sm text-ink-muted">
                                    {{ $tanggalAcara }}
                                    @if ($acara->location_name)
                                        <span aria-hidden="true">·</span> {{ $acara->location_name }}
                                    @endif
                                </p>
                            @endif

                            <div class="mt-5 flex flex-col gap-3 sm:flex-row">
                                <a href="{{ route('invitation.show', $undanganWisuda->magic_link_token) }}" target="_blank" rel="noopener" class="{{ $tombolUtama }}">
                                    Buka undangan
                                    <span class="sr-only">(tab baru)</span>
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5m0-5l-8 8M10 5H6a1 1 0 00-1 1v12a1 1 0 001 1h12a1 1 0 001-1v-4"/></svg>
                                </a>
                                <a href="{{ route('invitation.download', $undanganWisuda->magic_link_token) }}" class="{{ $tombolKedua }}">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Unduh PDF
                                </a>
                            </div>
                        </div>

                        <h3 class="mt-6 text-sm font-semibold">Yang perlu Anda ketahui</h3>
                        <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm leading-relaxed text-ink-muted">
                            <li>Undangan memuat QR Code untuk Anda dan pendamping. QR Code itu dipindai panitia saat masuk dan saat mengambil konsumsi.</li>
                            <li>Bagikan undangan kepada keluarga yang menjadi pendamping Anda saja. Siapa pun yang memegang tautannya bisa membuka QR Code tersebut.</li>
                            <li>Simpan PDF di ponsel atau cetak, supaya tetap bisa ditunjukkan walau sinyal di lokasi lemah.</li>
                        </ul>
                    @else
                        <div class="mt-5 rounded-xl border border-dashed border-gray-300 px-5 py-10 text-center">
                            <svg class="mx-auto h-10 w-10 text-gray-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $menu['undangan'][1] }}"/></svg>
                            <h3 class="mt-3 font-semibold">Undangan belum tersedia</h3>
                            <p class="mx-auto mt-1 max-w-md text-sm leading-relaxed text-ink-muted">
                                Panitia sedang menyiapkan undangan{{ $acara ? ' untuk '.$acara->name : '' }}. Begitu siap, undangan dan QR Code muncul di sini. Ada pertanyaan? Hubungi panitia di
                                <a href="mailto:{{ config('kampus.email') }}" class="font-semibold text-accent-strong underline underline-offset-4 hover:text-ink">{{ config('kampus.email') }}</a>.
                            </p>
                        </div>
                    @endif
                @endif

                @if ($activeMenu === 'buku-wisuda')
                    <h2 class="{{ $judulBagian }}">Buku wisuda</h2>

                    @if ($bukuWisuda)
                        <div class="mt-5 rounded-xl border border-line bg-surface p-5">
                            <p class="font-semibold">{{ $bukuWisuda->graduationEvent->name }}</p>
                            <p class="mt-0.5 break-all text-sm text-ink-muted">
                                {{ $bukuWisuda->filename }} <span aria-hidden="true">·</span> {{ $bukuWisuda->getHumanFileSize() }}
                            </p>
                            <div class="mt-5 flex flex-col gap-3 sm:flex-row">
                                <a href="{{ route('buku-wisuda.viewer', ['slug' => $bukuWisuda->slug]) }}" target="_blank" rel="noopener" class="{{ $tombolUtama }}">
                                    Baca buku wisuda
                                    <span class="sr-only">(tab baru)</span>
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5m0-5l-8 8M10 5H6a1 1 0 00-1 1v12a1 1 0 001 1h12a1 1 0 001-1v-4"/></svg>
                                </a>
                                <a href="{{ route('buku-wisuda.download', ['slug' => $bukuWisuda->slug]) }}" class="{{ $tombolKedua }}">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Unduh PDF
                                </a>
                            </div>
                        </div>
                        <p class="mt-4 text-sm leading-relaxed text-ink-muted">
                            Buku dibuka seperti buku sungguhan, lengkap dengan tombol halaman dan zoom. Pilih “Unduh PDF” untuk menyimpannya di perangkat Anda.
                        </p>
                    @else
                        <div class="mt-5 rounded-xl border border-dashed border-gray-300 px-5 py-10 text-center">
                            <svg class="mx-auto h-10 w-10 text-gray-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $menu['buku-wisuda'][1] }}"/></svg>
                            <h3 class="mt-3 font-semibold">Buku wisuda belum terbit</h3>
                            <p class="mx-auto mt-1 max-w-md text-sm leading-relaxed text-ink-muted">
                                Buku wisuda biasanya terbit menjelang hari wisuda. Begitu panitia mengunggahnya, Anda bisa membaca dan mengunduhnya di sini.
                            </p>
                        </div>
                    @endif
                @endif

                @if ($activeMenu === 'keamanan')
                    <h2 class="{{ $judulBagian }}">Keamanan akun</h2>

                    @if ($masukLewatSso)
                        <p class="mt-4 max-w-prose text-sm leading-relaxed text-ink-muted">
                            Anda masuk lewat SSO USB YPKP, jadi password yang dipakai adalah password akun SSO kampus. Ubah password itu melalui portal SSO kampus.
                        </p>
                    @else
                        <div class="mt-5 rounded-xl border border-line bg-surface p-5">
                            <h3 class="font-semibold">Password E-Wisuda</h3>
                            <p class="mt-1 text-sm leading-relaxed text-ink-muted">Ganti password bila Anda merasa orang lain mengetahuinya.</p>
                            <a href="{{ route('student.change-password') }}" class="mt-4 {{ $tombolKedua }}">Ubah password</a>
                        </div>
                    @endif

                    <h3 class="mt-6 text-sm font-semibold">Tips menjaga akun</h3>
                    <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm leading-relaxed text-ink-muted">
                        <li>Pakai password minimal 8 karakter yang menggabungkan huruf, angka, dan simbol.</li>
                        <li>Jangan berikan password kepada siapa pun, termasuk panitia.</li>
                        <li>Pakai password berbeda untuk setiap akun.</li>
                        <li>Pilih “Keluar” setelah selesai, terutama di komputer bersama.</li>
                    </ul>
                @endif
            </section>
        </div>
    </main>

    <footer class="mx-auto max-w-6xl px-4 pb-8 text-xs text-ink-muted sm:px-6 lg:px-8">
        &copy; {{ date('Y') }} {{ config('kampus.nama') }}
    </footer>
</div>
