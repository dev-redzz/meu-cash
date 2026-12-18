<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cliente esperando um produto voltar ao estoque ("me avisa quando chegar"). */
class ProductWait extends Model
{
    use BelongsToCompany;

    protected $fillable = ['product_id', 'customer_id', 'name', 'phone', 'note', 'notified_at', 'user_id'];

    protected function casts(): array
    {
        return ['notified_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->whereNull('notified_at');
    }

    public function phone(): ?string
    {
        return $this->customer?->whatsapp ?: ($this->customer?->phone ?: $this->phone);
    }
}
