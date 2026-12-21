<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approval extends Model
{
    use BelongsToCompany;

    public const TYPES = [
        'desconto' => 'Desconto acima do limite',
        'cancelamento' => 'Cancelar venda',
        'estoque' => 'Ajuste de estoque',
    ];

    protected $fillable = ['user_id', 'type', 'status', 'data', 'summary', 'decided_by', 'decided_at', 'used_at'];

    protected function casts(): array
    {
        return ['data' => 'array', 'decided_at' => 'datetime', 'used_at' => 'datetime'];
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pendente');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isApproved(): bool
    {
        return $this->status === 'aprovado';
    }
}
