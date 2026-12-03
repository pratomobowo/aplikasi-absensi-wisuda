<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Program kado kebermanfaatan, misalnya beasiswa atau penanaman pohon, berisi beberapa paket.
 */
class ProgramDonasi extends Model
{
    protected $table = 'program_donasi';

    protected $fillable = ['kategori', 'nama', 'deskripsi', 'gambar', 'urutan', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'urutan' => 'integer'];
    }

    public function paket(): HasMany
    {
        return $this->hasMany(PaketDonasi::class)->orderBy('urutan')->orderBy('id');
    }

    public function paketAktif(): HasMany
    {
        return $this->paket()->where('aktif', true);
    }

    public function donasi(): HasMany
    {
        return $this->hasMany(Donasi::class);
    }

    public function scopeTampil(Builder $query): void
    {
        $query->where('aktif', true)
            ->whereHas('paket', fn (Builder $q) => $q->where('aktif', true))
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function urlGambar(): ?string
    {
        return $this->gambar ? Storage::disk('public')->url($this->gambar) : null;
    }
}
