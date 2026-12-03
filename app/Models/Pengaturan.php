<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan aplikasi yang diubah admin dari panel, disimpan sebagai pasangan kunci-nilai.
 */
class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['kunci', 'nilai'];

    /**
     * @param list<string> $kunci
     * @return array<string, ?string>
     */
    public static function ambil(array $kunci): array
    {
        $ada = static::query()->whereIn('kunci', $kunci)->pluck('nilai', 'kunci')->all();

        return array_merge(array_fill_keys($kunci, null), $ada);
    }

    /** @param array<string, ?string> $nilai */
    public static function simpan(array $nilai): void
    {
        foreach ($nilai as $kunci => $isi) {
            static::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $isi]);
        }
    }
}
