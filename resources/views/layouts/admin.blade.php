@php
    // Menu panel admin, dikelompokkan menurut pekerjaan. Ditulis sekali, dipakai di sidebar dan menu HP.
    $menuAdmin = [
        [null, [
            ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
        ]],
        ['Persiapan', [
            ['admin.graduation-events.index', 'admin.graduation-events.*', 'Acara Wisuda', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['admin.mahasiswa.index', 'admin.mahasiswa.*', 'Wisudawan', 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
            ['admin.siakad-sync.index', 'admin.siakad-sync.*', 'Sinkron SIAKAD', 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
            ['admin.graduation-tickets.index', 'admin.graduation-tickets.*', 'Tiket Wisuda', 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z'],
            ['admin.tamu-undangan.index', 'admin.tamu-undangan.*', 'Tamu Undangan', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
            ['admin.panitia.index', 'admin.panitia.*', 'Panitia', 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 100-8 4 4 0 000 8zm6-2a3 3 0 100-6M5 11a3 3 0 110-6'],
        ]],
        ['Konten publik', [
            ['admin.buku-wisuda.index', 'admin.buku-wisuda.*', 'Buku Wisuda', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
            ['admin.layout-wisuda.index', 'admin.layout-wisuda.*', 'Layout Wisuda', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        ]],
        ['Kado kebermanfaatan', [
            ['admin.donasi.index', 'admin.donasi.*', 'Donasi Masuk', 'M20 12v8a2 2 0 01-2 2H6a2 2 0 01-2-2v-8M2 7h20v5H2zM12 22V7m0 0H7.5a2.5 2.5 0 112.5-2.5C10 6 12 7 12 7zm0 0h4.5A2.5 2.5 0 1014 4.5C14 6 12 7 12 7z'],
            ['admin.program-donasi.index', 'admin.program-donasi.*', 'Program & Rekening', 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
        ]],
        ['Hari-H', [
            ['scanner', 'scanner', 'Scan Absensi', 'M4 7V5a1 1 0 011-1h2m10 0h2a1 1 0 011 1v2m0 10v2a1 1 0 01-1 1h-2M7 20H5a1 1 0 01-1-1v-2M7 12h10', true],
            ['scanner.manual', 'scanner.manual', 'Absen Manual', 'M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15zM7.5 10.5l2 2 3.5-3.5', true],
            ['admin.attendance.index', 'admin.attendance.*', 'Kehadiran', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['admin.konsumsi.index', 'admin.konsumsi.*', 'Konsumsi', 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z'],
            ['admin.laporan.index', 'admin.laporan.*', 'Laporan Acara', 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        ]],
        ['Sistem', [
            ['admin.users.index', 'admin.users.*', 'Pengguna', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
            ['admin.activity-logs.index', 'admin.activity-logs.*', 'Log Aktivitas', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ]],
    ];
    $pengguna = auth()->user();
    $namaPeran = ['admin' => 'Admin', 'scanner' => 'Petugas scanner'][$pengguna->role] ?? ucfirst($pengguna->role);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Admin') - E-Wisuda</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="bg-gray-50 font-sans text-gray-900 antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:font-semibold focus:text-primary-700 focus:shadow">Lewati ke konten</a>

    <div class="min-h-screen lg:flex">
        {{-- Sidebar mulai tablet mendatar (>= 1024px), sedikit lebih ramping sampai layar 1280px; tablet tegak dan HP memakai bilah atas --}}
        <aside class="hidden border-r border-gray-200 bg-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-56 lg:shrink-0 lg:flex-col xl:w-64">
            <div class="flex h-16 shrink-0 items-center border-b border-gray-200 px-5">
                <a href="{{ route('admin.dashboard') }}">
                    <img src="{{ asset('logo-ewisuda.png') }}" alt="E-Wisuda, ke dashboard" class="h-11 w-auto">
                </a>
            </div>
            <nav aria-label="Menu admin" class="flex-1 overflow-y-auto overscroll-contain px-3 py-4">
                @include('layouts.partials.menu-admin', ['menuAdmin' => $menuAdmin])
            </nav>
            <div class="shrink-0 border-t border-gray-200 px-5 py-4">
                @include('layouts.partials.akun-admin', ['pengguna' => $pengguna, 'namaPeran' => $namaPeran])
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Bilah atas layar sempit: menu dibuka lewat <details>, tanpa JavaScript --}}
            <div class="relative z-30 flex h-14 items-center justify-between border-b border-gray-200 bg-white px-4 sm:px-6 lg:hidden">
                <a href="{{ route('admin.dashboard') }}">
                    <img src="{{ asset('logo-ewisuda.png') }}" alt="E-Wisuda, ke dashboard" class="h-9 w-auto">
                </a>
                <details class="group">
                    <summary class="flex h-10 cursor-pointer list-none items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-semibold text-gray-800 [&::-webkit-details-marker]:hidden">
                        <svg class="h-5 w-5 group-open:hidden" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                        <svg class="hidden h-5 w-5 group-open:block" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                        Menu
                    </summary>
                    <div class="absolute inset-x-0 top-14 max-h-[calc(100dvh-3.5rem)] overflow-y-auto overscroll-contain border-b border-gray-200 bg-white shadow-lg sm:left-auto sm:right-4 sm:w-80 sm:rounded-b-xl sm:border-x">
                        <nav aria-label="Menu admin" class="px-3 py-3">
                            @include('layouts.partials.menu-admin', ['menuAdmin' => $menuAdmin])
                        </nav>
                        <div class="border-t border-gray-200 px-5 py-4">
                            @include('layouts.partials.akun-admin', ['pengguna' => $pengguna, 'namaPeran' => $namaPeran])
                        </div>
                    </div>
                </details>
            </div>

            <main id="konten" tabindex="-1" class="flex-1 p-4 focus:outline-none sm:p-6 xl:p-8">
                @if(session('success'))
                    <div role="status" class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4">
                        <p class="text-sm text-green-800">{{ session('success') }}</p>
                    </div>
                @endif

                @if(session('warning'))
                    <div role="status" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <p class="text-sm text-amber-900">{{ session('warning') }}</p>
                    </div>
                @endif

                @if(session('error'))
                    <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4">
                        <p class="text-sm text-red-800">{{ session('error') }}</p>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
