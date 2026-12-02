<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop every index that references `fakultas` first. MySQL removes the
        // column from its indexes on its own, but SQLite refuses to drop a column
        // that is still indexed, which broke the test suite.
        $indexes = collect(Schema::getIndexes('mahasiswa'))
            ->filter(fn (array $index) => in_array('fakultas', $index['columns'], true))
            ->pluck('name')
            ->all();

        Schema::table('mahasiswa', function (Blueprint $table) use ($indexes) {
            foreach ($indexes as $index) {
                $table->dropIndex($index);
            }
        });

        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->dropColumn('fakultas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->string('fakultas')->nullable()->after('program_studi');
        });
    }
};
