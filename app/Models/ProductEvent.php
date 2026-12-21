<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductEvent extends Model
{
    use BelongsToCompany;

    /** Motivos de perda ou quebra. */
    public const REASONS = [
        'danificado' => 'Danificado / quebrou',
        'defeito' => 'Defeito de fábrica',
        'sumiu' => 'Sumiu / furto',
        'vencido' => 'Vencido',
        'uso_interno' => 'Uso da loja',
        'brinde' => 'Brinde',
        'outro' => 'Outro',
    ];

    protected $fillable = ['product_id', 'user_id', 'type', 'quantity', 'old_value', 'new_value', 'reason', 'note'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'old_value' => 'decimal:2', 'new_value' => 'decimal:2'];
    }

    public static function record(Product $product, string $type, array $data = []): self
    {
        return self::create($data + ['product_id' => $product->id, 'user_id' => auth()->id(), 'type' => $type]);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reasonLabel(): ?string
    {
        return $this->reason ? (self::REASONS[$this->reason] ?? $this->reason) : null;
    }
}
