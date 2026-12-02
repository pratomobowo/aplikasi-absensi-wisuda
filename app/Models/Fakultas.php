<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fakultas, disinkronkan dari SIAKAD. Kolom `kode` berisi kode fakultas SIAKAD.
 */
class Fakultas extends Model
{
    protected $table = 'fakultases';

    protected $fillable = [
        'kode',
        'nama',
        'nama_en',
        'singkatan',
        'alamat',
        'telepon',
        'email',
        'website',
        'nama_pimpinan',
        'nip_pimpinan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    /**
     * Program studi di bawah fakultas ini (program_studis.id_fakultas = kode fakultas SIAKAD).
     */
    public function programStudis(): HasMany
    {
        return $this->hasMany(ProgramStudi::class, 'id_fakultas', 'kode');
    }
}
