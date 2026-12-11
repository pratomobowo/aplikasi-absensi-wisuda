<?php

namespace App\Http\Controllers;

use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use App\Services\DenahKursi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * Display the welcome page.
     */
    public function welcome(): View
    {
        // Tanpa acara publik halaman depan tampil umum.
        return view('welcome', ['acara' => GraduationEvent::publik()]);
    }

    /**
     * Display the alur wisuda page.
     */
    public function alurWisuda(): View
    {
        return view('alur-wisuda', ['acara' => GraduationEvent::publik()]);
    }

    /**
     * Denah 3D ruang wisuda untuk acara publik.
     */
    public function denah3d(DenahKursi $denah): View
    {
        $acara = GraduationEvent::publik();

        return view('denah-3d', ['acara' => $acara, 'denah' => $denah->untuk($acara)]);
    }

    /**
     * Cari kursi wisudawan acara publik lewat NPM, untuk denah 3D.
     * NPM dan nama sudah publik di halaman Data Wisudawan.
     */
    public function cariKursi(Request $request, DenahKursi $denah): JsonResponse
    {
        $npm = preg_replace('/\D/', '', (string) $request->query('npm'));

        if (strlen($npm) < 6 || strlen($npm) > 15) {
            return response()->json(['ditemukan' => false, 'pesan' => 'NPM tidak valid.'], 422);
        }

        $acara = GraduationEvent::publik();
        $mahasiswa = $acara
            ? Mahasiswa::where('graduation_event_id', $acara->id)->where('npm', $npm)->first(['nama', 'npm', 'program_studi', 'nomor_kursi'])
            : null;

        if (! $mahasiswa) {
            return response()->json(['ditemukan' => false, 'pesan' => 'NPM '.$npm.' tidak terdaftar di '.($acara->name ?? 'wisuda berikutnya').'.']);
        }

        $kode = strtoupper(preg_replace('/\s+/', '', (string) $mahasiswa->nomor_kursi));

        return response()->json([
            'ditemukan' => true,
            'nama' => $mahasiswa->nama,
            'npm' => $mahasiswa->npm,
            'prodi' => $mahasiswa->program_studi,
            'kode' => $kode !== '' ? $kode : null,
            'di_denah' => $kode !== '' && $denah->adaKursi($acara, $kode),
        ]);
    }

    /**
     * Display the help desk page.
     */
    public function helpDesk(): View
    {
        return view('coming-soon', [
            'title' => 'QnA',
            'description' => 'Halaman QnA sedang dalam pengembangan. Kami akan menampilkan pertanyaan dan jawaban yang sering diajukan untuk membantu Anda mengenai wisuda.',
            'message' => 'Fitur ini akan segera tersedia. Terima kasih atas kesabaran Anda.'
        ]);
    }
}
