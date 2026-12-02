<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SsoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (auth()->check() && in_array(auth()->user()->role, ['admin', 'scanner'])) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            $user = auth()->user();

            if (!in_array($user->role, ['admin', 'scanner'])) {
                Auth::logout();
                return back()->withErrors([
                    'email' => 'You do not have access to the admin panel.',
                ]);
            }

            if ($user->role === 'scanner') {
                return redirect()->route('scanner');
            }

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        // Yang masuk lewat SSO ikut keluar dari SSO, supaya orang berikutnya di perangkat
        // yang sama tidak langsung masuk dengan akun ini.
        $idToken = $request->session()->get(SsoService::SESI_ID_TOKEN);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($idToken && ($url = app(SsoService::class)->urlKeluar($idToken))) {
            return redirect()->away($url);
        }

        return redirect()->route('admin.login');
    }
}