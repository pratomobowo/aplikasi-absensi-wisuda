<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jam hadir tamu undangan bisa berbeda dari jam mulai acara (wisudawan).
 * Kosong berarti tamu mengikuti jam acara.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('graduation_events', function (Blueprint $table) {
            $table->time('waktu_tamu')->nullable()->after('time');
        });
    }

    public function down(): void
    {
        Schema::table('graduation_events', function (Blueprint $table) {
            $table->dropColumn('waktu_tamu');
        });
    }
};
