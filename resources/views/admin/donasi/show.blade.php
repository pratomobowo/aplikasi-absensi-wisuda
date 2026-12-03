@extends('layouts.admin')

@section('title', 'Donasi '.$donasi->kode)

@php
    use App\Models\Donasi;
    $warnaStatus = [
        Donasi::MENUNGGU => 'bg-amber-100 text-amber-900',
        Donasi::DITERIMA => 'bg-green-100 text-green-800',
        Donasi::DITOLAK => 'bg-red-100 text-red-800',
    ];
    $urlBukti = route('admin.donasi.bukti', $donasi);
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.donasi.index') }}" class="text-sm font-semibold text-primary-700 hover:text-primary-900">← Donasi masuk</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Donasi <span class="font-mono">{{ $donasi->kode }}</span></h1>
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-sm font-medium {{ $warnaStatus[$donasi->status] ?? '' }}">{{ $donasi->statusLabel() }}</span>
            </div>
            <p class="mt-1 text-sm text-gray-600">Masuk {{ $donasi->created_at->locale('id')->isoFormat('dddd, D MMMM YYYY, HH.mm') }} WIB</p>
        </div>

        <div class="grid gap-6 lg:grid-cols-5">
            <div class="space-y-6 lg:col-span-3">
                {{-- Nominal --}}
                <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-gray-900">Nominal yang harus masuk</h2>
                    <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-gray-900">{{ Donasi::rupiah($donasi->total) }}</p>
                    <p class="mt-1 text-sm text-gray-600">Cari transfer dengan tiga angka terakhir <span class="font-semibold tabular-nums text-gray-900">{{ str_pad((string) $donasi->kode_unik, 3, '0', STR_PAD_LEFT) }}</span> di mutasi rekening.</p>

                    <table class="mt-5 w-full text-sm">
                        <caption class="sr-only">Rincian paket</caption>
                        <thead class="border-b border-gray-200 text-left text-xs uppercase text-gray-500">
                            <tr><th class="py-2 font-medium">Paket · {{ $donasi->program->nama }}</th><th class="py-2 text-right font-medium">Jumlah</th><th class="py-2 text-right font-medium">Subtotal</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($donasi->item as $item)
                                <tr>
                                    <td class="py-2 text-gray-900">{{ $item->nama_paket }} <span class="text-gray-500">@ {{ Donasi::rupiah($item->harga) }}</span></td>
                                    <td class="py-2 text-right tabular-nums">{{ $item->jumlah }}</td>
                                    <td class="py-2 text-right tabular-nums">{{ Donasi::rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                            <tr class="text-gray-600"><td class="py-2" colspan="2">Kode unik</td><td class="py-2 text-right tabular-nums">{{ $donasi->kode_unik }}</td></tr>
                        </tbody>
                        <tfoot class="border-t border-gray-200 font-semibold">
                            <tr><td class="py-2" colspan="2">Total</td><td class="py-2 text-right tabular-nums">{{ Donasi::rupiah($donasi->total) }}</td></tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Bukti transfer --}}
                <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-gray-900">Bukti transfer</h2>
                        <a href="{{ $urlBukti }}" target="_blank" rel="noopener" class="text-sm font-semibold text-primary-700 hover:text-primary-900">Buka ukuran penuh<span class="sr-only"> (tab baru)</span></a>
                    </div>
                    @if ($buktiGambar)
                        <a href="{{ $urlBukti }}" target="_blank" rel="noopener" class="mt-4 block">
                            <img src="{{ $urlBukti }}" alt="Bukti transfer donasi {{ $donasi->kode }}" class="max-h-[32rem] w-auto rounded-lg outline-1 -outline-offset-1 outline-black/10">
                        </a>
                    @else
                        <p class="mt-3 text-sm text-gray-600">Bukti berupa PDF. Buka lewat tautan di atas.</p>
                    @endif
                </div>
            </div>

            <div class="space-y-6 lg:col-span-2">
                {{-- Verifikasi --}}
                <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-gray-900">Verifikasi</h2>
                    @if ($donasi->status !== Donasi::MENUNGGU)
                        <p class="mt-2 text-sm text-gray-700">
                            {{ $donasi->statusLabel() }} oleh {{ $donasi->verifikator?->name ?? 'admin' }}
                            pada {{ $donasi->diverifikasi_at?->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}.
                        </p>
                        @if ($donasi->catatan_admin)
                            <p class="mt-2 rounded-lg bg-gray-50 p-3 text-sm text-gray-700">Catatan: {{ $donasi->catatan_admin }}</p>
                        @endif
                        <form method="POST" action="{{ route('admin.donasi.status', $donasi) }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="status" value="{{ Donasi::MENUNGGU }}">
                            <button type="submit" class="text-sm font-semibold text-gray-700 underline hover:text-gray-900"
                                    onclick="return confirm('Kembalikan donasi {{ $donasi->kode }} ke antrean verifikasi?')">Kembalikan ke antrean verifikasi</button>
                        </form>
                    @else
                        <p class="mt-2 text-sm text-gray-600">Terima bila transfer {{ Donasi::rupiah($donasi->total) }} sudah masuk ke rekening.</p>
                        <form method="POST" action="{{ route('admin.donasi.status', $donasi) }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="status" value="{{ Donasi::DITERIMA }}">
                            <button type="submit" class="w-full rounded-lg bg-green-700 px-4 py-2.5 font-semibold text-white hover:bg-green-800">Terima donasi</button>
                        </form>

                        <form method="POST" action="{{ route('admin.donasi.status', $donasi) }}" class="mt-6 border-t border-gray-200 pt-5">
                            @csrf
                            <input type="hidden" name="status" value="{{ Donasi::DITOLAK }}">
                            <label for="f-catatan" class="block text-sm font-medium text-gray-700">Alasan penolakan</label>
                            <input id="f-catatan" type="text" name="catatan_admin" maxlength="255" value="{{ old('catatan_admin') }}" placeholder="Misalnya: transfer tidak ditemukan di mutasi"
                                   class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-primary-500"
                                   @error('catatan_admin') aria-invalid="true" aria-describedby="galat-catatan" @enderror>
                            @error('catatan_admin') <p id="galat-catatan" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            <button type="submit" class="mt-3 w-full rounded-lg border border-red-300 px-4 py-2.5 font-semibold text-red-700 hover:bg-red-50"
                                    onclick="return confirm('Tolak donasi {{ $donasi->kode }}?')">Tolak donasi</button>
                        </form>
                    @endif
                </div>

                {{-- Pengirim --}}
                <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-gray-900">Pengirim</h2>
                    <dl class="mt-3 space-y-3 text-sm">
                        <div><dt class="text-gray-500">Nama</dt><dd class="font-medium text-gray-900">{{ $donasi->nama }}</dd></div>
                        <div><dt class="text-gray-500">Tampil di beranda sebagai</dt><dd class="text-gray-900">{{ $donasi->namaTampil() }}</dd></div>
                        <div><dt class="text-gray-500">Email</dt><dd class="break-all text-gray-900">
                            @if ($donasi->email)<a href="mailto:{{ $donasi->email }}" class="text-primary-700 hover:underline">{{ $donasi->email }}</a>@else - @endif
                        </dd></div>
                        <div><dt class="text-gray-500">WhatsApp</dt><dd class="text-gray-900">
                            @if ($donasi->no_hp)
                                <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $donasi->no_hp)) }}" target="_blank" rel="noopener" class="text-primary-700 hover:underline">{{ $donasi->no_hp }}<span class="sr-only"> (WhatsApp, tab baru)</span></a>
                            @else - @endif
                        </dd></div>
                        @if ($donasi->acara)
                            <div><dt class="text-gray-500">Acara</dt><dd class="text-gray-900">{{ $donasi->acara->name }}</dd></div>
                        @endif
                    </dl>
                </div>

                @if ($donasi->ucapan)
                    <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-semibold text-gray-900">Ucapan</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-800">{{ $donasi->ucapan }}</p>
                        <p class="mt-3 text-sm text-gray-600">
                            @if (! $donasi->ucapan_tampil)
                                Disembunyikan dari beranda.
                            @elseif ($donasi->status === Donasi::DITERIMA)
                                Tampil di beranda.
                            @else
                                Tampil di beranda setelah donasi diterima.
                            @endif
                        </p>
                        <form method="POST" action="{{ route('admin.donasi.ucapan', $donasi) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="text-sm font-semibold text-primary-700 underline hover:text-primary-900">
                                {{ $donasi->ucapan_tampil ? 'Sembunyikan ucapan' : 'Tampilkan ucapan' }}
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
