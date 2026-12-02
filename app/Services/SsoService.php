<?php

namespace App\Services;

use App\Exceptions\SsoException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Login lewat SSO USB YPKP (OpenID Connect, alur authorization code dengan PKCE).
 *
 * Alamat endpoint dibaca dari dokumen discovery milik SSO. ID token diperiksa tanda
 * tangannya (RS256) memakai kunci publik SSO, lalu data pengguna diambil dari userinfo.
 */
class SsoService
{
    /** Kunci session untuk permintaan login yang sedang berjalan. */
    public const SESI_PERMINTAAN = 'sso.permintaan';

    /** Kunci session untuk ID token pengguna yang sedang masuk (dipakai saat keluar). */
    public const SESI_ID_TOKEN = 'sso.id_token';

    private const KADALUWARSA_PERMINTAAN = 600; // detik

    public function aktif(): bool
    {
        return filled(config('services.sso.issuer'))
            && filled(config('services.sso.client_id'))
            && filled(config('services.sso.client_secret'));
    }

    public function redirectUri(): string
    {
        return config('services.sso.redirect') ?: route('sso.callback');
    }

    /**
     * Alamat halaman login SSO. Menyimpan state, nonce, dan PKCE verifier di session.
     */
    public function urlMasuk(Request $request): string
    {
        $permintaan = [
            'state' => Str::random(40),
            'nonce' => Str::random(40),
            'verifier' => Str::random(64),
            'dibuat' => time(),
        ];

        $request->session()->put(self::SESI_PERMINTAAN, $permintaan);

        return $this->konfigurasi()['authorization_endpoint'] . '?' . http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.sso.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'scope' => config('services.sso.scopes', 'openid profile email kampus'),
            'state' => $permintaan['state'],
            'nonce' => $permintaan['nonce'],
            'code_challenge' => self::base64Url(hash('sha256', $permintaan['verifier'], true)),
            'code_challenge_method' => 'S256',
        ]);
    }

    /**
     * Selesaikan login dari callback SSO.
     *
     * @return array{klaim: array<string, mixed>, id_token: string}
     *
     * @throws SsoException
     */
    public function selesaikan(Request $request): array
    {
        $permintaan = $request->session()->pull(self::SESI_PERMINTAAN);

        if ($request->filled('error')) {
            Log::warning('[SSO] login ditolak server SSO', ['error' => $request->query('error')]);

            throw new SsoException($request->query('error') === 'access_denied'
                ? 'Login SSO dibatalkan.'
                : 'Login SSO gagal. Silakan coba lagi.');
        }

        if (! is_array($permintaan)
            || ! is_string($request->query('state'))
            || ! hash_equals((string) ($permintaan['state'] ?? ''), $request->query('state'))
            || time() - (int) ($permintaan['dibuat'] ?? 0) > self::KADALUWARSA_PERMINTAAN
            || ! is_string($request->query('code')) || $request->query('code') === '') {
            throw new SsoException('Sesi login SSO tidak sah atau sudah kedaluwarsa. Silakan ulangi dari halaman login.');
        }

        $token = $this->tukarKode($request->query('code'), $permintaan['verifier']);
        $klaimToken = $this->periksaIdToken($token['id_token'], $permintaan['nonce']);
        $klaimProfil = $this->profil($token['access_token']);

        if (($klaimProfil['sub'] ?? null) !== $klaimToken['sub']) {
            throw new SsoException('Data pengguna dari SSO tidak konsisten. Silakan coba lagi.');
        }

        return ['klaim' => array_merge($klaimToken, $klaimProfil), 'id_token' => $token['id_token']];
    }

    /**
     * Alamat untuk mengakhiri sesi di SSO, lalu kembali ke aplikasi.
     */
    public function urlKeluar(?string $idToken, ?string $kembali = null): ?string
    {
        if (! $this->aktif()) {
            return null;
        }

        try {
            $endpoint = $this->konfigurasi()['end_session_endpoint'] ?? null;
        } catch (SsoException) {
            return null;
        }

        if (! $endpoint) {
            return null;
        }

        return $endpoint . '?' . http_build_query(array_filter([
            'id_token_hint' => $idToken,
            'client_id' => config('services.sso.client_id'),
            'post_logout_redirect_uri' => $kembali ?? (config('services.sso.logout_redirect') ?: url('/')),
        ]));
    }

    /**
     * Dokumen discovery SSO (disimpan 6 jam).
     *
     * @return array<string, mixed>
     *
     * @throws SsoException
     */
    public function konfigurasi(): array
    {
        if (! $this->aktif()) {
            throw new SsoException('Login SSO belum dikonfigurasi.');
        }

        $issuer = rtrim((string) config('services.sso.issuer'), '/');

        return Cache::remember('sso:discovery:' . md5($issuer), 21600, function () use ($issuer) {
            $data = $this->ambil($issuer . '/.well-known/openid-configuration');

            foreach (['authorization_endpoint', 'token_endpoint', 'userinfo_endpoint', 'jwks_uri'] as $kunci) {
                if (! is_string($data[$kunci] ?? null) || ! str_starts_with($data[$kunci], 'https://')) {
                    throw new SsoException('Konfigurasi server SSO tidak lengkap.');
                }
            }

            if (rtrim((string) ($data['issuer'] ?? ''), '/') !== $issuer) {
                throw new SsoException('Alamat server SSO tidak cocok dengan konfigurasi.');
            }

            return $data;
        });
    }

    /**
     * @return array{id_token: string, access_token: string}
     */
    protected function tukarKode(string $kode, string $verifier): array
    {
        $isi = [
            'grant_type' => 'authorization_code',
            'code' => $kode,
            'redirect_uri' => $this->redirectUri(),
            'code_verifier' => $verifier,
        ];

        $id = (string) config('services.sso.client_id');
        $rahasia = (string) config('services.sso.client_secret');
        $permintaan = Http::asForm()->acceptJson()->connectTimeout(10)->timeout(20);

        if (config('services.sso.auth_method') === 'client_secret_post') {
            $isi += ['client_id' => $id, 'client_secret' => $rahasia];
        } else {
            // client_secret_basic: id dan rahasia di-urlencode dulu sesuai RFC 6749.
            $permintaan = $permintaan->withBasicAuth(rawurlencode($id), rawurlencode($rahasia));
        }

        try {
            $respons = $permintaan->post($this->konfigurasi()['token_endpoint'], $isi);
        } catch (ConnectionException $e) {
            throw new SsoException('Server SSO tidak bisa dihubungi. Silakan coba lagi.');
        }

        $data = $respons->json();

        if (! $respons->successful() || ! is_string($data['id_token'] ?? null) || ! is_string($data['access_token'] ?? null)) {
            Log::warning('[SSO] penukaran kode gagal', ['status' => $respons->status(), 'error' => $data['error'] ?? null]);

            throw new SsoException('Login SSO gagal diselesaikan. Silakan coba lagi.');
        }

        return ['id_token' => $data['id_token'], 'access_token' => $data['access_token']];
    }

    /**
     * @return array<string, mixed>
     */
    protected function profil(string $accessToken): array
    {
        try {
            $respons = Http::withToken($accessToken)->acceptJson()->connectTimeout(10)->timeout(20)
                ->get($this->konfigurasi()['userinfo_endpoint']);
        } catch (ConnectionException) {
            throw new SsoException('Server SSO tidak bisa dihubungi. Silakan coba lagi.');
        }

        $data = $respons->json();

        if (! $respons->successful() || ! is_array($data) || ! is_string($data['sub'] ?? null)) {
            Log::warning('[SSO] userinfo gagal', ['status' => $respons->status()]);

            throw new SsoException('Data pengguna dari SSO tidak bisa diambil. Silakan coba lagi.');
        }

        return $data;
    }

    /**
     * Periksa tanda tangan dan isi ID token.
     *
     * @return array<string, mixed> klaim ID token
     *
     * @throws SsoException
     */
    public function periksaIdToken(string $jwt, string $nonce): array
    {
        $bagian = explode('.', $jwt);
        $gagal = new SsoException('Token dari SSO tidak sah. Silakan coba lagi.');

        if (count($bagian) !== 3) {
            throw $gagal;
        }

        $kepala = json_decode((string) self::dariBase64Url($bagian[0]), true);
        $klaim = json_decode((string) self::dariBase64Url($bagian[1]), true);
        $tandaTangan = self::dariBase64Url($bagian[2]);

        if (! is_array($kepala) || ! is_array($klaim) || $tandaTangan === null || ($kepala['alg'] ?? null) !== 'RS256') {
            throw $gagal;
        }

        $kunci = $this->kunciPublik($kepala['kid'] ?? null);

        if ($kunci === null || openssl_verify($bagian[0] . '.' . $bagian[1], $tandaTangan, $kunci, OPENSSL_ALGO_SHA256) !== 1) {
            Log::warning('[SSO] tanda tangan ID token tidak sah');

            throw $gagal;
        }

        $issuer = rtrim((string) config('services.sso.issuer'), '/');
        $penerima = (array) ($klaim['aud'] ?? []);
        $sekarang = time();

        if (rtrim((string) ($klaim['iss'] ?? ''), '/') !== $issuer
            || ! in_array(config('services.sso.client_id'), $penerima, true)
            || (int) ($klaim['exp'] ?? 0) < $sekarang - 60
            || (int) ($klaim['iat'] ?? $sekarang) > $sekarang + 300
            || ! is_string($klaim['nonce'] ?? null) || ! hash_equals($nonce, $klaim['nonce'])
            || ! is_string($klaim['sub'] ?? null) || $klaim['sub'] === '') {
            Log::warning('[SSO] isi ID token tidak sah');

            throw $gagal;
        }

        return $klaim;
    }

    /**
     * Kunci publik SSO (PEM) untuk "kid" tertentu. Daftar kunci disimpan 1 jam dan
     * diambil ulang sekali bila kid tidak ditemukan (SSO mengganti kunci).
     */
    protected function kunciPublik(?string $kid): ?string
    {
        $cache = 'sso:jwks:' . md5((string) config('services.sso.issuer'));

        foreach ([false, true] as $segarkan) {
            if ($segarkan) {
                Cache::forget($cache);
            }

            $daftar = Cache::remember($cache, 3600, fn () => (array) ($this->ambil($this->konfigurasi()['jwks_uri'])['keys'] ?? []));

            foreach ($daftar as $jwk) {
                if (! is_array($jwk) || ($jwk['kty'] ?? null) !== 'RSA' || ! isset($jwk['n'], $jwk['e'])) {
                    continue;
                }

                if (($jwk['use'] ?? 'sig') !== 'sig' || ($kid !== null && ($jwk['kid'] ?? null) !== $kid)) {
                    continue;
                }

                return self::pemDariJwk($jwk['n'], $jwk['e']);
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function ambil(string $url): array
    {
        try {
            $respons = Http::acceptJson()->connectTimeout(10)->timeout(15)->get($url);
        } catch (ConnectionException) {
            throw new SsoException('Server SSO tidak bisa dihubungi. Silakan coba lagi.');
        }

        if (! $respons->successful() || ! is_array($respons->json())) {
            throw new SsoException('Server SSO tidak bisa dihubungi. Silakan coba lagi.');
        }

        return $respons->json();
    }

    /**
     * Kunci RSA publik dari JWK (modulus dan eksponen) ke format PEM.
     */
    public static function pemDariJwk(string $n, string $e): ?string
    {
        $modulus = self::dariBase64Url($n);
        $eksponen = self::dariBase64Url($e);

        if ($modulus === null || $eksponen === null || $modulus === '' || $eksponen === '') {
            return null;
        }

        $bilangan = fn (string $biner) => self::der("\x02", (ord($biner[0]) > 0x7f ? "\x00" : '') . $biner);
        $kunciRsa = self::der("\x30", $bilangan($modulus) . $bilangan($eksponen));
        // AlgorithmIdentifier rsaEncryption (1.2.840.113549.1.1.1) dengan parameter NULL
        $algoritma = self::der("\x30", "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00");
        $spki = self::der("\x30", $algoritma . self::der("\x03", "\x00" . $kunciRsa));

        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function der(string $tag, string $isi): string
    {
        $panjang = strlen($isi);

        if ($panjang < 0x80) {
            return $tag . chr($panjang) . $isi;
        }

        $byte = ltrim(pack('N', $panjang), "\x00");

        return $tag . chr(0x80 | strlen($byte)) . $byte . $isi;
    }

    public static function base64Url(string $biner): string
    {
        return rtrim(strtr(base64_encode($biner), '+/', '-_'), '=');
    }

    public static function dariBase64Url(string $teks): ?string
    {
        $hasil = base64_decode(strtr($teks, '-_', '+/'), true);

        return $hasil === false ? null : $hasil;
    }
}
