<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GraduationEvent;
use App\Services\PesertaSusulanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PesertaSusulanController extends Controller
{
    /**
     * Formulir peserta susulan. Bila NIM diisi, data SIAKAD-nya diperiksa dulu
     * supaya admin melihat siapa yang akan dipindah sebelum menyimpan.
     */
    public function create(Request $request, PesertaSusulanService $susulan)
    {
        $acara = PesertaSusulanService::acaraTujuan();
        $data = $request->validate([
            'nim' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'graduation_event_id' => ['nullable', 'integer', Rule::in($acara->pluck('id'))],
        ], ['nim.regex' => 'NIM hanya berisi huruf, angka, titik, atau tanda hubung.']);

        $tujuan = $acara->firstWhere('id', (int) ($data['graduation_event_id'] ?? 0)) ?? GraduationEvent::utamaDari($acara);
        $cek = null;
        $galat = null;

        if (! empty($data['nim']) && $tujuan) {
            try {
                $cek = $susulan->periksa(trim($data['nim']), $tujuan);
            } catch (\Throwable $e) {
                $galat = 'SIAKAD tidak bisa dihubungi: ' . $e->getMessage() . '. Coba lagi beberapa saat lagi.';
            }
        }

        return view('admin.mahasiswa.susulan', compact('acara', 'tujuan', 'cek', 'galat'));
    }

    public function store(Request $request, PesertaSusulanService $susulan)
    {
        $acara = PesertaSusulanService::acaraTujuan();
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'graduation_event_id' => ['required', 'integer', Rule::in($acara->pluck('id'))],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'alasan.required' => 'Tulis alasan susulan, misalnya "Tidak hadir di Gelombang I karena sakit".',
            'graduation_event_id.in' => 'Acara tujuan harus acara yang belum lewat.',
        ]);

        $tujuan = $acara->firstWhere('id', (int) $data['graduation_event_id']);

        try {
            $mahasiswa = $susulan->daftarkan(trim($data['nim']), $tujuan, trim($data['alasan']), $request->user()->name);
        } catch (\Throwable $e) {
            return redirect()->route('admin.mahasiswa.susulan.create', ['nim' => $data['nim'], 'graduation_event_id' => $tujuan->id])
                ->withInput()->with('error', 'Gagal mendaftarkan peserta susulan: ' . $e->getMessage());
        }

        return redirect()->route('admin.mahasiswa.index', ['graduation_event_id' => $tujuan->id, 'susulan' => 1])
            ->with('success', "{$mahasiswa->nama} ({$mahasiswa->npm}) sekarang peserta susulan {$tujuan->name} dan tiketnya sudah dibuat."
                . ($mahasiswa->hasFotoWisuda() ? '' : ' Foto belum ada di SIFORTER.'));
    }
}
