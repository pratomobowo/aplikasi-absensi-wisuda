<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyelaraskan repo dengan skema database produksi.
 *
 * Kolom dan tabel di bawah sudah ada di produksi (dibuat oleh migration Mei 2026
 * yang filenya tidak pernah masuk ke repo), tetapi tidak bisa dibangun dari repo.
 * Setiap langkah memeriksa keberadaannya lebih dulu, sehingga di produksi
 * migration ini tidak mengubah apa pun, sedangkan di instalasi baru dan di test
 * (SQLite) skemanya menjadi sama dengan produksi.
 */
return new class extends Migration
{
    public function up(): void
    {
        $kolomMahasiswa = [
            'nim' => fn (Blueprint $t) => $t->string('nim')->nullable(),
            'fakultas' => fn (Blueprint $t) => $t->string('fakultas')->nullable(),
            'jenjang' => fn (Blueprint $t) => $t->string('jenjang')->nullable(),
            'predikat' => fn (Blueprint $t) => $t->string('predikat')->nullable(),
            'tanggal_kelulusan' => fn (Blueprint $t) => $t->date('tanggal_kelulusan')->nullable(),
            'pembimbing_1' => fn (Blueprint $t) => $t->string('pembimbing_1')->nullable(),
            'pembimbing_2' => fn (Blueprint $t) => $t->string('pembimbing_2')->nullable(),
            'tempat_lahir' => fn (Blueprint $t) => $t->string('tempat_lahir')->nullable(),
            'tanggal_lahir' => fn (Blueprint $t) => $t->date('tanggal_lahir')->nullable(),
            'graduation_event_id' => fn (Blueprint $t) => $t->unsignedBigInteger('graduation_event_id')->nullable()->index(),
        ];

        foreach ($kolomMahasiswa as $kolom => $tambah) {
            if (! Schema::hasColumn('mahasiswa', $kolom)) {
                Schema::table('mahasiswa', fn (Blueprint $table) => $tambah($table));
            }
        }

        if (! Schema::hasTable('fakultases')) {
            Schema::create('fakultases', function (Blueprint $table) {
                $table->id();
                $table->string('kode')->nullable();
                $table->string('nama');
                $table->string('nama_en')->nullable();
                $table->string('singkatan')->nullable();
                $table->text('alamat')->nullable();
                $table->string('telepon')->nullable();
                $table->string('email')->nullable();
                $table->string('website')->nullable();
                $table->string('nama_pimpinan')->nullable();
                $table->string('nip_pimpinan')->nullable();
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('program_studis')) {
            Schema::create('program_studis', function (Blueprint $table) {
                $table->id();
                $table->string('kode')->nullable();
                $table->string('nama');
                $table->string('nama_en')->nullable();
                $table->string('singkatan')->nullable();
                $table->unsignedBigInteger('id_fakultas')->nullable();
                $table->string('nama_fakultas')->nullable();
                $table->string('id_jenjang')->nullable();
                $table->string('gelar')->nullable();
                $table->string('akreditasi')->nullable();
                $table->text('alamat')->nullable();
                $table->string('telepon')->nullable();
                $table->string('email')->nullable();
                $table->string('website')->nullable();
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });
        }
    }

    /**
     * Sengaja kosong: migration ini tidak bisa membedakan kolom yang ia buat
     * dari kolom yang memang sudah ada di produksi, jadi rollback tidak boleh
     * menghapus apa pun.
     */
    public function down(): void
    {
    }
};
