<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Satu kiriman kado kebermanfaatan: paket yang dipilih, data pengirim, dan bukti transfer.
 * Baru dihitung sebagai "terkumpul" dan ucapannya tampil setelah diterima panitia.
 */
class Donasi extends Model
{
    public const MENUNGGU = 'menunggu';
    public const DITERIMA = 'diterima';
    public const DITOLAK = 'ditolak';

    public const STATUS = [
        self::MENUNGGU => 'Menunggu verifikasi',
        self::DITERIMA => 'Diterima',
        self::DITOLAK => 'Ditolak',
    ];

    protected $table = 'donasi';

    protected $fillable = [
        'kode', 'program_donasi_id', 'graduation_event_id', 'nama', 'email', 'no_hp',
        'tampilkan_nama', 'ucapan', 'ucapan_tampil', 'subtotal', 'kode_unik', 'total',
        'bukti_path', 'status', 'catatan_admin', 'diverifikasi_oleh', 'diverifikasi_at',
    ];

    protected function casts(): array
    {
        return [
            'tampilkan_nama' => 'boolean',
            'ucapan_tampil' => 'boolean',
            'subtotal' => 'integer',
            'kode_unik' => 'integer',
            'total' => 'integer',
            'diverifikasi_at' => 'datetime',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(ProgramDonasi::class, 'program_donasi_id');
    }

    public function acara(): BelongsTo
    {
        return $this->belongsTo(GraduationEvent::class, 'graduation_event_id');
    }

    public function item(): HasMany
    {
        return $this->hasMany(DonasiItem::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function scopeDiterima(Builder $query): void
    {
        $query->where('status', self::DITERIMA);
    }

    public function namaTampil(): string
    {
        return $this->tampilkan_nama ? $this->nama : 'Donatur anonim';
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /** Kode pendek untuk dicocokkan dengan mutasi rekening dan disebut saat menghubungi panitia. */
    public static function kodeBaru(): string
    {
        do {
            $kode = 'KD-'.Str::upper(Str::random(6));
            $kode = strtr($kode, ['0' => '8', 'O' => 'P', '1' => '7', 'I' => 'J', 'L' => 'K']);
        } while (static::query()->where('kode', $kode)->exists());

        return $kode;
    }

    /**
     * Tiga digit penanda di akhir nominal, supaya transfer mudah dicocokkan dengan donasinya.
     * Dihindari kode yang membuat total sama dengan donasi lain yang masih menunggu.
     */
    public static function kodeUnikBaru(int $subtotal): int
    {
        for ($i = 0; $i < 30; $i++) {
            $kode = random_int(101, 999);
            $bentrok = static::query()
                ->where('status', self::MENUNGGU)
                ->where('total', $subtotal + $kode)
                ->exists();

            if (! $bentrok) {
                return $kode;
            }
        }

        return random_int(101, 999);
    }

    public const PENGATURAN = ['donasi_aktif', 'donasi_bank', 'donasi_rekening', 'donasi_atas_nama'];

    /**
     * Rekening tujuan transfer, atau null bila belum lengkap diisi admin.
     *
     * @return array{bank: string, nomor: string, atas_nama: string}|null
     */
    public static function rekening(): ?array
    {
        $p = Pengaturan::ambil(self::PENGATURAN);

        if (blank($p['donasi_bank']) || blank($p['donasi_rekening']) || blank($p['donasi_atas_nama'])) {
            return null;
        }

        return ['bank' => $p['donasi_bank'], 'nomor' => $p['donasi_rekening'], 'atas_nama' => $p['donasi_atas_nama']];
    }

    /** Ajakan donasi tampil di halaman publik bila diaktifkan admin dan rekening sudah lengkap. */
    public static function dibuka(): bool
    {
        return Pengaturan::ambil(['donasi_aktif'])['donasi_aktif'] === '1' && self::rekening() !== null;
    }

    public static function rupiah(int $nilai): string
    {
        return 'Rp'.number_format($nilai, 0, ',', '.');
    }
}
