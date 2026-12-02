<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GraduationEvent extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'date',
        'time',
        'location_name',
        'location_address',
        'location_lat',
        'location_lng',
        'maps_url',
        'feature_image',
        'is_active',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'time' => 'datetime',
            'location_lat' => 'decimal:8',
            'location_lng' => 'decimal:8',
            'is_active' => 'boolean',
            'status' => 'string',
        ];
    }

    public function isUpcoming(): bool
    {
        return $this->status === 'upcoming';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isArchived(): bool
    {
        return $this->status === 'completed';
    }

    public function scopeNotArchived($query)
    {
        return $query->where('status', '!=', 'completed');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Get the graduation tickets for the event.
     */
    public function graduationTickets(): HasMany
    {
        return $this->hasMany(GraduationTicket::class);
    }

    /**
     * Wisudawan yang ditautkan ke acara ini.
     */
    public function peserta(): HasMany
    {
        return $this->hasMany(Mahasiswa::class);
    }

    /**
     * Tamu undangan resmi acara ini.
     */
    public function tamuUndangan(): HasMany
    {
        return $this->hasMany(TamuUndangan::class);
    }

    /**
     * Panitia acara ini.
     */
    public function panitia(): HasMany
    {
        return $this->hasMany(Panitia::class);
    }

    /**
     * Acara yang punya wisudawan (tertaut atau lewat tiket), terbaru lebih dulu.
     */
    public function scopePunyaPeserta($query)
    {
        return $query->where(function ($q) {
            $q->whereHas('peserta')->orWhereHas('graduationTickets.mahasiswa');
        })->orderByDesc('date')->orderByDesc('id');
    }

    /**
     * Acara yang ditampilkan lebih dulu dari daftar yang diberikan: yang berstatus
     * aktif, lalu yang akan datang paling dekat, lalu yang paling baru.
     *
     * @param  \Illuminate\Support\Collection<int, self>  $events
     */
    public static function utamaDari($events): ?self
    {
        $hariIni = now()->toDateString();

        return $events->where('status', 'active')->sortByDesc('date')->first()
            ?? $events->filter(fn (self $e) => $e->date->toDateString() >= $hariIni)->sortBy('date')->first()
            ?? $events->sortByDesc('date')->first();
    }

    /**
     * Get the buku wisuda for the event.
     */
    public function bukuWisuda(): HasMany
    {
        return $this->hasMany(BukuWisuda::class);
    }

    /**
     * Scope a query to only include active events (status = active).
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope a query to only include upcoming events (based on date, not status).
     */
    public function scopeUpcoming($query)
    {
        return $query->where('date', '>=', now()->toDateString())
            ->orderBy('date', 'asc');
    }

    /**
     * Get the Google Maps embed URL for the event location.
     */
    public function getMapEmbedUrl(): ?string
    {
        if (!$this->location_lat || !$this->location_lng) {
            return null;
        }

        $apiKey = config('services.google_maps.api_key', '');
        
        return sprintf(
            'https://www.google.com/maps/embed/v1/place?key=%s&q=%s,%s',
            $apiKey,
            $this->location_lat,
            $this->location_lng
        );
    }
}
