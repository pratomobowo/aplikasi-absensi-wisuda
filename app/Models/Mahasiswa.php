<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mahasiswa extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'npm',
        'nim',
        'password',
        'password_changed_at',
        'nama',
        'program_studi',
        'fakultas',
        'jenjang',
        'ipk',
        'predikat',
        'yudisium',
        'tanggal_kelulusan',
        'email',
        'phone',
        'tempat_lahir',
        'tanggal_lahir',
        'nomor_kursi',
        'judul_skripsi',
        'pembimbing_1',
        'pembimbing_2',
        'foto_wisuda',
        'graduation_event_id',
    ];

    /**
     * The attributes that should be hidden.
     *
     * @var array<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'ipk' => 'float',
        'password' => 'hashed',
        'password_changed_at' => 'datetime',
        'tanggal_kelulusan' => 'date',
        'tanggal_lahir' => 'date',
        'susulan_at' => 'datetime',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mahasiswa';

    /**
     * Get the graduation tickets for the mahasiswa.
     */
    public function graduationTickets(): HasMany
    {
        return $this->hasMany(GraduationTicket::class);
    }

    /**
     * Acara wisuda tempat mahasiswa ini terdaftar (diisi oleh sinkronisasi SIAKAD).
     */
    public function graduationEvent(): BelongsTo
    {
        return $this->belongsTo(GraduationEvent::class);
    }

    /**
     * Acara di periode SIAKAD-nya, bila wisudawan ini peserta susulan.
     */
    public function susulanDariEvent(): BelongsTo
    {
        return $this->belongsTo(GraduationEvent::class, 'susulan_dari_event_id');
    }

    /**
     * Peserta susulan: terdaftar di periode wisuda sebelumnya di SIAKAD, tetapi
     * mengikuti acara yang lebih baru. Sinkronisasi tidak memindahkan acaranya.
     */
    public function isSusulan(): bool
    {
        return $this->susulan_at !== null;
    }

    public function scopeSusulan($query)
    {
        return $query->whereNotNull('susulan_at');
    }

    /**
     * Wisudawan sebuah acara wisuda: yang ditautkan ke acara itu, atau (data lama
     * yang belum ditautkan) yang punya tiket di acara itu.
     */
    public function scopePesertaAcara($query, GraduationEvent|int $event)
    {
        $eventId = $event instanceof GraduationEvent ? $event->id : $event;

        return $query->where(function ($q) use ($eventId) {
            $q->where('graduation_event_id', $eventId)
                ->orWhere(function ($q2) use ($eventId) {
                    $q2->whereNull('graduation_event_id')
                        ->whereHas('graduationTickets', fn ($t) => $t->where('graduation_event_id', $eventId));
                });
        });
    }

    /**
     * Mahasiswa yang belum masuk acara wisuda mana pun (tanpa tautan dan tanpa tiket).
     */
    public function scopeTanpaAcara($query)
    {
        return $query->whereNull('graduation_event_id')->whereDoesntHave('graduationTickets');
    }

    /**
     * Get the full name accessor.
     */
    public function getFullNameAttribute(): string
    {
        return $this->nama;
    }

    /**
     * Get the active graduation ticket for this mahasiswa.
     */
    public function getActiveTicket(): ?GraduationTicket
    {
        return $this->graduationTickets()
            ->whereHas('graduationEvent', function ($query) {
                $query->where('is_active', true);
            })
            ->first();
    }

    /**
     * Get the name of the unique identifier for the user.
     */
    public function getAuthIdentifierName(): string
    {
        return 'npm';
    }

    /**
     * Get the password for the user.
     */
    public function getAuthPassword(): ?string
    {
        return $this->password;
    }

    /**
     * Get the foto wisuda URL.
     */
    public function getFotoWisudaUrlAttribute(): ?string
    {
        if ($this->hasFotoWisuda()) {
            return asset('storage/graduation-photos/' . $this->foto_wisuda);
        }
        return null;
    }

    /**
     * Check if mahasiswa has uploaded foto wisuda (file exists in storage).
     */
    public function hasFotoWisuda(): bool
    {
        if (empty($this->foto_wisuda)) {
            return false;
        }
        return \Illuminate\Support\Facades\Storage::disk('public')->exists('graduation-photos/' . $this->foto_wisuda);
    }

    /**
     * Check if mahasiswa has changed their password from the default.
     * Returns true if password_changed_at is set, false if NULL (never changed).
     */
    public function hasChangedPassword(): bool
    {
        return !is_null($this->password_changed_at);
    }

    /**
     * Mark password as changed by setting password_changed_at to current timestamp.
     */
    public function markPasswordAsChanged(): void
    {
        $this->update([
            'password_changed_at' => now(),
        ]);
    }
}
