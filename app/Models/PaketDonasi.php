<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaketDonasi extends Model
{
    protected $table = 'paket_donasi';

    protected $fillable = ['program_donasi_id', 'nama', 'keterangan', 'harga', 'urutan', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'harga' => 'integer', 'urutan' => 'integer'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(ProgramDonasi::class, 'program_donasi_id');
    }
}
