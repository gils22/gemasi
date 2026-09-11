<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Gallery is shared across editions, so existing images no longer need an edition.
        DB::statement('ALTER TABLE landing_gallery_items MODIFY edisi_lomba_id BIGINT UNSIGNED NULL');
        DB::table('landing_gallery_items')->update(['edisi_lomba_id' => null]);
    }

    public function down(): void
    {
        $editionId = DB::table('edisi_lomba')
            ->where('status', 'aktif')
            ->value('id')
            ?? DB::table('edisi_lomba')->orderByDesc('tahun')->value('id');

        if ($editionId) {
            DB::table('landing_gallery_items')->update(['edisi_lomba_id' => $editionId]);
        }

        DB::statement('ALTER TABLE landing_gallery_items MODIFY edisi_lomba_id BIGINT UNSIGNED NOT NULL');
    }
};
