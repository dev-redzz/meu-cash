<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    use BelongsToCompany;

    protected $fillable = ['code', 'customer_id', 'customer_name', 'customer_phone', 'user_id', 'valid_until', 'subtotal', 'discount', 'total', 'notes', 'status', 'sale_id', 'sent_at'];

    protected function casts(): array
    {
        return ['valid_until' => 'date', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'total' => 'decimal:2', 'sent_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'aberto');
    }

    public function name(): string
    {
        return $this->customer?->name ?: ($this->customer_name ?: 'Cliente sem cadastro');
    }

    public function phone(): ?string
    {
        return $this->customer?->whatsapp ?: ($this->customer?->phone ?: $this->customer_phone);
    }

    public function isOpen(): bool
    {
        return $this->status === 'aberto';
    }

    public function isExpired(): bool
    {
        return $this->isOpen() && $this->valid_until->lt(today());
    }

    /** aberto, vencido, convertido ou recusado. */
    public function state(): string
    {
        return $this->isExpired() ? 'vencido' : $this->status;
    }

    public function stateLabel(): string
    {
        return ['aberto' => 'Aberto', 'vencido' => 'Vencido', 'convertido' => 'Virou venda', 'recusado' => 'Recusado'][$this->state()] ?? $this->status;
    }
}
