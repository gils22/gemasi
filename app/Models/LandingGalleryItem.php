<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingGalleryItem extends Model
{
    protected $table = 'landing_gallery_items';

    protected $fillable = [
        'edisi_lomba_id',
        'path',
        'name',
        'sort_order',
    ];
}
