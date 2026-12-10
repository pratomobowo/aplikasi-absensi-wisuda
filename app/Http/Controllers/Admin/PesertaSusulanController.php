<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GraduationEvent;
use App\Services\PesertaSusulanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PesertaSusulanController extends Controller
{
    public function create()
    {
        $acara = PesertaSusulanService::acaraTujuan();

        return view('admin.mahasiswa.susulan', ['acara' => $acara, 'tujuan' => GraduationEvent::utamaDari($acara)]);
    }

    /**
     * Cukup NIM: data diambil dari SIAKAD, diperiksa, lalu langsung didaftarkan.
     */
    public function store(Request $request, PesertaSusulanService $susulan)
    {
        $acara = PesertaSusulanService::acaraTujuan();
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'graduation_event_id' => ['required', 'integer', Rule::in($acara->pluck('id'))],
        ], [
            'nim.regex' => 'NIM hanya berisi huruf, angka, titik, atau tanda hubung.',
            'graduation_event_id.in' => 'Acara tujuan harus acara yang belum lewat.',
        ]);

        $tujuan = $acara->firstWhere('id', (int) $data['graduation_event_id']);

        try {
            $mahasiswa = $susulan->daftarkan(trim($data['nim']), $tujuan, $request->user()->name);
        } catch (\Throwable $e) {
            return redirect()->route('admin.mahasiswa.susulan.create')->withInput()
                ->with('error', 'NIM ' . trim($data['nim']) . ' tidak bisa didaftarkan: ' . $e->getMessage());
        }

        return redirect()->route('admin.mahasiswa.susulan.create')
            ->with('success', "{$mahasiswa->nama} ({$mahasiswa->npm}) sekarang peserta susulan {$tujuan->name}"
                . ($mahasiswa->susulanDariEvent ? " (dari {$mahasiswa->susulanDariEvent->name})" : '')
                . '. Tiketnya sudah dibuat' . ($mahasiswa->hasFotoWisuda() ? '.' : ', foto belum ada di SIFORTER.'));
    }
}
