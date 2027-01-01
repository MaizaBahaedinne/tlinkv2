<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Contenu de la page vitrine d'une application ou d'un projet (voir App\Support\Showcases pour sa structure). */
class ShowcasePage extends Model
{
    public const MAX_PHOTOS = 8;

    protected $fillable = ['key', 'content', 'color', 'cover_path', 'gallery', 'partner_ids', 'news_ids', 'event_ids', 'is_published'];

    protected $casts = [
        'content' => 'array',
        'gallery' => 'array',
        'partner_ids' => 'array',
        'news_ids' => 'array',
        'event_ids' => 'array',
        'is_published' => 'boolean',
    ];
}
