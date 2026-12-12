<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Tamu undangan resmi sebuah acara wisuda. Satu baris = satu orang = satu QR.
 */
class TamuUndangan extends Model
{
    public const KATEGORI = [
        'pejabat' => 'Pejabat',
        'senat' => 'Senat',
        'mitra' => 'Mitra',
        'lainnya' => 'Tamu Undangan',
    ];

    /** Area duduk tamu. Tamu tidak mendapat nomor kursi; panitia mengarahkan di dalam area. */
    public const KELAS_KURSI = [
        'vvip' => 'VVIP',
        'vip' => 'VIP',
    ];

    protected $fillable = [
        'graduation_event_id', 'nama', 'jabatan', 'instansi', 'kategori',
        'kelas_kursi', 'email', 'phone', 'catatan',
    ];

    protected $casts = [
        'hadir_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $tamu) {
            // Token tautan undangan dibuat sistem, tidak pernah dari input.
            do {
                $tamu->token = Str::random(64);
            } while (static::where('token', $tamu->token)->exists());

            // Kode QR pendek (QR longgar). Payload terenkripsi lama tetap diterima scanner.
            if (empty($tamu->qr_kode)) {
                $tamu->qr_kode = \App\Services\QRCodeService::kodeUnik(
                    \App\Services\QRCodeService::PREFIX_TAMU, $tamu->getTable()
                );
            }
        });
    }

    public function graduationEvent(): BelongsTo
    {
        return $this->belongsTo(GraduationEvent::class);
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }

    public function sudahHadir(): bool
    {
        return $this->hadir_at !== null;
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? self::KATEGORI['lainnya'];
    }

    public function getKelasKursiLabelAttribute(): ?string
    {
        return self::KELAS_KURSI[$this->kelas_kursi] ?? null;
    }

    /** Tautan halaman undangan milik tamu ini. */
    public function getLinkAttribute(): string
    {
        return route('tamu-invitation.show', ['token' => $this->token]);
    }

    /**
     * Ubah isian bebas (mis. dari Excel) menjadi kunci kategori yang dikenal.
     */
    public static function normalisasiKategori(?string $value): string
    {
        $value = strtolower(trim((string) $value));

        if (isset(self::KATEGORI[$value])) {
            return $value;
        }

        $cocok = array_search($value, array_map('strtolower', self::KATEGORI), true);

        return $cocok !== false ? $cocok : 'lainnya';
    }

    /**
     * Ubah isian bebas (mis. "VVIP", " vip ") menjadi kunci kelas kursi.
     * Kosong menjadi null; isian yang tidak dikenal menjadi false.
     */
    public static function normalisasiKelasKursi(?string $value): string|false|null
    {
        $value = strtolower(str_replace([' ', '-'], '', trim((string) $value)));

        if ($value === '') {
            return null;
        }

        return isset(self::KELAS_KURSI[$value]) ? $value : false;
    }
}
