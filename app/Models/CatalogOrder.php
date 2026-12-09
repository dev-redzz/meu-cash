<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogOrder extends Model
{
    use BelongsToCompany;

    protected $fillable = ['ref', 'customer_name', 'customer_phone', 'delivery', 'address', 'payment', 'note', 'items', 'total', 'status', 'sale_id', 'handled_by', 'handled_at', 'ip'];

    protected $casts = ['items' => 'array', 'total' => 'decimal:2', 'handled_at' => 'datetime'];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pendente');
    }

    public function isPending(): bool
    {
        return $this->status === 'pendente';
    }

    public function name(): string
    {
        return $this->customer_name ?: 'Cliente da loja online';
    }
}
