<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Konten halaman publik yang berganti tiap acara: susunan acara, tautan rundown,
 * video dress code, dan layout PDF. Sebelumnya semua ini ditulis langsung di view.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('graduation_events', function (Blueprint $table) {
            $table->json('susunan_acara')->nullable()->after('feature_image');
            $table->string('rundown_url', 2048)->nullable()->after('susunan_acara');
            $table->string('video_dresscode_url', 2048)->nullable()->after('rundown_url');
        });

        Schema::table('layout_wisudas', function (Blueprint $table) {
            $table->foreignId('graduation_event_id')->nullable()->after('id')
                ->unique()->constrained('graduation_events')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('layout_wisudas', function (Blueprint $table) {
            $table->dropForeign(['graduation_event_id']);
            $table->dropUnique(['graduation_event_id']);
            $table->dropColumn('graduation_event_id');
        });

        Schema::table('graduation_events', function (Blueprint $table) {
            $table->dropColumn(['susunan_acara', 'rundown_url', 'video_dresscode_url']);
        });
    }
};
