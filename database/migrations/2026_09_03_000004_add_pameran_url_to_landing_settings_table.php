<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('landing_settings', 'pameran_url')) {
                $table->string('pameran_url')
                    ->nullable()
                    ->default('https://')
                    ->after('cta_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('landing_settings', function (Blueprint $table) {
            if (Schema::hasColumn('landing_settings', 'pameran_url')) {
                $table->dropColumn('pameran_url');
            }
        });
    }
};
