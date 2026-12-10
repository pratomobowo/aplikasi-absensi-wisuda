<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tamu undangan tidak mendapat nomor kursi, hanya area duduk: VVIP atau VIP.
 * Nomor kursi tetap ada di wisudawan (tabel mahasiswa).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tamu_undangans', function (Blueprint $table) {
            $table->string('kelas_kursi', 10)->nullable()->after('kategori');
        });

        Schema::table('tamu_undangans', function (Blueprint $table) {
            $table->dropColumn('nomor_kursi');
        });
    }

    public function down(): void
    {
        Schema::table('tamu_undangans', function (Blueprint $table) {
            $table->string('nomor_kursi', 20)->nullable()->after('kategori');
        });

        Schema::table('tamu_undangans', function (Blueprint $table) {
            $table->dropColumn('kelas_kursi');
        });
    }
};
