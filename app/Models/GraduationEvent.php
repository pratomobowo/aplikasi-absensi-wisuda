<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
        'waktu_selesai',
        'waktu_tamu',
        'waktu_tamu_selesai',
        'location_name',
        'location_address',
        'location_lat',
        'location_lng',
        'maps_url',
        'feature_image',
        'susunan_acara',
        'rundown_url',
        'video_dresscode_url',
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
            'waktu_selesai' => 'datetime',
            'waktu_tamu' => 'datetime',
            'waktu_tamu_selesai' => 'datetime',
            'location_lat' => 'decimal:8',
            'location_lng' => 'decimal:8',
            'is_active' => 'boolean',
            'status' => 'string',
            'susunan_acara' => 'array',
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
     * Acara yang ditampilkan di halaman publik: yang terdekat, belum lewat, dan belum ditutup.
     */
    public static function publik(): ?self
    {
        return static::query()
            ->notArchived()
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->orderBy('id')
            ->first();
    }

    public function layoutWisuda(): HasOne
    {
        return $this->hasOne(LayoutWisuda::class);
    }

    /**
     * Susunan acara yang sudah dirapikan: hanya bagian yang punya langkah.
     *
     * @return list<array{judul: string, langkah: list<array{waktu: ?string, judul: string, keterangan: ?string, sorotan: bool}>}>
     */
    public function susunan(): array
    {
        return collect($this->susunan_acara ?? [])
            ->map(fn ($bagian) => [
                'judul' => trim((string) ($bagian['judul'] ?? '')),
                'langkah' => collect($bagian['langkah'] ?? [])
                    ->filter(fn ($l) => filled($l['judul'] ?? null))
                    ->map(fn ($l) => [
                        'waktu' => filled($l['waktu'] ?? null) ? trim($l['waktu']) : null,
                        'judul' => trim($l['judul']),
                        'keterangan' => filled($l['keterangan'] ?? null) ? trim($l['keterangan']) : null,
                        'sorotan' => (bool) ($l['sorotan'] ?? false),
                    ])->values()->all(),
            ])
            ->filter(fn ($b) => $b['langkah'] !== [])
            ->values()
            ->all();
    }

    /**
     * Video dress code dari tautan Google Drive atau YouTube.
     *
     * @return array{jenis: string, url: string, embed: string, thumbnail: string}|null
     */
    public function videoDresscode(): ?array
    {
        return self::bacaVideo($this->video_dresscode_url);
    }

    /**
     * @return array{jenis: string, url: string, embed: string, thumbnail: string}|null
     */
    public static function bacaVideo(?string $url): ?array
    {
        if (blank($url)) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if (in_array($host, ['drive.google.com', 'docs.google.com'], true)) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $id = preg_match('~/file/d/([\w-]{10,})~', $url, $m) ? $m[1] : ($query['id'] ?? null);

            return is_string($id) && preg_match('~^[\w-]{10,}$~', $id) ? [
                'jenis' => 'drive',
                'url' => "https://drive.google.com/file/d/{$id}/view",
                'embed' => "https://drive.google.com/file/d/{$id}/preview",
                'thumbnail' => "https://drive.google.com/thumbnail?id={$id}&sz=w1280",
            ] : null;
        }

        $id = null;
        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $id = trim((string) parse_url($url, PHP_URL_PATH), '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $id = $query['v'] ?? (preg_match('~/(?:embed|shorts|live)/([\w-]{11})~', $url, $m) ? $m[1] : null);
        }

        return is_string($id) && preg_match('~^[\w-]{11}$~', $id) ? [
            'jenis' => 'youtube',
            'url' => "https://www.youtube.com/watch?v={$id}",
            'embed' => "https://www.youtube-nocookie.com/embed/{$id}?autoplay=1",
            'thumbnail' => "https://i.ytimg.com/vi/{$id}/hqdefault.jpg",
        ] : null;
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

    /** Jam acara untuk wisudawan: "06.30" atau "06.30–12.00" bila jam selesai diisi. */
    public function jamAcara(): string
    {
        return self::rentangJam($this->time, $this->waktu_selesai);
    }

    /**
     * Jam tamu undangan: mulai mengikuti jam acara bila tidak diatur,
     * selesai mengikuti jam selesai acara bila tidak diatur.
     */
    public function jamHadirTamu(): string
    {
        return self::rentangJam($this->waktu_tamu ?? $this->time, $this->waktu_tamu_selesai ?? $this->waktu_selesai);
    }

    private static function rentangJam(?\DateTimeInterface $mulai, ?\DateTimeInterface $selesai): string
    {
        if (! $mulai) {
            return '';
        }

        return $mulai->format('H.i') . ($selesai ? "\u{2013}" . $selesai->format('H.i') : '');
    }
}
