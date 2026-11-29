<?php

namespace App\Models;

use App\Enums\NewsKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Actu de l'accueil : résultat, premières sélections ou record tirés de la base (xv:generate-news),
 * ou titre d'un article de presse (titre + source + date + lien, rien d'autre).
 */
class NewsItem extends Model
{
    protected $fillable = ['kind', 'title', 'detail', 'url', 'source', 'published_at', 'match_id', 'player_id'];

    protected $casts = [
        'kind' => NewsKind::class,
        'published_at' => 'datetime',
    ];

    public function match(): BelongsTo
    {
        return $this->belongsTo(RugbyMatch::class, 'match_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** Plus récentes d'abord ; le même jour, dans l'ordre de création (résultat, premières sélections, records) */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderBy('id');
    }
}
