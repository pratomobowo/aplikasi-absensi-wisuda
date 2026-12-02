<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Panitia wisuda per acara (mahasiswa, dosen, atau tendik dari SIAKAD), dan penanda
     * akun yang masuk lewat SSO.
     */
    public function up(): void
    {
        Schema::create('panitia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('graduation_event_id')->constrained('graduation_events')->cascadeOnDelete();
            $table->string('jenis', 20);             // mahasiswa | dosen | tendik
            $table->string('nomor_induk', 50);       // NIM untuk mahasiswa, NIP untuk dosen/tendik
            $table->string('nidn', 50)->nullable();
            $table->string('nama');
            $table->string('email')->nullable();
            $table->string('unit')->nullable();      // program studi / home base / satuan kerja
            $table->string('peran', 20)->default('scanner'); // scanner | admin
            $table->string('tugas')->nullable();     // keterangan bebas, mis. "Penerima tamu"
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('terakhir_masuk_at')->nullable();
            $table->timestamps();

            $table->unique(['graduation_event_id', 'jenis', 'nomor_induk']);
            $table->index('nomor_induk');
            $table->index('email');
        });

        Schema::table('users', function (Blueprint $table) {
            // Identitas SSO (klaim "sub") dan penanda akun yang hanya berlaku selama terdaftar sebagai panitia.
            $table->string('sso_sub')->nullable()->unique()->after('role');
            $table->boolean('khusus_panitia')->default(false)->after('sso_sub');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['sso_sub']);
            $table->dropColumn(['sso_sub', 'khusus_panitia']);
        });

        Schema::dropIfExists('panitia');
    }
};
