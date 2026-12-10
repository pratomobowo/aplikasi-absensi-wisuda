<?php

namespace App\Console\Commands;

use App\Services\SyncOtomatis;
use Illuminate\Console\Command;

class SyncOtomatisCommand extends Command
{
    protected $signature = 'wisuda:sync-otomatis';

    protected $description = 'Jalankan sync SIAKAD terjadwal untuk periode yang diatur admin (bila aktif)';

    public function handle(): int
    {
        $hasil = SyncOtomatis::jalankan();

        $this->line(($hasil['dijalankan'] ? 'Dijalankan: ' : 'Dilewati: ') . $hasil['pesan']);

        return self::SUCCESS;
    }
}
