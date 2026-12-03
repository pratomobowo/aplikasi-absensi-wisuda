<?php

namespace App\Http\Controllers;

use App\Exceptions\SsoException;
use App\Models\Mahasiswa;
use App\Models\Panitia;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\SsoService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Login lewat SSO USB YPKP. Yang boleh masuk hanya wisudawan (ada di data wisudawan),
 * panitia acara yang belum selesai, dan admin SSO (otomatis menjadi admin aplikasi ini);
 * selain itu ditolak.
 */
class SsoController extends Controller
{
    private const SESI_TERTUNDA = 'sso.tertunda';

    private const SESI_ASAL = 'sso.asal';

    public const SESI_ADMIN_SSO = 'sso.admin';

    public function __construct(private SsoService $sso)
    {
    }

    public function masuk(Request $request)
    {
        abort_unless($this->sso->aktif(), 404);

        $request->session()->put(self::SESI_ASAL, $request->query('dari') === 'admin' ? 'admin' : 'student');

        try {
            return redirect()->away($this->sso->urlMasuk($request));
        } catch (SsoException $e) {
            return $this->gagal($request, $e->getMessage());
        }
    }

    public function callback(Request $request)
    {
        abort_unless($this->sso->aktif(), 404);

        try {
            $hasil = $this->sso->selesaikan($request);
        } catch (SsoException $e) {
            return $this->gagal($request, $e->getMessage());
        }

        $identitas = $this->identitas($hasil['klaim']);

        // Hanya nama klaim yang dicatat (bukan isinya), untuk menelusuri login yang ditolak.
        Log::info('[SSO] callback', [
            'sub' => $identitas['sub'],
            'jenis' => $identitas['jenis'],
            'klaim' => array_keys($hasil['klaim']),
            'peran_sso' => $hasil['klaim']['peran_sso'] ?? null,
            'admin_sso' => $identitas['admin_sso'],
            'ada' => array_map('count', $identitas['nomor']) + ['email' => (int) ($identitas['email'] !== null)],
        ]);
        $request->session()->put(SsoService::SESI_ID_TOKEN, $hasil['id_token']);

        $mahasiswa = $this->wisudawan($identitas);
        $panitia = Panitia::aktif()->milik($identitas)->get();

        $bolehPanel = $panitia->isNotEmpty() || $identitas['admin_sso'];

        if (! $mahasiswa && ! $bolehPanel) {
            Log::info('[SSO] ditolak: bukan wisudawan atau panitia', ['sub' => $identitas['sub']]);

            return response()->view('sso.ditolak', [
                'identitas' => $identitas,
                'urlKeluar' => $this->sso->urlKeluar($hasil['id_token']),
            ], 403);
        }

        if ($mahasiswa && $bolehPanel) {
            $request->session()->put(self::SESI_TERTUNDA, ['identitas' => $identitas, 'dibuat' => time()]);

            return view('sso.pilih', ['identitas' => $identitas, 'panitia' => $panitia]);
        }

        return $mahasiswa
            ? $this->masukWisudawan($request, $mahasiswa)
            : $this->masukPanitia($request, $panitia, $identitas);
    }

    /**
     * Orang yang sekaligus wisudawan dan panitia memilih mau masuk sebagai apa.
     */
    public function pilih(Request $request)
    {
        $tertunda = $request->session()->pull(self::SESI_TERTUNDA);

        if (! is_array($tertunda) || time() - (int) ($tertunda['dibuat'] ?? 0) > 600) {
            return $this->gagal($request, 'Sesi login SSO sudah kedaluwarsa. Silakan ulangi dari halaman login.');
        }

        $identitas = $tertunda['identitas'];

        if ($request->input('sebagai') === 'panitia') {
            $panitia = Panitia::aktif()->milik($identitas)->get();

            if ($panitia->isNotEmpty() || ($identitas['admin_sso'] ?? false)) {
                return $this->masukPanitia($request, $panitia, $identitas);
            }
        } elseif ($mahasiswa = $this->wisudawan($identitas)) {
            return $this->masukWisudawan($request, $mahasiswa);
        }

        return $this->gagal($request, 'Akun Anda tidak lagi terdaftar. Silakan ulangi dari halaman login.');
    }

