<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Donasi;
use App\Models\ProgramDonasi;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Donasi kado kebermanfaatan yang masuk: periksa bukti transfer, lalu terima atau tolak.
 */
class DonasiController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', Donasi::MENUNGGU);
        if ($status !== 'semua' && ! array_key_exists($status, Donasi::STATUS)) {
            $status = Donasi::MENUNGGU;
        }

        $donasi = Donasi::query()
            ->with('program:id,nama')
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($request->filled('program'), fn ($q) => $q->where('program_donasi_id', $request->integer('program')))
            ->when($request->filled('cari'), function ($q) use ($request) {
                $cari = '%'.trim($request->query('cari')).'%';
                $q->where(fn ($q) => $q->where('nama', 'like', $cari)->orWhere('kode', 'like', $cari)
                    ->orWhere('email', 'like', $cari)->orWhere('total', 'like', $cari));
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $perStatus = Donasi::query()->selectRaw('status, COUNT(*) as jumlah, SUM(total) as nominal')
            ->groupBy('status')->get()->keyBy('status');

        return view('admin.donasi.index', [
            'donasi' => $donasi,
            'status' => $status,
            'perStatus' => $perStatus,
            'daftarProgram' => ProgramDonasi::query()->orderBy('urutan')->orderBy('id')->get(['id', 'nama']),
            'dibuka' => Donasi::dibuka(),
        ]);
    }

    public function show(Donasi $donasi)
    {
        $donasi->load(['program', 'item', 'acara', 'verifikator']);

        return view('admin.donasi.show', [
            'donasi' => $donasi,
            'buktiGambar' => ! str_ends_with(strtolower($donasi->bukti_path), '.pdf'),
        ]);
    }

    /** Bukti transfer disimpan di disk privat dan hanya bisa dibuka admin. */
    public function bukti(Donasi $donasi)
    {
        abort_unless(Storage::disk('local')->exists($donasi->bukti_path), 404);

        return Storage::disk('local')->response($donasi->bukti_path, $donasi->kode.'-bukti.'.pathinfo($donasi->bukti_path, PATHINFO_EXTENSION), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function status(Request $request, Donasi $donasi)
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(Donasi::STATUS))],
            'catatan_admin' => ['nullable', 'string', 'max:255', 'required_if:status,'.Donasi::DITOLAK],
        ], [
            'catatan_admin.required_if' => 'Tulis alasan penolakan, misalnya nominal tidak sesuai atau transfer belum masuk.',
        ]);

        $lama = $donasi->status;
        $menunggu = $data['status'] === Donasi::MENUNGGU;

        $donasi->update([
            'status' => $data['status'],
            'catatan_admin' => $data['catatan_admin'] ?? null,
            'diverifikasi_oleh' => $menunggu ? null : $request->user()->id,
            'diverifikasi_at' => $menunggu ? null : now(),
        ]);

        ActivityLogService::log(
            'donasi_'.$data['status'],
            'Donasi',
            $donasi->id,
            'Donasi '.$donasi->kode.' ('.Donasi::rupiah($donasi->total).'): '.Donasi::STATUS[$lama].' → '.Donasi::STATUS[$data['status']],
            ['status' => $lama],
            ['status' => $data['status']],
            $donasi->kode,
        );

        $pesan = match ($data['status']) {
            Donasi::DITERIMA => 'Donasi '.$donasi->kode.' diterima dan dihitung sebagai terkumpul.',
            Donasi::DITOLAK => 'Donasi '.$donasi->kode.' ditolak.',
            default => 'Donasi '.$donasi->kode.' dikembalikan ke antrean verifikasi.',
        };

        return redirect()->route('admin.donasi.show', $donasi)->with('success', $pesan);
    }

    public function ucapan(Donasi $donasi)
    {
        $donasi->update(['ucapan_tampil' => ! $donasi->ucapan_tampil]);

        return redirect()->route('admin.donasi.show', $donasi)
            ->with('success', $donasi->ucapan_tampil ? 'Ucapan ditampilkan di beranda.' : 'Ucapan disembunyikan dari beranda.');
    }
}
