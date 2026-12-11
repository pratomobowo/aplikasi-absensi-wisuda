<?php

namespace App\Services;

use App\Models\GraduationEvent;

/**
 * Denah 3D ruang wisuda per acara, dari resources/denah/acara-{id}.json.
 *
 * Berkasnya ditranskrip dari denah panitia; acara tanpa berkas tidak punya denah 3D.
 */
class DenahKursi
{
    /** @var array<int, array|null> */
    private array $muat = [];

    public function __construct(private ?string $folder = null) {}

    public function path(int $acaraId): string
    {
        return ($this->folder ?? resource_path('denah')).'/acara-'.$acaraId.'.json';
    }

    public function untuk(?GraduationEvent $acara): ?array
    {
        if (! $acara) {
            return null;
        }

        if (! array_key_exists($acara->id, $this->muat)) {
            $path = $this->path($acara->id);
            $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
            $this->muat[$acara->id] = is_array($data) && ! empty($data['kursi']) ? $data : null;
        }

        return $this->muat[$acara->id];
    }

    public function ada(?GraduationEvent $acara): bool
    {
        return $this->untuk($acara) !== null;
    }

    /** Kode kursi tercantum di denah acara ini. */
    public function adaKursi(?GraduationEvent $acara, ?string $kode): bool
    {
        $kode = strtoupper(preg_replace('/\s+/', '', (string) $kode));
        $denah = $this->untuk($acara);

        if ($kode === '' || ! $denah) {
            return false;
        }

        foreach ($denah['kursi'] as [$k]) {
            if (strtoupper((string) $k) === $kode) {
                return true;
            }
        }

        return false;
    }
}
