<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kado kebermanfaatan: donasi untuk program kampus (beasiswa, wakaf, lingkungan, dst.)
 * lewat transfer manual dengan kode unik, bukti transfer, dan verifikasi panitia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_donasi', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 40);
            $table->string('nama', 120);
            $table->text('deskripsi')->nullable();
            $table->string('gambar')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('paket_donasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_donasi_id')->constrained('program_donasi')->cascadeOnDelete();
            $table->string('nama', 120);
            $table->string('keterangan')->nullable();
            $table->unsignedInteger('harga');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('donasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 12)->unique();
            $table->foreignId('program_donasi_id')->constrained('program_donasi')->restrictOnDelete();
            $table->foreignId('graduation_event_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nama', 100);
            $table->string('email')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->boolean('tampilkan_nama')->default(true);
            $table->text('ucapan')->nullable();
            $table->boolean('ucapan_tampil')->default(true);
            $table->unsignedInteger('subtotal');
            $table->unsignedSmallInteger('kode_unik');
            $table->unsignedInteger('total');
            $table->string('bukti_path');
            $table->string('status', 20)->default('menunggu');
            $table->string('catatan_admin')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('donasi_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donasi_id')->constrained('donasi')->cascadeOnDelete();
            $table->foreignId('paket_donasi_id')->nullable()->constrained('paket_donasi')->nullOnDelete();
            // Nama dan harga disalin supaya riwayat donasi tidak berubah saat paket diubah.
            $table->string('nama_paket', 120);
            $table->unsignedInteger('harga');
            $table->unsignedSmallInteger('jumlah');
            $table->unsignedInteger('subtotal');
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 64)->primary();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donasi_item');
        Schema::dropIfExists('donasi');
        Schema::dropIfExists('paket_donasi');
        Schema::dropIfExists('program_donasi');
        Schema::dropIfExists('pengaturan');
    }
};
