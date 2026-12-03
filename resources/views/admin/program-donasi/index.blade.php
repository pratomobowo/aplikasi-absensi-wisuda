@extends('layouts.admin')

@section('title', 'Program & Rekening Donasi')

@php
    use App\Models\Donasi;
    $kolom = 'mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-primary-500';
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-gray-900">Program &amp; Rekening Donasi</h1>
                <p class="mt-1 text-sm text-gray-600">Program kado kebermanfaatan yang tampil di beranda, beserta rekening tujuan transfer.</p>
            </div>
            <a href="{{ route('admin.program-donasi.create') }}" class="rounded-lg bg-primary-600 px-4 py-2 text-white hover:bg-primary-700">+ Tambah program</a>
        </div>

        {{-- Rekening dan saklar tampil --}}
        <form method="POST" action="{{ route('admin.program-donasi.pengaturan') }}" class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-gray-900">Rekening tujuan dan tampilan</h2>
                @if ($dibuka && $adaProgramTampil)
                    <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-sm font-medium text-green-800">Tampil di beranda</span>
                @else
                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-sm font-medium text-gray-700">Tidak tampil di beranda</span>
                @endif
            </div>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <div>
                    <label for="f-bank" class="block text-sm font-medium text-gray-700">Nama bank</label>
                    <input id="f-bank" type="text" name="donasi_bank" maxlength="60" placeholder="Misalnya: Bank BJB"
                           value="{{ old('donasi_bank', $pengaturan['donasi_bank']) }}" class="{{ $kolom }}"
                           @error('donasi_bank') aria-invalid="true" aria-describedby="galat-bank" @enderror>
                    @error('donasi_bank') <p id="galat-bank" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="f-rekening" class="block text-sm font-medium text-gray-700">Nomor rekening</label>
                    <input id="f-rekening" type="text" name="donasi_rekening" maxlength="40" inputmode="numeric"
                           value="{{ old('donasi_rekening', $pengaturan['donasi_rekening']) }}" class="{{ $kolom }} font-mono"
                           @error('donasi_rekening') aria-invalid="true" aria-describedby="galat-rekening" @enderror>
                    @error('donasi_rekening') <p id="galat-rekening" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="f-atas-nama" class="block text-sm font-medium text-gray-700">Atas nama</label>
                    <input id="f-atas-nama" type="text" name="donasi_atas_nama" maxlength="100"
                           value="{{ old('donasi_atas_nama', $pengaturan['donasi_atas_nama']) }}" class="{{ $kolom }}"
                           @error('donasi_atas_nama') aria-invalid="true" aria-describedby="galat-atas-nama" @enderror>
                    @error('donasi_atas_nama') <p id="galat-atas-nama" class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <label class="mt-5 flex items-start gap-3">
                <input type="hidden" name="donasi_aktif" value="0">
                <input type="checkbox" name="donasi_aktif" value="1" @checked(old('donasi_aktif', $pengaturan['donasi_aktif']) === '1')
                       class="mt-0.5 h-5 w-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                <span class="text-sm text-gray-800">
                    <span class="font-semibold">Tampilkan ajakan kado kebermanfaatan di beranda</span>
                    <span class="block text-gray-600">Section tampil bila rekening lengkap dan ada program aktif yang punya paket aktif.</span>
                </span>
            </label>
            <button type="submit" class="mt-5 rounded-lg bg-primary-600 px-4 py-2 font-semibold text-white hover:bg-primary-700">Simpan pengaturan</button>
        </form>

        {{-- Daftar program --}}
        <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
            <div class="relative overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Urutan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Program</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Paket</th>
                            <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Terkumpul</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($daftarProgram as $p)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm tabular-nums text-gray-600">{{ $p->urutan }}</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="block text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $p->kategori }}</span>
                                    <span class="font-medium text-gray-900">{{ $p->nama }}</span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ $p->paket_aktif_count }} aktif<span class="text-gray-500"> dari {{ $p->paket_count }}</span></td>
                                <td class="whitespace-nowrap px-6 py-4 text-right text-sm tabular-nums">
                                    <span class="font-semibold text-gray-900">{{ Donasi::rupiah((int) ($terkumpul[$p->id]->nominal ?? 0)) }}</span>
                                    <span class="block text-xs text-gray-500">{{ (int) ($terkumpul[$p->id]->jumlah ?? 0) }} donasi diterima</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm">
                                    @if ($p->aktif && $p->paket_aktif_count > 0)
                                        <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Aktif</span>
                                    @elseif ($p->aktif)
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-900">Belum ada paket aktif</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm">
                                    <a href="{{ route('admin.program-donasi.edit', $p) }}" class="font-semibold text-primary-700 hover:text-primary-900">Ubah<span class="sr-only"> {{ $p->nama }}</span></a>
                                    @if ($p->donasi_count === 0)
                                        <form method="POST" action="{{ route('admin.program-donasi.destroy', $p) }}" class="ml-3 inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800" onclick="return confirm('Hapus program {{ addslashes($p->nama) }} beserta paketnya?')">Hapus<span class="sr-only"> {{ $p->nama }}</span></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                    Belum ada program. <a href="{{ route('admin.program-donasi.create') }}" class="font-semibold text-primary-700 underline">Tambah program pertama</a>, misalnya beasiswa atau penanaman pohon.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
