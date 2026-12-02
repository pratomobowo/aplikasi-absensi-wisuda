<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tamu undangan resmi (pejabat, senat, mitra) sebuah acara wisuda.
 * Terpisah dari mahasiswa: tamu tidak punya data akademik dan hanya dicatat kehadirannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tamu_undangans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('graduation_event_id')->constrained()->cascadeOnDelete();
            $table->string('nama');
            $table->string('jabatan')->nullable();
            $table->string('instansi')->nullable();
            $table->string('kategori', 30)->default('lainnya');
            $table->string('nomor_kursi', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('catatan')->nullable();
            $table->string('token', 64)->unique();
            $table->timestamp('hadir_at')->nullable();
            $table->foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['graduation_event_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tamu_undangans');
    }
};
