@extends('layouts.admin')

@section('title', 'Donasi Masuk')

@php
    use App\Models\Donasi;
    $warnaStatus = [
        Donasi::MENUNGGU => 'bg-amber-100 text-amber-900',
        Donasi::DITERIMA => 'bg-green-100 text-green-800',
        Donasi::DITOLAK => 'bg-red-100 text-red-800',
    ];
    $tab = ['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak', 'semua' => 'Semua'];
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Donasi Masuk</h1>
                <p class="mt-1 text-sm text-gray-600">Cocokkan nominal dan bukti transfer dengan mutasi rekening, lalu terima atau tolak.</p>
            </div>
            <a href="{{ route('admin.program-donasi.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-50">Program &amp; rekening</a>
        </div>

        @unless ($dibuka)
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Ajakan donasi belum tampil di beranda. Lengkapi rekening dan aktifkan di halaman <a href="{{ route('admin.program-donasi.index') }}" class="font-semibold underline">Program &amp; rekening</a>.
            </div>
        @endunless

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-600">Menunggu verifikasi</p>
                <p class="text-2xl font-bold tabular-nums text-amber-800">{{ (int) ($perStatus[Donasi::MENUNGGU]->jumlah ?? 0) }}</p>
                <p class="text-sm tabular-nums text-gray-600">{{ Donasi::rupiah((int) ($perStatus[Donasi::MENUNGGU]->nominal ?? 0)) }}</p>
            </div>
            <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-600">Terkumpul (diterima)</p>
                <p class="text-2xl font-bold tabular-nums text-green-800">{{ Donasi::rupiah((int) ($perStatus[Donasi::DITERIMA]->nominal ?? 0)) }}</p>
                <p class="text-sm tabular-nums text-gray-600">{{ (int) ($perStatus[Donasi::DITERIMA]->jumlah ?? 0) }} donatur</p>
            </div>
            <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-600">Ditolak</p>
                <p class="text-2xl font-bold tabular-nums text-gray-900">{{ (int) ($perStatus[Donasi::DITOLAK]->jumlah ?? 0) }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm sm:p-6">
            <nav aria-label="Status donasi" class="flex flex-wrap gap-2">
                @foreach ($tab as $kunci => $label)
                    <a href="{{ route('admin.donasi.index', ['status' => $kunci] + request()->only(['program', 'cari'])) }}"
                       @if ($status === $kunci) aria-current="page" @endif
                       class="rounded-full px-4 py-1.5 text-sm font-semibold {{ $status === $kunci ? 'bg-primary-700 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
            <form method="GET" class="mt-4 flex flex-col gap-4 md:flex-row md:items-end">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="flex-1">
                    <label for="f-cari" class="mb-1 block text-sm font-medium text-gray-700">Cari</label>
                    <input id="f-cari" type="search" name="cari" value="{{ request('cari') }}" placeholder="Nama, kode kado, email, atau nominal"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-primary-500">
                </div>
                <div class="md:w-64">
                    <label for="f-program" class="mb-1 block text-sm font-medium text-gray-700">Program</label>
                    <select id="f-program" name="program" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-primary-500">
                        <option value="">Semua program</option>
                        @foreach ($daftarProgram as $p)
                            <option value="{{ $p->id }}" @selected((int) request('program') === $p->id)>{{ $p->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-gray-700 px-4 py-2 text-white hover:bg-gray-800">Terapkan</button>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
            <div class="relative overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Masuk</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Pengirim</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Program</th>
                            <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Nominal transfer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($donasi as $d)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                    {{ $d->created_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}
                                    <span class="block font-mono text-xs text-gray-500">{{ $d->kode }}</span>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="font-medium text-gray-900">{{ $d->nama }}</span>
                                    @if (! $d->tampilkan_nama)<span class="block text-xs text-gray-500">Minta tampil anonim</span>@endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ $d->program->nama }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-semibold tabular-nums text-gray-900">{{ Donasi::rupiah($d->total) }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $warnaStatus[$d->status] ?? 'bg-gray-100 text-gray-700' }}">{{ $d->statusLabel() }}</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm">
                                    <a href="{{ route('admin.donasi.show', $d) }}" class="font-semibold text-primary-700 hover:text-primary-900">
                                        {{ $d->status === Donasi::MENUNGGU ? 'Periksa' : 'Lihat' }}<span class="sr-only"> donasi {{ $d->kode }}</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                    @if ($status === Donasi::MENUNGGU)
                                        Tidak ada donasi yang menunggu verifikasi.
                                    @else
                                        Belum ada donasi di daftar ini.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $donasi->links() }}
    </div>
@endsection
