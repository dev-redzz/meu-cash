<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Aparelho (navegador) onde a pessoa já entrou. Reconhecido por um cookie próprio. */
class UserDevice extends Model
{
    protected $fillable = ['user_id', 'token_hash', 'name', 'ip', 'last_used_at', 'verified_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'verified_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
