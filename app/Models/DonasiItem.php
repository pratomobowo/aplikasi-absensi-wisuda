<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonasiItem extends Model
{
    protected $table = 'donasi_item';

    public $timestamps = false;

    protected $fillable = ['donasi_id', 'paket_donasi_id', 'nama_paket', 'harga', 'jumlah', 'subtotal'];

    protected function casts(): array
    {
        return ['harga' => 'integer', 'jumlah' => 'integer', 'subtotal' => 'integer'];
    }

    public function donasi(): BelongsTo
    {
        return $this->belongsTo(Donasi::class);
    }
}
