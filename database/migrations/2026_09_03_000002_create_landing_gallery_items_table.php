<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_gallery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edisi_lomba_id')->constrained('edisi_lomba')->cascadeOnDelete();
            $table->string('path');
            $table->string('name')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['edisi_lomba_id', 'sort_order']);
        });

        $legacy = DB::table('landing_settings')->value('gallery_items');
        $editionId = DB::table('edisi_lomba')->where('status', 'aktif')->value('id')
            ?? DB::table('edisi_lomba')->where('aktif', true)->value('id');
        $items = is_string($legacy) ? json_decode($legacy, true) : $legacy;

        if ($editionId && is_array($items)) {
            foreach (array_values($items) as $index => $item) {
                if (is_array($item) && !empty($item['path'])) {
                    DB::table('landing_gallery_items')->insert([
                        'edisi_lomba_id' => $editionId,
                        'path' => $item['path'],
                        'name' => $item['name'] ?? basename($item['path']),
                        'sort_order' => $index,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_gallery_items');
    }
};
