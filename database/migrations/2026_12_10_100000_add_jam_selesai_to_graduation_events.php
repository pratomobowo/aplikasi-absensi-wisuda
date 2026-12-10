<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jam selesai acara (untuk wisudawan) dan jam selesai tamu undangan.
 * Kosong berarti jam selesai tidak ditampilkan; jam selesai tamu mengikuti jam selesai acara.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('graduation_events', function (Blueprint $table) {
            $table->time('waktu_selesai')->nullable()->after('time');
            $table->time('waktu_tamu_selesai')->nullable()->after('waktu_tamu');
        });
    }

    public function down(): void
    {
        Schema::table('graduation_events', function (Blueprint $table) {
            $table->dropColumn(['waktu_selesai', 'waktu_tamu_selesai']);
        });
    }
};
