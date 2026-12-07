@extends('layouts.admin')

@section('title', 'Mengambil Data SIAKAD')

@section('content')
    @php
        $persen = (int) ($status['percentage'] ?? 0);
        $selesai = (int) ($status['selesai'] ?? 0);
        $total = (int) ($status['total'] ?? 0);
    @endphp

    <div class="max-w-xl mx-auto space-y-6">
        <div class="text-center">
            <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Mengambil Data SIAKAD</h1>
            <p class="text-gray-600 mt-2 text-pretty">
                Periode {{ $periode }}. Biasanya selesai dalam 10–30 detik, lalu halaman ini pindah sendiri ke hasil pratinjau.
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 sm:p-8">
            <div class="flex justify-between gap-4 mb-2 text-sm font-medium text-gray-700">
                <span id="pratinjau-pesan" role="status">{{ $status['pesan'] ?? 'Menunggu giliran…' }}</span>
                <span id="pratinjau-waktu" class="tabular-nums text-gray-600">0 detik</span>
            </div>

            <div id="pratinjau-bar-wadah" class="w-full bg-gray-200 rounded-full h-3" role="progressbar"
                 aria-label="Kemajuan pengambilan data" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $persen }}">
                <div id="pratinjau-bar" class="bg-primary-600 h-3 rounded-full motion-safe:transition-[width] motion-safe:duration-300 motion-safe:ease-out" style="width: {{ $persen }}%"></div>
            </div>

            <p id="pratinjau-bagian" class="text-sm text-gray-600 mt-3 tabular-nums">
                {{ $total > 0 ? "{$selesai} dari {$total} bagian data" : 'Menghubungi SIAKAD…' }}
            </p>

            <p id="pratinjau-antrean" class="hidden text-sm text-amber-900 bg-amber-50 border border-amber-200 rounded-lg p-3 mt-4">
                Masih menunggu giliran karena ada proses sinkron lain yang sedang berjalan. Pratinjau dimulai otomatis setelah proses itu selesai.
            </p>

            <p class="text-sm text-gray-500 mt-6 text-pretty">
                Tidak perlu menekan tombol lagi. Bila halaman ini ditutup, pengambilan data tetap berjalan di server.
            </p>
        </div>

        <div class="text-center">
            <a href="{{ route('admin.siakad-sync.index') }}" class="text-sm text-primary-700 hover:text-primary-900">&larr; Kembali ke Sinkron SIAKAD</a>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const url = @json(route('admin.siakad-sync.pratinjau', ['job_id' => $jobId]));
            const mulai = Date.now();
            const el = (id) => document.getElementById(id);
            let antreanSejak = @json(($status['status'] ?? null) === 'queued') ? Date.now() : null;

            setInterval(() => {
                el('pratinjau-waktu').textContent = Math.floor((Date.now() - mulai) / 1000) + ' detik';
            }, 1000);

            function tampilkan(data) {
                const persen = Math.max(0, Math.min(100, data.percentage || 0));
                el('pratinjau-bar').style.width = persen + '%';
                el('pratinjau-bar-wadah').setAttribute('aria-valuenow', persen);
                el('pratinjau-pesan').textContent = data.pesan || 'Mengambil data dari SIAKAD…';
                el('pratinjau-bagian').textContent = data.total > 0
                    ? data.selesai + ' dari ' + data.total + ' bagian data'
                    : 'Menghubungi SIAKAD…';

                if (data.status === 'queued') {
                    antreanSejak = antreanSejak || Date.now();
                } else {
                    antreanSejak = null;
                }

                el('pratinjau-antrean').classList.toggle('hidden', !(antreanSejak && Date.now() - antreanSejak > 8000));
            }

            function cek() {
                fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
                    .then(({ ok, data }) => {
                        if (!ok || data.status === 'done' || data.status === 'failed') {
                            // Server menampilkan hasil pratinjau, atau kembali ke halaman sinkron dengan pesan galatnya.
                            window.location.reload();
                            return;
                        }

                        tampilkan(data);
                        setTimeout(cek, 1000);
                    })
                    .catch(() => setTimeout(cek, 3000));
            }

            setTimeout(cek, 800);
        })();
    </script>
    @endpush
@endsection
