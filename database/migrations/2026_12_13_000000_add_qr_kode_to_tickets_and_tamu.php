<?php

use App\Services\QRCodeService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kode QR pendek (mis. "W-ABCD...") supaya QR undangan jauh lebih longgar dan mudah dipindai.
 * Token terenkripsi lama (qr_token_mahasiswa / payload tamu) tidak diubah dan tetap berlaku.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('graduation_tickets', function (Blueprint $table) {
            $table->string('qr_kode', 20)->nullable()->unique()->after('qr_token_mahasiswa');
        });

        Schema::table('tamu_undangans', function (Blueprint $table) {
            $table->string('qr_kode', 20)->nullable()->unique()->after('token');
        });

        $this->isiKode('graduation_tickets', QRCodeService::PREFIX_WISUDAWAN);
        $this->isiKode('tamu_undangans', QRCodeService::PREFIX_TAMU);
    }

    public function down(): void
    {
        Schema::table('graduation_tickets', function (Blueprint $table) {
            $table->dropUnique(['qr_kode']);
            $table->dropColumn('qr_kode');
        });

        Schema::table('tamu_undangans', function (Blueprint $table) {
            $table->dropUnique(['qr_kode']);
            $table->dropColumn('qr_kode');
        });
    }

    private function isiKode(string $tabel, string $prefix): void
    {
        DB::table($tabel)->whereNull('qr_kode')->orderBy('id')->select('id')
            ->chunkById(200, function ($baris) use ($tabel, $prefix) {
                foreach ($baris as $b) {
                    DB::table($tabel)->where('id', $b->id)->update([
                        'qr_kode' => QRCodeService::kodeUnik($prefix, $tabel),
                    ]);
                }
            });
    }
};
