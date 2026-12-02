<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'E-Wisuda Universitas Sangga Buana YPKP')</title>
    <meta name="description" content="Portal wisuda Universitas Sangga Buana YPKP: jadwal dan tempat acara, daftar wisudawan, alur acara, buku wisuda, dan undangan wisudawan.">
    <meta name="author" content="Universitas Sangga Buana YPKP">

    <meta property="og:type" content="website">
    <meta property="og:title" content="E-Wisuda Universitas Sangga Buana YPKP">
    <meta property="og:description" content="Jadwal dan tempat acara, daftar wisudawan, alur acara, buku wisuda, dan undangan wisudawan.">

    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="E-Wisuda Universitas Sangga Buana YPKP">
    <meta name="twitter:description" content="Jadwal dan tempat acara, daftar wisudawan, alur acara, buku wisuda, dan undangan wisudawan.">

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
        /* Navbar menempel di atas: tautan jangkar dan elemen berfokus tidak boleh mendarat di baliknya. */
        html { scroll-padding-top: 5.5rem; }
    </style>

    @stack('styles')
</head>
<body class="@yield('body_class', 'bg-gray-50') font-sans text-ink antialiased"
      x-data="{
          mobileMenuOpen: false,
          bukaMenu() { this.mobileMenuOpen = true; this.$nextTick(() => this.$refs.tombolTutup.focus()) },
          tutupMenu() { if (! this.mobileMenuOpen) return; this.mobileMenuOpen = false; this.$nextTick(() => this.$refs.tombolBuka.focus()) },
      }"
      :class="{ 'overflow-hidden': mobileMenuOpen }"
      @keydown.escape.window="tutupMenu()">
    {{-- Saat menu mobile terbuka, seluruh halaman di belakangnya tidak bisa difokus. --}}
    <div x-effect="$el.inert = mobileMenuOpen">
        <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-ink focus:shadow-lg">
            Lewati ke konten
        </a>

        <header id="navbar" class="fixed inset-x-0 top-0 z-40 border-b border-line bg-white">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:h-20 lg:px-8">
                {{-- Margin negatif mengimbangi ruang kosong di dalam berkas logo supaya tepinya sejajar dengan konten. --}}
                <a href="{{ url('/') }}" class="-ml-4 shrink-0 lg:-ml-5">
                    <img src="{{ asset('logo-ewisuda.png') }}" alt="Beranda E-Wisuda Universitas Sangga Buana YPKP" width="2172" height="724" class="h-14 w-auto lg:h-16">
                </a>

                <nav aria-label="Utama" class="hidden h-full items-stretch gap-1 lg:flex">
                    <x-nav-link href="{{ url('/') }}" :active="request()->is('/')">Beranda</x-nav-link>
                    <x-nav-link href="{{ url('/data-wisudawan') }}">Data Wisudawan</x-nav-link>
                    <x-nav-link href="{{ url('/alur-wisuda') }}">Alur Wisuda</x-nav-link>
                    <x-nav-link href="{{ url('/buku-wisuda') }}">Buku Wisuda</x-nav-link>
                    <x-nav-link href="{{ url('/help-desk') }}">Layout Wisuda</x-nav-link>
                </nav>

                <div class="hidden lg:block">
                    @auth('mahasiswa')
                        <a href="{{ route('student.dashboard') }}" class="inline-flex h-10 items-center rounded-md border border-ink/25 px-4 text-sm font-semibold text-ink transition-colors duration-150 hover:bg-surface">Dashboard saya</a>
                    @elseauth
                        <a href="{{ auth()->user()->urlPanel() }}" class="inline-flex h-10 items-center rounded-md border border-ink/25 px-4 text-sm font-semibold text-ink transition-colors duration-150 hover:bg-surface">{{ auth()->user()->namaPanel() }}</a>
                    @else
                        <a href="{{ url('/student/login') }}" class="inline-flex h-10 items-center rounded-md border border-ink/25 px-4 text-sm font-semibold text-ink transition-colors duration-150 hover:bg-surface">Masuk</a>
                    @endauth
                </div>

                <button x-ref="tombolBuka" type="button" @click="bukaMenu()"
                        aria-label="Buka menu" aria-controls="menu-mobile" :aria-expanded="mobileMenuOpen.toString()"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-md border border-ink/25 text-ink transition-colors duration-150 hover:bg-surface lg:hidden">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
            </div>
        </header>

        <div id="konten" tabindex="-1" class="focus:outline-none">
            @hasSection('content')
                @yield('content')
            @else
                {{ $slot ?? '' }}
            @endif
        </div>

        <footer class="@yield('footer_class', 'mt-16') bg-ink text-line">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-10 md:grid-cols-12">
                    <div class="md:col-span-5">
                        <img src="{{ asset('logo-ewisuda-putih.png') }}" alt="E-Wisuda Universitas Sangga Buana YPKP" width="2172" height="724" loading="lazy" class="-ml-5 h-16 w-auto">
                        <p class="mt-3 max-w-sm text-sm leading-relaxed">
                            Jl. PH.H. Mustofa No.68, Cikutra, Kec. Cibeunying Kidul, Kota Bandung, Jawa Barat 40124
                        </p>
                    </div>

                    <nav aria-label="Halaman" class="md:col-span-3">
                        <h2 class="text-sm font-semibold text-white">Halaman</h2>
                        <ul class="mt-3 text-sm">
                            <li><a href="{{ url('/') }}" class="inline-block py-1.5 underline-offset-4 transition-colors duration-150 hover:text-white hover:underline">Beranda</a></li>
                            <li><a href="{{ url('/data-wisudawan') }}" class="inline-block py-1.5 underline-offset-4 transition-colors duration-150 hover:text-white hover:underline">Data Wisudawan</a></li>
                            <li><a href="{{ url('/alur-wisuda') }}" class="inline-block py-1.5 underline-offset-4 transition-colors duration-150 hover:text-white hover:underline">Alur Wisuda</a></li>
                            <li><a href="{{ url('/buku-wisuda') }}" class="inline-block py-1.5 underline-offset-4 transition-colors duration-150 hover:text-white hover:underline">Buku Wisuda</a></li>
                            <li><a href="{{ url('/help-desk') }}" class="inline-block py-1.5 underline-offset-4 transition-colors duration-150 hover:text-white hover:underline">Layout Wisuda</a></li>
                        </ul>
                    </nav>

                    <div class="md:col-span-4">
                        <h2 class="text-sm font-semibold text-white">Kontak</h2>
                        <ul class="mt-3 text-sm">
                            <li><a href="mailto:wisuda@usbypkp.ac.id" class="inline-block py-1.5 underline-offset-4 transition-colors duration-150 hover:text-white hover:underline">wisuda@usbypkp.ac.id</a></li>
                            <li><a href="tel:+62227275489" class="inline-block py-1.5 underline-offset-4 transition-colors duration-150 hover:text-white hover:underline">+62 22 7275489</a></li>
                        </ul>
                    </div>
                </div>

                <p class="mt-10 border-t border-white/15 pt-6 text-sm">&copy; {{ date('Y') }} Universitas Sangga Buana YPKP</p>
            </div>
        </footer>
    </div>

    {{-- Menu mobile --}}
    <div x-show="mobileMenuOpen" x-transition.opacity.duration.150ms @click="tutupMenu()" class="fixed inset-0 z-50 bg-ink/50" style="display: none;" aria-hidden="true"></div>

    <div id="menu-mobile" x-show="mobileMenuOpen" role="dialog" aria-modal="true" aria-label="Menu"
         x-transition:enter="transition-[opacity,translate] duration-300 ease-out motion-reduce:duration-150"
         x-transition:enter-start="opacity-0 motion-safe:translate-x-full"
         x-transition:enter-end="opacity-100 translate-x-0"
         x-transition:leave="transition-[opacity,translate] duration-150 ease-out"
         x-transition:leave-start="opacity-100 translate-x-0"
         x-transition:leave-end="opacity-0 motion-safe:translate-x-full"
         class="fixed inset-y-0 right-0 z-[60] flex w-72 max-w-[85vw] flex-col overflow-y-auto overscroll-contain bg-white shadow-xl"
         style="display: none;">
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-line pl-5 pr-3">
            <p class="text-base font-semibold text-ink">Menu</p>
            <button x-ref="tombolTutup" type="button" @click="tutupMenu()" aria-label="Tutup menu"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-md text-ink-muted transition-colors duration-150 hover:bg-surface hover:text-ink">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav aria-label="Menu mobile" class="flex flex-col gap-1 p-3">
            @foreach ([
                ['/', 'Beranda'],
                ['data-wisudawan', 'Data Wisudawan'],
                ['alur-wisuda', 'Alur Wisuda'],
                ['buku-wisuda', 'Buku Wisuda'],
                ['help-desk', 'Layout Wisuda'],
            ] as [$jalur, $label])
                @php($aktif = request()->is($jalur) || request()->is($jalur.'/*'))
                <a href="{{ url($jalur) }}" @if($aktif) aria-current="page" @endif
                   class="rounded-md px-3 py-3 text-base transition-colors duration-150 hover:bg-surface {{ $aktif ? 'bg-surface font-semibold text-ink' : 'text-ink' }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="mt-auto border-t border-line p-3">
            @auth('mahasiswa')
                <a href="{{ route('student.dashboard') }}" class="flex min-h-12 items-center justify-center rounded-md bg-accent px-4 py-2.5 text-center text-base font-semibold text-white transition-colors duration-150 hover:bg-accent-strong">Dashboard saya</a>
            @elseauth
                <a href="{{ auth()->user()->urlPanel() }}" class="flex min-h-12 items-center justify-center rounded-md bg-accent px-4 py-2.5 text-center text-base font-semibold text-white transition-colors duration-150 hover:bg-accent-strong">{{ auth()->user()->namaPanel() }}</a>
            @else
                <a href="{{ url('/student/login') }}" class="flex min-h-12 items-center justify-center rounded-md bg-accent px-4 py-2.5 text-center text-base font-semibold text-white transition-colors duration-150 hover:bg-accent-strong">Masuk sebagai wisudawan</a>
            @endauth
        </div>
    </div>

    @livewireScripts

    {{-- Alpine dibawa Livewire; ini cadangan bila Livewire tidak memuatnya. --}}
    <script>
        if (typeof window.Alpine === 'undefined') {
            const script = document.createElement('script');
            script.defer = true;
            script.src = 'https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js';
            document.head.appendChild(script);
        }
    </script>

    @stack('scripts')
</body>
</html>
