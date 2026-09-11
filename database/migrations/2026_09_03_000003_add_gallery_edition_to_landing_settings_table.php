<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('landing_settings', 'gallery_edisi_lomba_id')) {
                $table->foreignId('gallery_edisi_lomba_id')
                    ->nullable()
                    ->after('about_text')
                    ->constrained('edisi_lomba')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('landing_settings', function (Blueprint $table) {
            if (Schema::hasColumn('landing_settings', 'gallery_edisi_lomba_id')) {
                $table->dropForeign(['gallery_edisi_lomba_id']);
                $table->dropColumn('gallery_edisi_lomba_id');
            }
        });
    }
};
