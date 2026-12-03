<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Donasi;
use App\Models\Pengaturan;
use App\Models\ProgramDonasi;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Program dan paket kado kebermanfaatan, rekening tujuan, serta saklar tampil di beranda.
 */
class ProgramDonasiController extends Controller
{
    public function index()
    {
        $terkumpul = Donasi::query()->diterima()
            ->selectRaw('program_donasi_id, SUM(total) as nominal, COUNT(*) as jumlah')
            ->groupBy('program_donasi_id')->get()->keyBy('program_donasi_id');

        return view('admin.program-donasi.index', [
            'daftarProgram' => ProgramDonasi::query()->withCount(['paket', 'paketAktif', 'donasi'])->orderBy('urutan')->orderBy('id')->get(),
            'terkumpul' => $terkumpul,
            'pengaturan' => Pengaturan::ambil(Donasi::PENGATURAN),
            'dibuka' => Donasi::dibuka(),
            'adaProgramTampil' => ProgramDonasi::query()->tampil()->exists(),
        ]);
    }

    public function create()
    {
        return view('admin.program-donasi.form', ['program' => null]);
    }

    public function edit(ProgramDonasi $program)
    {
        return view('admin.program-donasi.form', ['program' => $program]);
    }

    public function destroy(ProgramDonasi $program)
    {
        if ($program->donasi()->exists()) {
            return back()->with('error', 'Program '.$program->nama.' sudah punya donasi, jadi tidak bisa dihapus. Nonaktifkan saja supaya tidak tampil di beranda.');
        }

        if ($program->gambar) {
            Storage::disk('public')->delete($program->gambar);
        }
        $program->delete();

        return redirect()->route('admin.program-donasi.index')->with('success', 'Program '.$program->nama.' dihapus.');
    }

    public function pengaturan(Request $request)
    {
        $data = $request->validate([
            'donasi_aktif' => ['nullable', 'boolean'],
            'donasi_bank' => ['nullable', 'string', 'max:60', 'required_if_accepted:donasi_aktif'],
            'donasi_rekening' => ['nullable', 'string', 'max:40', 'regex:/^[0-9\-\s.]+$/', 'required_if_accepted:donasi_aktif'],
            'donasi_atas_nama' => ['nullable', 'string', 'max:100', 'required_if_accepted:donasi_aktif'],
        ], [
            'donasi_rekening.regex' => 'Nomor rekening hanya boleh berisi angka, spasi, titik, atau tanda hubung.',
            '*.required_if_accepted' => 'Wajib diisi sebelum ajakan donasi ditampilkan.',
        ], [
            'donasi_bank' => 'nama bank',
            'donasi_rekening' => 'nomor rekening',
            'donasi_atas_nama' => 'nama pemilik rekening',
        ]);

        $nilai = [
            'donasi_aktif' => $request->boolean('donasi_aktif') ? '1' : '0',
            'donasi_bank' => filled($data['donasi_bank'] ?? null) ? trim($data['donasi_bank']) : null,
            'donasi_rekening' => filled($data['donasi_rekening'] ?? null) ? trim($data['donasi_rekening']) : null,
            'donasi_atas_nama' => filled($data['donasi_atas_nama'] ?? null) ? trim($data['donasi_atas_nama']) : null,
        ];
        $lama = Pengaturan::ambil(Donasi::PENGATURAN);
        Pengaturan::simpan($nilai);

        ActivityLogService::log('pengaturan_donasi', 'Pengaturan', null, 'Mengubah rekening dan tampilan kado kebermanfaatan', $lama, $nilai, 'Kado kebermanfaatan');

        $pesan = $nilai['donasi_aktif'] === '1'
            ? (ProgramDonasi::query()->tampil()->exists()
                ? 'Pengaturan tersimpan. Ajakan donasi tampil di beranda.'
                : 'Pengaturan tersimpan. Ajakan donasi tampil setelah ada program aktif yang punya paket aktif.')
            : 'Pengaturan tersimpan. Ajakan donasi tidak tampil di beranda.';

        return redirect()->route('admin.program-donasi.index')->with('success', $pesan);
    }
}
