<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    use BelongsToCompany;

    protected $fillable = ['opened_by', 'closed_by', 'opened_at', 'closed_at', 'opening_amount', 'expected_amount', 'counted_amount', 'counts', 'notes'];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime', 'closed_at' => 'datetime', 'counts' => 'array',
            'opening_amount' => 'decimal:2', 'expected_amount' => 'decimal:2', 'counted_amount' => 'decimal:2',
        ];
    }

    public static function current(): ?self
    {
        return self::whereNull('closed_at')->latest('id')->first();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function difference(): ?float
    {
        return $this->counted_amount === null ? null : round((float) $this->counted_amount - (float) $this->expected_amount, 2);
    }
}
