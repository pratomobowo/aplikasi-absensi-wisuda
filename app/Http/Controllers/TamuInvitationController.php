<?php

namespace App\Http\Controllers;

use App\Models\TamuUndangan;
use App\Services\TamuUndanganService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Spatie\Browsershot\Browsershot;

/**
 * Halaman undangan untuk tamu resmi (pejabat, senat, mitra).
 * Terpisah dari undangan wisudawan: tanpa data akademik, QR hanya untuk kehadiran.
 */
class TamuInvitationController extends Controller
{
    public function __construct(protected TamuUndanganService $tamuService)
    {
    }

    public function show(string $token)
    {
        $tamu = $this->cari($token);

        if (! $tamu) {
            return response()->view('invitation.error', ['message' => 'Link undangan tidak valid'], 404);
        }

        return view('tamu-invitation.show', [
            'tamu' => $tamu,
            'event' => $tamu->graduationEvent,
            'qrCode' => $this->tamuService->qrImage($tamu),
        ]);
    }

    public function downloadPDF(string $token)
    {
        $tamu = $this->cari($token);

        abort_if(! $tamu, 404, 'Link undangan tidak valid');

        $key = 'pdf-tamu:' . $tamu->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'message' => 'Terlalu banyak permintaan. Silakan coba lagi dalam ' . RateLimiter::availableIn($key) . ' detik.',
            ], 429);
        }

        RateLimiter::hit($key, 60);

        $html = view('pdf.tamu-invitation', [
            'tamu' => $tamu,
            'event' => $tamu->graduationEvent,
            'qrCode' => $this->tamuService->qrImage($tamu),
        ])->render();

        // PDF dibuat di memori dan langsung dikirim; tidak disimpan di folder publik.
        $pdf = Browsershot::html($html)->format('A4')->showBackground()->noSandbox()->timeout(120)->pdf();

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="undangan-tamu-' . Str::slug($tamu->nama) . '.pdf"',
        ]);
    }

    private function cari(string $token): ?TamuUndangan
    {
        if (! preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
            return null;
        }

        return TamuUndangan::with('graduationEvent')->where('token', $token)->first();
    }
}
