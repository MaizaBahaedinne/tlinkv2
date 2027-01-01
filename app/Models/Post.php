<?php

namespace App\Models;

use App\Support\PostAudience;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'scope',
        'node_id',
        'governorate_id',
        'type',
        'visibility',
        'sentiment',
        'content',
        'comments_enabled',
        'is_site_news',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'comments_enabled' => 'boolean',
        'is_site_news' => 'boolean',
    ];

    /**
     * Publications que l'utilisateur (ou un visiteur, null) a le droit de lire : voir {@see PostAudience}.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return PostAudience::apply($query, $user);
    }

    public function isVisibleTo(?User $user): bool
    {
        return self::query()->whereKey($this->getKey())->visibleTo($user)->exists();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PostAttachment::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(PostReaction::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(PostShare::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(PostView::class);
    }
}
