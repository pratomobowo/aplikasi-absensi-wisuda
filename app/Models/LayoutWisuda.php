<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class LayoutWisuda extends Model
{
    protected $fillable = [
        'graduation_event_id',
        'title',
        'filename',
        'original_filename',
        'file_size',
    ];

    public function acara(): BelongsTo
    {
        return $this->belongsTo(GraduationEvent::class, 'graduation_event_id');
    }

    public function getUrlAttribute()
    {
        if ($this->filename) {
            return asset('storage/layout-wisuda/' . $this->filename);
        }
        return null;
    }

    /** Layout berupa gambar (JPG/PNG/WebP), bukan PDF. */
    public function isGambar(): bool
    {
        return in_array(strtolower(pathinfo((string) $this->filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    public function getHumanFileSizeAttribute()
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }
}
