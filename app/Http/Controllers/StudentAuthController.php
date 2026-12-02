<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogService;
use App\Services\SsoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAuthController extends Controller
{
    /**
     * Handle student logout.
     */
    public function logout(Request $request)
    {
        $mahasiswa = Auth::guard('mahasiswa')->user();
        $mahasiswaNama = $mahasiswa?->nama ?? $mahasiswa?->npm ?? 'Unknown';

        // Log logout activity
        ActivityLogService::logLogout($mahasiswaNama);

        $idToken = $request->session()->get(SsoService::SESI_ID_TOKEN);

        Auth::guard('mahasiswa')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($idToken && ($url = app(SsoService::class)->urlKeluar($idToken))) {
            return redirect()->away($url);
        }

        return redirect()->route('student.login');
    }
}
