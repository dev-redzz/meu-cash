<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'category_id', 'name', 'brand', 'model', 'barcode', 'purchase_date', 'purchase_price', 'expenses_total',
        'sale_price', 'initial_quantity', 'quantity', 'min_stock', 'status', 'notes', 'photos',
        'ncm', 'cest', 'cfop', 'csosn', 'origin', 'unit', 'in_catalog', 'description', 'featured',
        'variant_group', 'size', 'color', 'extra',
    ];

    /** Campos iguais em todos os tamanhos e cores de uma grade. */
    public const SHARED = [
        'name', 'category_id', 'brand', 'model', 'purchase_price', 'sale_price', 'description', 'in_catalog', 'featured',
        'ncm', 'cest', 'cfop', 'csosn', 'origin', 'unit',
    ];

    /** Ordem natural das letras de tamanho (o resto vai por número ou alfabeto). */
    private const SIZE_ORDER = ['RN', 'PP', 'P', 'M', 'G', 'GG', 'XG', 'G1', 'G2', 'G3', 'G4', 'EG', 'EGG', 'XGG', 'XXG', 'U', 'UN', 'ÚNICO', 'UNICO'];

    protected static function booted(): void
    {
        // Produto novo sem código de barras ganha o código próprio da loja (se a opção estiver ligada).
        static::created(function (Product $product) {
            $barcodes = app(\App\Services\BarcodeService::class);
            if (! $product->barcode && $barcodes->autoEnabled()) {
                $barcodes->assign($product);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'purchase_price' => 'decimal:2',
            'expenses_total' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'status' => ProductStatus::class,
            'photos' => 'array',
            'extra' => 'array',
            'in_catalog' => 'boolean',
            'featured' => 'boolean',
            'min_stock' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ProductExpense::class)->latest('date');
    }

    public function waits(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductWait::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function totalInvested(): float
    {
        // Tamanho da grade cadastrado sem peças: não houve compra (antes contava como 1 unidade).
        if ($this->variant_group && (int) $this->initial_quantity === 0) {
            return round((float) $this->expenses_total, 2);
        }

        return round((float) $this->purchase_price * max(1, $this->initial_quantity) + (float) $this->expenses_total, 2);
    }

    public function unitCost(): float
    {
        return round($this->totalInvested() / max(1, $this->initial_quantity), 2);
    }

    public function expectedProfit(): float
    {
        if ($this->variant_group && (int) $this->initial_quantity === 0) {
            return 0.0;
        }

        return round((float) $this->sale_price * max(1, $this->initial_quantity) - $this->totalInvested(), 2);
    }

    public function stockInvested(): float
    {
        return round($this->unitCost() * $this->quantity, 2);
    }

    public function stockSaleValue(): float
    {
        return round((float) $this->sale_price * $this->quantity, 2);
    }

    public function photoUrls(): array
    {
        return array_map(fn ($path) => route('photos.show', $path), $this->photos ?? []);
    }

    /** Fotos do produto; na grade, sem foto própria, usa as de outro tamanho/cor. */
    public function displayPhotoUrls(): array
    {
        if ($this->photos || ! $this->variant_group) {
            return $this->photoUrls();
        }

        $sibling = $this->siblings()->get(['id', 'photos'])->first(fn (Product $p) => ! empty($p->photos));

        return $sibling ? $sibling->photoUrls() : [];
    }

    /** Nome sem tamanho e cor. */
    public function baseName(): string
    {
        return trim($this->name.' '.($this->model && ! str_contains($this->name, $this->model) ? $this->model : ''));
    }

    public function fullName(): string
    {
        $variant = $this->variantLabel();

        return $this->baseName().($variant ? ' · '.$variant : '');
    }

    /** "M · Azul", "38", "Preto"... vazio fora da grade. */
    public function variantLabel(): string
    {
        return implode(' · ', array_filter([$this->size, $this->color], fn ($v) => filled($v)));
    }

    public function isVariant(): bool
    {
        return filled($this->variant_group);
    }

    /** Os outros tamanhos e cores da mesma grade. */
    public function siblings(): Builder
    {
        return static::query()->where('variant_group', $this->variant_group ?? '__none__')->whereKeyNot($this->id);
    }

    /** Todos da grade, este incluído, já em ordem de cor e tamanho. */
    public function gradeProducts(): \Illuminate\Support\Collection
    {
        if (! $this->variant_group) {
            return collect([$this]);
        }

        return static::sortVariants(static::query()->where('variant_group', $this->variant_group)->get());
    }

    public static function sortVariants(\Illuminate\Support\Collection $products): \Illuminate\Support\Collection
    {
        return $products->sort(function (Product $a, Product $b) {
            return [mb_strtolower((string) $a->color), static::sizeRank($a->size)] <=> [mb_strtolower((string) $b->color), static::sizeRank($b->size)];
        })->values();
    }

    /** Chave para ordenar tamanhos: PP < P < M < G..., depois números (34 < 36), depois o resto. */
    public static function sizeRank(?string $size): string
    {
        $s = mb_strtoupper(trim((string) $size));
        if ($s === '') {
            return '0';
        }
        $known = array_search($s, self::SIZE_ORDER, true);
        if ($known !== false) {
            return '1'.str_pad((string) $known, 3, '0', STR_PAD_LEFT);
        }
        if (is_numeric(str_replace(',', '.', $s))) {
            return '2'.str_pad(number_format((float) str_replace(',', '.', $s), 2, '.', ''), 10, '0', STR_PAD_LEFT);
        }

        return '3'.$s;
    }

    /** Lista de tamanhos sem repetir, em ordem. */
    public static function sortSizes(iterable $sizes): array
    {
        $list = collect($sizes)->filter(fn ($s) => filled($s))->unique(fn ($s) => mb_strtoupper(trim($s)))->values()->all();
        usort($list, fn ($a, $b) => static::sizeRank($a) <=> static::sizeRank($b));

        return $list;
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->whereIn('status', ProductStatus::inStock())->where('quantity', '>', 0);
    }

    public function scopeSellable(Builder $query): Builder
    {
        return $query->whereIn('status', [ProductStatus::Disponivel->value, ProductStatus::Reservado->value])->where('quantity', '>', 0);
    }

    /** Chegou no estoque mínimo e precisa repor. */
    public function isLowStock(): bool
    {
        return $this->min_stock !== null && $this->quantity <= $this->min_stock && $this->status !== ProductStatus::Cancelado;
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereNotNull('min_stock')->whereColumn('quantity', '<=', 'min_stock')->where('status', '!=', ProductStatus::Cancelado->value);
    }

    /** Em estoque e sem nenhuma venda nos últimos $days dias (e cadastrado antes disso). */
    public function scopeStale(Builder $query, int $days): Builder
    {
        $since = now()->subDays(max(1, $days))->toDateString();

        return $query->where('quantity', '>', 0)
            ->whereNotIn('status', [ProductStatus::Cancelado->value, ProductStatus::Vendido->value])
            ->whereDate('created_at', '<=', $since)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->whereColumn('sale_items.product_id', 'products.id')
                ->where('sales.status', 'concluida')
                ->where('sales.sale_date', '>=', $since));
    }

    /** Data da última venda concluída deste produto (ou null). */
    public function lastSoldAt(): ?\Illuminate\Support\Carbon
    {
        $date = \App\Models\SaleItem::query()->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sale_items.product_id', $this->id)->where('sales.status', 'concluida')->max('sales.sale_date');

        return $date ? \Illuminate\Support\Carbon::parse($date) : null;
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['repor'] ?? null, fn ($q) => $q->lowStock())
            ->when((int) ($filters['parados'] ?? 0), fn ($q, $days) => $q->stale($days))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('model', 'like', "%{$term}%")->orWhere('brand', 'like', "%{$term}%")->orWhere('color', 'like', "%{$term}%")->orWhere('barcode', $term)->orWhere('extra', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['brand'] ?? null, fn ($q, $v) => $q->where('brand', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when(to_decimal($filters['min_price'] ?? null), fn ($q, $v) => $q->where('sale_price', '>=', $v))
            ->when(to_decimal($filters['max_price'] ?? null), fn ($q, $v) => $q->where('sale_price', '<=', $v))
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('purchase_date', '>=', $v))
            ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('purchase_date', '<=', $v));
    }
}
