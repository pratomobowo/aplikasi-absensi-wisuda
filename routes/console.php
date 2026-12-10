<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sync SIAKAD otomatis (lihat App\Services\SyncOtomatis); butuh cron `php artisan schedule:run` tiap menit.
Illuminate\Support\Facades\Schedule::command('wisuda:sync-otomatis')
    ->cron(App\Services\SyncOtomatis::JADWAL)
    ->withoutOverlapping(10);
