<?php

namespace App\Http\Controllers;

use App\Models\GraduationEvent;
use App\Services\GambarSosial;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menyajikan gambar pratinjau tautan. Gambar dibuat saat pertama kali diminta, lalu disajikan dari disk.
 */
class GambarSosialController extends Controller
{
    public function __invoke(GambarSosial $gambar, string $acara, string $versi)
    {
        $undangan = str_ends_with($acara, '-undangan');
        $event = $acara === 'umum' ? null : GraduationEvent::findOrFail((int) $acara);

        // Hanya versi yang sah yang dibuat, supaya alamat acak tidak memicu pembuatan gambar baru.
        abort_unless(hash_equals($gambar->versi($event, $undangan), $versi), 404);

        try {
            $path = $gambar->buat($event, $undangan);
        } catch (Throwable $e) {
            Log::warning('Gambar pratinjau tautan gagal dibuat', ['acara' => $acara, 'galat' => $e->getMessage()]);

            return response()->file(public_path('gambar-sosial-cadangan.jpg'), [
                'Content-Type' => 'image/jpeg',
                'Cache-Control' => 'public, max-age=300',
            ]);
        }

        return response()->file($path, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
