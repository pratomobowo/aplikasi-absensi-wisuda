<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peserta susulan: lulusan yang di SIAKAD terdaftar di periode wisuda sebelumnya
 * tetapi mengikuti acara wisuda berikutnya. Periode di SIAKAD tidak diubah, jadi
 * penandanya disimpan di sini dan sinkronisasi tidak memindahkannya kembali.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->timestamp('susulan_at')->nullable()->after('graduation_event_id');
            $table->foreignId('susulan_dari_event_id')->nullable()->after('susulan_at')
                ->constrained('graduation_events')->nullOnDelete();
            $table->string('susulan_oleh', 100)->nullable()->after('susulan_dari_event_id');
            $table->string('susulan_alasan', 255)->nullable()->after('susulan_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('susulan_dari_event_id');
            $table->dropColumn(['susulan_at', 'susulan_oleh', 'susulan_alasan']);
        });
    }
};
