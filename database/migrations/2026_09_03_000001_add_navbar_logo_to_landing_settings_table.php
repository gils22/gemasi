<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('landing_settings', 'navbar_logo_path')) {
                $table->string('navbar_logo_path')->nullable()->after('about_text');
            }
            if (!Schema::hasColumn('landing_settings', 'navbar_logo_nama_asli')) {
                $table->string('navbar_logo_nama_asli')->nullable()->after('navbar_logo_path');
            }
            if (!Schema::hasColumn('landing_settings', 'navbar_logo_mime_type')) {
                $table->string('navbar_logo_mime_type')->nullable()->after('navbar_logo_nama_asli');
            }
        });
    }

    public function down(): void
    {
        Schema::table('landing_settings', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('landing_settings', 'navbar_logo_path') ? 'navbar_logo_path' : null,
                Schema::hasColumn('landing_settings', 'navbar_logo_nama_asli') ? 'navbar_logo_nama_asli' : null,
                Schema::hasColumn('landing_settings', 'navbar_logo_mime_type') ? 'navbar_logo_mime_type' : null,
            ]);

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