    private function masukWisudawan(Request $request, Mahasiswa $mahasiswa)
    {
        Auth::guard('mahasiswa')->login($mahasiswa);
        $request->session()->regenerate();
        $request->session()->put('sso.masuk', 'wisudawan');

        ActivityLogService::logLogin($mahasiswa->nama ?? $mahasiswa->npm);

        return redirect()->route('student.dashboard');
    }

    /**
     * Masuk ke panel sebagai panitia atau sebagai admin SSO. Admin SSO selalu berperan admin,
     * terdaftar sebagai panitia atau tidak.
     *
     * @param  Collection<int, Panitia>  $panitia  baris panitia yang masih berlaku milik orang ini (boleh kosong untuk admin SSO)
     * @param  array<string, mixed>  $identitas
     */
    private function masukPanitia(Request $request, Collection $panitia, array $identitas)
    {
        $adminSso = (bool) ($identitas['admin_sso'] ?? false);
        $peran = $adminSso || $panitia->contains('peran', 'admin') ? 'admin' : 'scanner';
        $user = $this->akunPanitia($panitia, $identitas, $peran, $adminSso);

        if ($panitia->isNotEmpty()) {
            Panitia::whereIn('id', $panitia->pluck('id'))->update(['user_id' => $user->id, 'terakhir_masuk_at' => now()]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('sso.masuk', 'panitia');
        // Hak admin dari SSO melekat pada sesi ini saja; login berikutnya dinilai ulang dari klaim SSO.
        $request->session()->put(self::SESI_ADMIN_SSO, $adminSso);

        if ($adminSso) {
            Log::info('[SSO] admin SSO masuk sebagai admin aplikasi', ['sub' => $identitas['sub'], 'user_id' => $user->id]);
        }

        ActivityLogService::logLogin($user->name);

        return redirect()->route($user->role === 'admin' ? 'admin.dashboard' : 'scanner');
    }

    /**
     * Akun (tabel users) untuk panitia atau admin SSO: yang sudah terhubung dengan SSO ini,
     * atau akun lama dengan email terverifikasi yang sama, atau akun baru khusus SSO.
     *
     * @param  Collection<int, Panitia>  $panitia
     * @param  array<string, mixed>  $identitas
     */
    private function akunPanitia(Collection $panitia, array $identitas, string $peran, bool $adminSso = false): User
    {
        $user = User::where('sso_sub', $identitas['sub'])->first();

        if (! $user && $identitas['email']) {
            $user = User::whereRaw('lower(email) = ?', [$identitas['email']])->whereNull('sso_sub')->first();
        }

        // Akun lama yang bukan admin (misalnya akun scanner bersama) tidak dinaikkan jadi admin:
        // admin SSO memakai akun khusus SSO-nya sendiri.
        if ($adminSso && $user && ! $user->khusus_panitia && $user->role !== 'admin') {
            if ($user->sso_sub !== null) {
                $user->forceFill(['sso_sub' => null])->save();
            }

            $user = null;
        }

        if (! $user) {
            $emailDipakai = $identitas['email'] && ! User::whereRaw('lower(email) = ?', [$identitas['email']])->exists();

            return User::create([
                'name' => $panitia->first()?->nama ?: ($identitas['nama'] ?? ($adminSso ? 'Admin SSO' : 'Panitia')),
                'email' => $emailDipakai ? $identitas['email'] : 'sso-' . md5($identitas['sub']) . '@panitia.invalid',
                'password' => Str::random(48), // tidak dipakai: akun ini hanya masuk lewat SSO
                'role' => $peran,
                'sso_sub' => $identitas['sub'],
                'khusus_panitia' => true,
            ]);
        }

        // Akun khusus SSO mengikuti peran saat ini; akun lama (admin/scanner tetap) tidak diubah.
        $user->forceFill(['sso_sub' => $identitas['sub']] + ($user->khusus_panitia ? ['role' => $peran] : []))->save();

        return $user;
    }

    /**
     * @param  array<string, ?string>  $identitas
     */
    private function wisudawan(array $identitas): ?Mahasiswa
    {
        $nim = $identitas['nomor']['nim'] ?? [];

        if ($nim === []) {
            return null;
        }

        return Mahasiswa::whereIn('npm', $nim)->orWhereIn('nim', $nim)->first();
    }

    /**
     * Ringkas klaim SSO menjadi identitas yang dipakai aplikasi.
     *
     * Satu orang bisa punya lebih dari satu identitas kampus (misalnya pegawai yang juga
     * mahasiswa). Nomor di klaim utama dan di tiap isi klaim "identitas" dikumpulkan semua,
     * supaya ia dikenali lewat identitas mana pun yang terdaftar di sini.
     *
     * @param  array<string, mixed>  $klaim
     * @return array{sub: string, nama: ?string, nim: ?string, nip: ?string, nidn: ?string, email: ?string, jenis: ?string, nomor: array{nim: list<string>, nip: list<string>, nidn: list<string>}, admin_sso: bool}
     */
    private function identitas(array $klaim): array
    {
        $lain = is_array($klaim['identitas'] ?? null) ? array_filter($klaim['identitas'], 'is_array') : [];
        $sumber = array_merge([$klaim], array_values($lain));

        $semua = function (string $kunci) use ($sumber): array {
            $hasil = [];

            foreach ($sumber as $satu) {
                $nilai = $satu[$kunci] ?? null;
                $nilai = is_scalar($nilai) ? trim((string) $nilai) : '';

                if ($nilai !== '') {
                    $hasil[$nilai] = true;
                }
            }

            return array_map('strval', array_keys($hasil));
        };

        $teks = fn (string $kunci): ?string => $semua($kunci)[0] ?? null;
        $utama = function (string $kunci) use ($klaim): ?string {
            $nilai = is_scalar($klaim[$kunci] ?? null) ? trim((string) $klaim[$kunci]) : '';

            return $nilai === '' ? null : $nilai;
        };

        $email = $utama('email');

        return [
            'sub' => (string) $klaim['sub'],
            'nama' => $utama('name') ?? $utama('preferred_username'),
            'nim' => $teks('nim'),
            'nip' => $teks('nip'),
            'nidn' => $teks('nidn'),
            // Email hanya dipakai untuk mencocokkan bila SSO menyatakannya terverifikasi.
            'email' => ($klaim['email_verified'] ?? false) === true && $email ? mb_strtolower($email) : null,
            'jenis' => $utama('jenis'),
            'nomor' => ['nim' => $semua('nim'), 'nip' => $semua('nip'), 'nidn' => $semua('nidn')],
            'admin_sso' => $this->adminSso($klaim),
        ];
    }

    /**
     * Admin dan superadmin SSO otomatis menjadi admin aplikasi ini. Peran dibaca dari klaim "peran_sso"
     * (satu teks: pengguna, admin, atau superadmin) dan harus persis sama dengan salah satu
     * peran di konfigurasi services.sso.admin_roles.
     *
     * @param  array<string, mixed>  $klaim
     */
    private function adminSso(array $klaim): bool
    {
        $peranAdmin = array_filter(array_map(
            fn ($p) => mb_strtolower(trim($p)),
            explode(',', (string) config('services.sso.admin_roles'))
        ));

        foreach ((array) ($klaim['peran_sso'] ?? []) as $peran) {
            if (is_string($peran) && in_array(mb_strtolower(trim($peran)), $peranAdmin, true)) {
                return true;
            }
        }

        return false;
    }

    private function gagal(Request $request, string $pesan)
    {
        $asal = $request->session()->pull(self::SESI_ASAL);

        return redirect()->route($asal === 'admin' ? 'admin.login' : 'student.login')->with('sso_error', $pesan);
    }
}
