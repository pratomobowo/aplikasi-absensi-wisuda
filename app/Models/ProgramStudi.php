<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Program studi, disinkronkan dari SIAKAD.
 *
 * `kode` adalah kode program studi SIAKAD (mis. 61201), `id_fakultas` adalah
 * kode fakultas SIAKAD, dan `nama` disimpan tanpa awalan jenjang.
 */
class ProgramStudi extends Model
{
    protected $table = 'program_studis';

    protected $fillable = [
        'kode',
        'nama',
        'nama_en',
        'singkatan',
        'id_fakultas',
        'nama_fakultas',
        'id_jenjang',
        'gelar',
        'akreditasi',
        'alamat',
        'telepon',
        'email',
        'website',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class, 'id_fakultas', 'kode');
    }
}
