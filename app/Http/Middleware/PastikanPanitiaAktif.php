<?php

namespace App\Http\Middleware;

use App\Http\Controllers\SsoController;
use App\Models\Panitia;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun khusus panitia (dibuat dari login SSO) hanya berlaku selama orangnya masih terdaftar
 * sebagai panitia acara yang belum selesai. Begitu dihapus dari panitia atau acaranya
 * selesai, sesinya diakhiri. Perannya juga mengikuti peran panitia yang terbaru.
 *
 * Pengecualian: sesi yang dibuka oleh admin SSO tetap berperan admin tanpa perlu terdaftar
 * sebagai panitia. Hak itu melekat pada sesinya; login berikutnya dinilai ulang dari SSO.
 */
class PastikanPanitiaAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user && $user->khusus_panitia && $request->session()->get(SsoController::SESI_ADMIN_SSO) === true) {
            if ($user->role !== 'admin') {
                $user->forceFill(['role' => 'admin'])->save();
            }
        } elseif ($user && $user->khusus_panitia) {
            $peran = Panitia::aktif()->where('user_id', $user->id)->pluck('peran');

            if ($peran->isEmpty()) {
                Auth::guard('web')->logout();
                $request->session()->forget('sso.masuk');

                return redirect()->route('admin.login')
                    ->with('sso_error', 'Akses panitia Anda sudah berakhir. Hubungi admin wisuda bila ini keliru.');
            }

            $role = $peran->contains('admin') ? 'admin' : 'scanner';

            if ($user->role !== $role) {
                $user->forceFill(['role' => $role])->save();
            }
        }

        return $next($request);
    }
}
