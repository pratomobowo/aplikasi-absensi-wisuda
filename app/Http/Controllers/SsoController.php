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
 * Login lewat SSO USB YPKP. Yang boleh masuk hanya wisudawan (ada di data wisudawan) dan
 * panitia acara yang belum selesai; selain itu ditolak.
 */
class SsoController extends Controller
{
    private const SESI_TERTUNDA = 'sso.tertunda';

    private const SESI_ASAL = 'sso.asal';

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
            'ada' => array_map('count', $identitas['nomor']) + ['email' => (int) ($identitas['email'] !== null)],
        ]);
        $request->session()->put(SsoService::SESI_ID_TOKEN, $hasil['id_token']);

        $mahasiswa = $this->wisudawan($identitas);
        $panitia = Panitia::aktif()->milik($identitas)->get();

        if (! $mahasiswa && $panitia->isEmpty()) {
            Log::info('[SSO] ditolak: bukan wisudawan atau panitia', ['sub' => $identitas['sub']]);

            return response()->view('sso.ditolak', [
                'identitas' => $identitas,
                'urlKeluar' => $this->sso->urlKeluar($hasil['id_token']),
            ], 403);
        }

        if ($mahasiswa && $panitia->isNotEmpty()) {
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

            if ($panitia->isNotEmpty()) {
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
     * @param  Collection<int, Panitia>  $panitia  baris panitia yang masih berlaku milik orang ini
     * @param  array<string, ?string>  $identitas
     */
    private function masukPanitia(Request $request, Collection $panitia, array $identitas)
    {
        $peran = $panitia->contains('peran', 'admin') ? 'admin' : 'scanner';
        $user = $this->akunPanitia($panitia, $identitas, $peran);

        Panitia::whereIn('id', $panitia->pluck('id'))->update(['user_id' => $user->id, 'terakhir_masuk_at' => now()]);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('sso.masuk', 'panitia');

        ActivityLogService::logLogin($user->name);

        return redirect()->route($user->role === 'admin' ? 'admin.dashboard' : 'scanner');
    }

    /**
     * Akun (tabel users) untuk panitia: yang sudah terhubung dengan SSO ini, atau akun
     * lama dengan email terverifikasi yang sama, atau akun baru khusus panitia.
     *
     * @param  Collection<int, Panitia>  $panitia
     * @param  array<string, ?string>  $identitas
     */
    private function akunPanitia(Collection $panitia, array $identitas, string $peran): User
    {
        $user = User::where('sso_sub', $identitas['sub'])->first();

        if (! $user && $identitas['email']) {
            $user = User::whereRaw('lower(email) = ?', [$identitas['email']])->whereNull('sso_sub')->first();
        }

        if (! $user) {
            $emailDipakai = $identitas['email'] && ! User::whereRaw('lower(email) = ?', [$identitas['email']])->exists();

            return User::create([
                'name' => $panitia->first()->nama ?: ($identitas['nama'] ?? 'Panitia'),
                'email' => $emailDipakai ? $identitas['email'] : 'sso-' . md5($identitas['sub']) . '@panitia.invalid',
                'password' => Str::random(48), // tidak dipakai: akun ini hanya masuk lewat SSO
                'role' => $peran,
                'sso_sub' => $identitas['sub'],
                'khusus_panitia' => true,
            ]);
        }

        // Akun khusus panitia mengikuti peran panitianya; akun lama (admin/scanner tetap) tidak diubah.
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
     * @return array{sub: string, nama: ?string, nim: ?string, nip: ?string, nidn: ?string, email: ?string, jenis: ?string, nomor: array{nim: list<string>, nip: list<string>, nidn: list<string>}}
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
        ];
    }

    private function gagal(Request $request, string $pesan)
    {
        $asal = $request->session()->pull(self::SESI_ASAL);

        return redirect()->route($asal === 'admin' ? 'admin.login' : 'student.login')->with('sso_error', $pesan);
    }
}
