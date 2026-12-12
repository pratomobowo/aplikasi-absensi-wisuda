<?php

namespace App\Services;

use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Writer;
use App\Models\GraduationTicket;
use App\Models\TamuUndangan;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class QRCodeService
{
    /** Awalan kode QR pendek: W = wisudawan, T = tamu undangan. */
    public const PREFIX_WISUDAWAN = 'W';
    public const PREFIX_TAMU = 'T';

    /** Huruf besar dan angka tanpa yang mirip (I, O, 0, 1): 32 simbol x 16 = 80 bit acak. */
    private const ABJAD_KODE = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const PANJANG_KODE = 16;
    public const POLA_KODE = '/^([WT])-([A-HJ-NP-Z2-9]{16})$/';

    /**
     * Buat kode QR pendek acak, mis. "W-K7M2P9QX4RTV8ZNA". Hanya huruf besar, angka, dan "-"
     * supaya QR memakai mode alfanumerik (paling ringkas).
     */
    public static function buatKode(string $prefix): string
    {
        $kode = '';
        $max = strlen(self::ABJAD_KODE) - 1;

        for ($i = 0; $i < self::PANJANG_KODE; $i++) {
            $kode .= self::ABJAD_KODE[random_int(0, $max)];
        }

        return $prefix.'-'.$kode;
    }

    /** Kode pendek yang belum dipakai di tabel tersebut. */
    public static function kodeUnik(string $prefix, string $tabel): string
    {
        do {
            $kode = self::buatKode($prefix);
        } while (DB::table($tabel)->where('qr_kode', $kode)->exists());

        return $kode;
    }

    public static function isKodePendek(string $data): bool
    {
        return preg_match(self::POLA_KODE, $data) === 1;
    }

    /**
     * Generate QR code image as base64 string
     *
     * @param string $data
     * @return string Base64 encoded image
     */
    public function generateQRCode(string $data): string
    {
        // Kode pendek: koreksi error Q (tahan rusak ±25%) dan tepi putih 4 modul sesuai standar,
        // hasilnya tetap QR versi 2 (25x25). Token panjang lama tetap memakai pengaturan semula.
        $pendek = self::isKodePendek($data);

        // Use SVG backend which doesn't require any PHP extensions
        $renderer = new ImageRenderer(
            new RendererStyle(300, $pendek ? 4 : 1),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);
        $qrCode = $pendek
            ? $writer->writeString($data, Encoder::DEFAULT_BYTE_MODE_ECODING, ErrorCorrectionLevel::Q())
            : $writer->writeString($data);

        return 'data:image/svg+xml;base64,' . base64_encode($qrCode);
    }

    /**
     * Generate an authenticated encrypted QR token.
     */
    public function encryptQRData(array $data): string
    {
        $data['version'] = 2;
        $data['timestamp'] = now()->toIso8601String();

        return Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR));
    }

    /**
     * Decode QR token. Supports v2 encrypted tokens and temporary legacy JSON.
     */
    public function decryptQRData(string $token): ?array
    {
        // QR baru berisi kode pendek yang dicari di database; QR lama tetap didekripsi seperti biasa.
        if (self::isKodePendek($token)) {
            return $this->dataDariKode($token);
        }

        try {
            $decrypted = Crypt::decryptString($token);
            $data = json_decode($decrypted, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($data)) {
                return null;
            }

            $data['_legacy'] = false;

            return $data;
        } catch (DecryptException|\JsonException) {
            return $this->decodeLegacyQRData($token);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Ubah kode pendek menjadi data yang sama bentuknya dengan isi token terenkripsi,
     * supaya validasi hadir, konsumsi, dan tamu berjalan seperti biasa.
     */
    private function dataDariKode(string $kode): ?array
    {
        if (str_starts_with($kode, self::PREFIX_WISUDAWAN.'-')) {
            $tiket = GraduationTicket::where('qr_kode', $kode)->first(['id', 'graduation_event_id']);

            return $tiket ? [
                'ticket_id' => $tiket->id,
                'role' => 'mahasiswa',
                'event_id' => $tiket->graduation_event_id,
                '_legacy' => false,
                '_kode' => true,
            ] : null;
        }

        $tamu = TamuUndangan::where('qr_kode', $kode)->first(['id', 'graduation_event_id']);

        return $tamu ? [
            'type' => TamuUndanganService::TYPE,
            'tamu_id' => $tamu->id,
            'event_id' => $tamu->graduation_event_id,
            '_legacy' => false,
            '_kode' => true,
        ] : null;
    }

    private function decodeLegacyQRData(string $token): ?array
    {
        try {
            $data = json_decode($token, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($data)) {
                return null;
            }

            $data['_legacy'] = true;

            return $data;
        } catch (\JsonException) {
            return null;
        }
    }
}
