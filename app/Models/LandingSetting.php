<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingSetting extends Model
{
    protected $table = 'landing_settings';

    protected $fillable = [
        'landing_edisi_lomba_id',
        'hero_badge',
        'hero_title',
        'hero_subtitle',
        'about_text',
        'gallery_edisi_lomba_id',
        'navbar_logo_path',
        'navbar_logo_nama_asli',
        'navbar_logo_mime_type',
        'video_path',
        'video_url',
        'login_carousel_items',
        'gallery_items',
        'cta_badge',
        'cta_label',
        'cta_url',
        'pameran_url',
        'faq_items',
    ];

    protected function casts(): array
    {
        return [
            'faq_items' => 'array',
            'login_carousel_items' => 'array',
            'gallery_items' => 'array',
        ];
    }
}
