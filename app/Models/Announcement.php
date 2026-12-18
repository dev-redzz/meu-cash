<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Novidade do Meu Cash, mostrada para todas as lojas em "O que há de novo". */
class Announcement extends Model
{
    protected $fillable = ['title', 'body', 'url', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published_at', '<=', now())->orderByDesc('published_at')->orderByDesc('id');
    }

    /** Novidades que esta pessoa ainda não viu (para conta nova, só as que saíram depois que ela entrou). */
    public static function unseenFor(User $user): Builder
    {
        $since = collect([$user->news_seen_at, $user->created_at?->copy()->subDays(7)])->filter()->max();

        return static::published()->when($since, fn ($q) => $q->where('published_at', '>', $since));
    }
}
