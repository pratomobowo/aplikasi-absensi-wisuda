<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Panitia satu acara wisuda. Orangnya dipilih dari SIAKAD (mahasiswa, dosen, atau tendik);
 * hak aksesnya berlaku selama acaranya belum selesai.
 */
class Panitia extends Model
{
    protected $table = 'panitia';

    public const JENIS = [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'tendik' => 'Tendik',
    ];

    public const PERAN = [
        'scanner' => 'Petugas scan',
        'admin' => 'Admin',
    ];

    protected $fillable = [
        'graduation_event_id',
        'jenis',
        'nomor_induk',
        'nidn',
        'nama',
        'email',
        'unit',
        'peran',
        'tugas',
        'user_id',
        'terakhir_masuk_at',
    ];

    protected function casts(): array
    {
        return [
            'terakhir_masuk_at' => 'datetime',
        ];
    }

    public function graduationEvent(): BelongsTo
    {
        return $this->belongsTo(GraduationEvent::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? ucfirst((string) $this->jenis);
    }

    public function getPeranLabelAttribute(): string
    {
        return self::PERAN[$this->peran] ?? ucfirst((string) $this->peran);
    }

    /** Label nomor induk sesuai jenisnya. */
    public function getLabelNomorAttribute(): string
    {
        return $this->jenis === 'mahasiswa' ? 'NIM' : 'NIP';
    }

    /**
     * Panitia yang masih berlaku: acaranya belum selesai.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereHas('graduationEvent', fn ($event) => $event->where('status', '!=', 'completed'));
    }

    /**
     * Panitia yang cocok dengan identitas dari SSO.
     *
     * Nomor induk (NIM/NIP/NIDN) selalu dipakai. Email hanya dipakai sebagai cadangan dan
     * hanya bila SSO menyatakan email itu sudah terverifikasi.
     *
     * @param  array{nim?: ?string, nip?: ?string, nidn?: ?string, email?: ?string}  $identitas
     */
    public function scopeMilik(Builder $query, array $identitas): Builder
    {
        // Nomor boleh lebih dari satu: orang dengan beberapa identitas kampus (lihat SsoController::identitas()).
        $nim = self::daftar($identitas['nomor']['nim'] ?? $identitas['nim'] ?? null);
        $nip = self::daftar($identitas['nomor']['nip'] ?? $identitas['nip'] ?? null);
        $nidn = self::daftar($identitas['nomor']['nidn'] ?? $identitas['nidn'] ?? null);
        $email = self::bersih($identitas['email'] ?? null);

        return $query->where(function (Builder $q) use ($nim, $nip, $nidn, $email) {
            $q->whereRaw('1 = 0');

            if ($nim !== []) {
                $q->orWhere(fn (Builder $w) => $w->where('jenis', 'mahasiswa')->whereIn('nomor_induk', $nim));
            }

            if ($nip !== []) {
                $q->orWhere(fn (Builder $w) => $w->where('jenis', '!=', 'mahasiswa')->whereIn('nomor_induk', $nip));
            }

            if ($nidn !== []) {
                $q->orWhere(fn (Builder $w) => $w->where('jenis', '!=', 'mahasiswa')
                    ->where(fn (Builder $n) => $n->whereIn('nidn', $nidn)->orWhereIn('nomor_induk', $nidn)));
            }

            if ($email !== null) {
                $q->orWhereRaw('lower(email) = ?', [mb_strtolower($email)]);
            }
        });
    }

    /**
     * @return list<string>
     */
    private static function daftar(mixed $nilai): array
    {
        return array_values(array_unique(array_filter(array_map([self::class, 'bersih'], (array) $nilai), fn ($n) => $n !== null)));
    }

    private static function bersih(mixed $nilai): ?string
    {
        $nilai = is_scalar($nilai) ? trim((string) $nilai) : '';

        return $nilai === '' ? null : $nilai;
    }
}
