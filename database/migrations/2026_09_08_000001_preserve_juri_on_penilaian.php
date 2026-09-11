<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penilaian_tahap_dua', function (Blueprint $table) {
            $table->string('juri_nama')->nullable()->after('juri_id');
        });

        DB::statement(
            'UPDATE penilaian_tahap_dua p '
            . 'LEFT JOIN users u ON u.id = p.juri_id '
            . 'SET p.juri_nama = u.name '
            . 'WHERE p.juri_nama IS NULL'
        );

        Schema::table('penilaian_tahap_dua', function (Blueprint $table) {
            $table->dropForeign(['juri_id']);
        });

        DB::statement('ALTER TABLE penilaian_tahap_dua MODIFY juri_id BIGINT UNSIGNED NULL');

        Schema::table('penilaian_tahap_dua', function (Blueprint $table) {
            $table->foreign('juri_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('penilaian_tahap_dua', function (Blueprint $table) {
            $table->dropForeign(['juri_id']);
        });

        DB::statement('ALTER TABLE penilaian_tahap_dua MODIFY juri_id BIGINT UNSIGNED NOT NULL');

        Schema::table('penilaian_tahap_dua', function (Blueprint $table) {
            $table->foreign('juri_id')->references('id')->on('users')->cascadeOnDelete();
            $table->dropColumn('juri_nama');
        });
    }
};
