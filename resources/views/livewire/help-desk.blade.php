@php
    $tombolUtama = 'inline-flex h-12 items-center justify-center rounded-md bg-accent px-6 text-base font-semibold text-white transition-colors duration-150 hover:bg-accent-strong';
@endphp

<main>
    <section class="border-b border-line bg-surface pt-16 lg:pt-20">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-14 lg:px-8 lg:py-16">
            <p class="text-sm font-semibold uppercase tracking-[0.05em] text-accent-strong">Layout wisuda</p>
            <h1 class="mt-3 max-w-3xl text-balance font-serif text-4xl font-semibold leading-[1.1] tracking-[-0.01em] text-ink sm:text-5xl">
                {{ $layout?->title ?? ($acara ? 'Layout '.$acara->name : 'Layout wisuda') }}
            </h1>
            <p class="mt-5 max-w-2xl text-pretty text-lg leading-relaxed text-ink-muted">
                @if ($acara)
                    Denah dan panduan pelaksanaan {{ $acara->name }},
                    {{ $acara->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }} di {{ $acara->location_name }}.
                @else
                    Denah dan panduan pelaksanaan wisuda diumumkan bersama jadwal acara berikutnya.
                @endif
            </p>
            @if ($layout)
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ $layout->url }}" download class="{{ $tombolUtama }}">Unduh {{ $layout->isGambar() ? 'gambar' : 'PDF' }}<span class="sr-only"> {{ $layout->title }}</span></a>
                    @if (app(\App\Services\DenahKursi::class)->ada($acara))
                        <a href="{{ route('layout-wisuda.3d') }}" class="inline-flex h-12 items-center justify-center rounded-md border border-ink/25 bg-white px-6 text-base font-semibold text-ink transition-colors duration-150 hover:bg-surface">Lihat denah 3D</a>
                    @endif
                </div>
            @endif
        </div>
    </section>

    @if ($layout?->isGambar())
        <section aria-label="Gambar layout" class="bg-white">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <a href="{{ $layout->url }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg border border-line bg-surface">
                    <img src="{{ $layout->url }}" alt="{{ $layout->title }}" decoding="async" class="block w-full">
                    <span class="sr-only">Buka gambar ukuran penuh</span>
                </a>
                <p class="mt-4 text-center text-sm text-ink-muted">Klik gambar untuk membuka ukuran penuh, lalu perbesar untuk melihat detail kursi.</p>
            </div>
        </section>
    @elseif ($layout)
        <section aria-label="Pratinjau layout" class="bg-white">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div id="flipbook-container" style="height: max(560px, calc(100vh - 4rem))" class="flex w-full items-center justify-center overflow-hidden rounded-lg border border-line bg-surface">
                    <p class="text-ink-muted">Memuat layout…</p>
                </div>
                <p class="mt-4 text-center text-sm text-ink-muted">Geser atau klik tepi halaman untuk berpindah halaman. Gunakan tombol zoom untuk memperbesar.</p>
            </div>
        </section>
    @else
        <section class="bg-white">
            <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                <h2 class="font-serif text-2xl font-semibold text-ink">Layout belum tersedia</h2>
                <p class="mt-2 max-w-xl leading-relaxed text-ink-muted">
                    {{ $acara ? 'Layout untuk '.$acara->name.' belum diunggah panitia. Silakan cek kembali menjelang hari acara.' : 'Layout akan diunggah panitia setelah jadwal wisuda berikutnya ditetapkan.' }}
                </p>
            </div>
        </section>
    @endif
</main>

@if ($layout && ! $layout->isGambar())
@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/dflip/css/dflip.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/dflip/css/themify-icons.min.css') }}">
@endpush

@push('scripts')
<script>
    window.PDFJS = window.PDFJS || {};
    window.PDFJS.workerSrc = "{{ asset('vendor/dflip/js/libs/pdf.worker.min.js') }}";
</script>
<script src="{{ asset('vendor/dflip/js/libs/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/dflip/js/libs/pdf.min.js') }}"></script>
<script src="{{ asset('vendor/dflip/js/libs/three.min.js') }}"></script>
<script src="{{ asset('vendor/dflip/js/libs/mockup.min.js') }}"></script>
<script src="{{ asset('vendor/dflip/js/dflip.min.js') }}"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            initializeFlipbook();
        }, 1500);
    });

    function initializeFlipbook() {
        const pdfUrl = @json($layout?->url);
        const container = document.getElementById('flipbook-container');
        
        if (!container) {
            console.error('Container not found');
            return;
        }

        if (typeof $ === 'undefined' || !$.fn.flipBook) {
            console.error('jQuery or flipBook plugin not loaded');
            container.innerHTML = '<p class="text-red-500 p-6 text-center">Error: Required libraries not loaded. Please refresh the page.</p>';
            return;
        }

        container.innerHTML = '';

        try {
            $(container).flipBook(pdfUrl, {
                height: Math.max(560, window.innerHeight - 64),
                width: '100%',
                duration: 800,
                mode: 'html5',
                shading: 0.5,
                pageMode: DFLIP.PAGE_MODE.SINGLE,
                singlePageMode: DFLIP.SINGLE_PAGE_MODE.ZOOM,
                controlsPosition: 'bottom'
            });
        } catch (error) {
            console.error('Error initializing flipbook:', error);
            container.innerHTML = '<p class="text-red-500 p-6 text-center">Error initializing flipbook: ' + error.message + '</p>';
        }
    }
</script>
@endpush
@endif
