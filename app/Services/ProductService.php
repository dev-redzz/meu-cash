<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Enums\TransactionType;
use App\Models\Product;
use App\Models\ProductExpense;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(
        private readonly FinanceService $finance,
        private readonly NotificationService $notifications,
    ) {
    }

    public function create(array $data, array $photos = []): Product
    {
        if (! empty($data['grade'])) {
            return $this->createGrade($data, $photos);
        }

        return DB::transaction(function () use ($data, $photos) {
            $registerPurchase = (bool) ($data['register_purchase'] ?? false);
            unset($data['register_purchase'], $data['photos'], $data['remove_photos'], $data['grade'], $data['apply_to_grade']);

            $data['initial_quantity'] = $data['quantity'];
            $data['photos'] = $this->storePhotos($photos);

            $product = Product::create($data);

            if ($registerPurchase) {
                $this->finance->record(
                    TransactionType::Saida,
                    'compra_produto',
                    "Compra: {$product->fullName()}",
                    (float) $product->purchase_price * $product->initial_quantity,
                    $product->purchase_date ?? now(),
                    null,
                    'compras',
                    $product,
                );
            }

            \App\Models\ProductEvent::record($product, 'cadastro', ['quantity' => (int) $product->initial_quantity, 'new_value' => $product->sale_price]);
            AuditService::log('produto_cadastrado', "Produto {$product->fullName()} cadastrado", $product);

            if ($product->status === ProductStatus::Manutencao) {
                $this->notifyMaintenance($product);
            }

            return $product;
        });
    }

    /**
     * Cadastro em grade: um produto por tamanho/cor, todos com os mesmos dados e preço.
     * As fotos ficam no primeiro; os outros mostram as dele (ver Product::displayPhotoUrls).
     */
    private function createGrade(array $data, array $photos): Product
    {
        return DB::transaction(function () use ($data, $photos) {
            $registerPurchase = (bool) ($data['register_purchase'] ?? false);
            $grade = $data['grade'];
            unset($data['register_purchase'], $data['photos'], $data['remove_photos'], $data['grade'], $data['apply_to_grade'], $data['barcode']);

            $group = (string) Str::uuid();
            $stored = $this->storePhotos($photos);
            $first = null;
            $units = 0;

            foreach ($grade as $row) {
                $product = Product::create(array_merge($data, [
                    'variant_group' => $group,
                    'size' => $row['size'],
                    'color' => $row['color'],
                    'quantity' => $row['quantity'],
                    'initial_quantity' => $row['quantity'],
                    'photos' => $first ? [] : $stored,
                ]));
                $first ??= $product;
                $units += $row['quantity'];
            }

            if ($registerPurchase && $units > 0) {
                $this->finance->record(
                    TransactionType::Saida,
                    'compra_produto',
                    "Compra: {$units}x {$first->baseName()} (grade)",
                    (float) $first->purchase_price * $units,
                    $first->purchase_date ?? now(),
                    null,
                    'compras',
                    $first,
                );
            }

            AuditService::log('produto_cadastrado', "Produto {$first->baseName()} cadastrado em grade (".count($grade).' tamanhos/cores)', $first);

            return $first;
        });
    }

    /** Novo tamanho/cor numa grade existente (ou transforma um produto comum em grade). */
    public function addVariant(Product $base, array $row, bool $registerCash = false): Product
    {
        return DB::transaction(function () use ($base, $row, $registerCash) {
            if (! $base->variant_group) {
                $base->update(['variant_group' => (string) Str::uuid()]);
            }

            $quantity = (int) $row['quantity'];
            $product = Product::create(array_merge($base->only(Product::SHARED), [
                'variant_group' => $base->variant_group,
                'size' => $row['size'],
                'color' => $row['color'],
                'quantity' => $quantity,
                'initial_quantity' => $quantity,
                'min_stock' => $base->min_stock,
                'purchase_date' => now(),
                'status' => ProductStatus::Disponivel,
                'photos' => [],
            ]));

            if ($registerCash && $quantity > 0) {
                $this->finance->record(TransactionType::Saida, 'compra_produto', "Compra: {$quantity}x {$product->fullName()}", (float) $product->purchase_price * $quantity, now(), null, 'compras', $product);
            }

            \App\Models\ProductEvent::record($product, 'cadastro', ['quantity' => (int) $product->initial_quantity, 'new_value' => $product->sale_price]);
            AuditService::log('produto_cadastrado', "Grade: {$product->fullName()} adicionado", $product);

            return $product;
        });
    }

    public function update(Product $product, array $data, array $photos = [], array $remove = []): Product
    {
        $oldStatus = $product->status;
        $applyToGrade = (bool) ($data['apply_to_grade'] ?? false) && $product->isVariant();
        unset($data['register_purchase'], $data['photos'], $data['remove_photos'], $data['grade'], $data['apply_to_grade']);

        $current = array_values(array_diff($product->photos ?? [], $remove));
        foreach (array_intersect($product->photos ?? [], $remove) as $path) {
            Storage::disk('public')->delete($path);
        }

        $data['photos'] = array_merge($current, $this->storePhotos($photos));

        if ((int) $data['quantity'] > $product->initial_quantity) {
            $data['initial_quantity'] = (int) $data['quantity'];
        }

        if ((int) $data['quantity'] === 0 && in_array($data['status'], ProductStatus::inStock(), true)) {
            $data['status'] = ProductStatus::Vendido->value;
        }

        // Esgotado que recebeu unidades pela edição volta a ficar à venda (senão some do PDV e do catálogo).
        if ((int) $data['quantity'] > 0 && $data['status'] === ProductStatus::Vendido->value && $product->status === ProductStatus::Vendido) {
            $data['status'] = ProductStatus::Disponivel->value;
        }

        $oldPrice = (float) $product->sale_price;
        $oldQty = (int) $product->quantity;
        $product->update($data);
        $this->logEdit($product, $oldPrice, $oldQty);

        // Nome, preço, categoria e dados fiscais iguais em toda a grade.
        if ($applyToGrade) {
            $product->siblings()->get()->each(function (Product $other) use ($data) {
                $price = (float) $other->sale_price;
                $other->update(collect($data)->only(Product::SHARED)->all());
                $this->logEdit($other, $price, (int) $other->quantity);
            });
        }

        AuditService::log('produto_editado', "Produto {$product->fullName()} editado".($applyToGrade ? ' (e o resto da grade)' : ''), $product);

        if ($oldStatus !== ProductStatus::Manutencao && $product->status === ProductStatus::Manutencao) {
            $this->notifyMaintenance($product);
        }

        return $product;
    }

    /**
     * Entrada de mercadoria: soma unidades ao estoque, recalcula o custo médio por unidade
     * e, se pedido, lança a compra como saída no caixa.
     */
    public function restock(Product $product, int $quantity, float $unitCost, bool $registerCash, mixed $date = null): Product
    {
        return DB::transaction(function () use ($product, $quantity, $unitCost, $registerCash, $date) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $oldUnits = max(0, (int) $product->initial_quantity);
            $average = $oldUnits + $quantity > 0
                ? round(((float) $product->purchase_price * $oldUnits + $unitCost * $quantity) / ($oldUnits + $quantity), 2)
                : $unitCost;

            $product->update([
                'quantity' => $product->quantity + $quantity,
                'initial_quantity' => $oldUnits + $quantity,
                'purchase_price' => $average,
                'status' => $product->status === ProductStatus::Vendido ? ProductStatus::Disponivel : $product->status,
            ]);

            if ($registerCash) {
                $this->finance->record(TransactionType::Saida, 'compra_produto', "Reposição: {$quantity}x {$product->fullName()}", $unitCost * $quantity, $date ?? now(), null, 'compras', $product);
            }

            \App\Models\ProductEvent::record($product, 'entrada', ['quantity' => $quantity, 'new_value' => $unitCost]);
            AuditService::log('produto_editado', "Reposição de {$quantity} un. de {$product->fullName()} a ".money($unitCost).'/un.', $product);

            return $product;
        });
    }

    /** Exclui o produto e devolve a cópia para o botão Desfazer. As fotos só são apagadas quando a cópia vence. */
    /** Registra no histórico a mudança de preço e o ajuste manual de quantidade feitos pela edição. */
    private function logEdit(Product $product, float $oldPrice, int $oldQty): void
    {
        if (abs((float) $product->sale_price - $oldPrice) >= 0.005) {
            \App\Models\ProductEvent::record($product, 'preco', ['old_value' => $oldPrice, 'new_value' => $product->sale_price]);
        }
        if ((int) $product->quantity !== $oldQty) {
            \App\Models\ProductEvent::record($product, 'ajuste', ['quantity' => (int) $product->quantity - $oldQty, 'note' => 'Edição do produto']);
        }
    }

    /**
     * Perda ou quebra: tira unidades do estoque com o motivo. Não mexe no caixa
     * (o dinheiro já saiu na compra); o custo perdido aparece no histórico.
     */
    public function loss(Product $product, int $quantity, string $reason, ?string $note = null): Product
    {
        return DB::transaction(function () use ($product, $quantity, $reason, $note) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $quantity = min($quantity, (int) $product->quantity);
            if ($quantity <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['loss_quantity' => 'Este produto não tem unidades em estoque.']);
            }

            $product->quantity -= $quantity;
            if ($product->quantity <= 0 && in_array($product->status->value, ProductStatus::inStock(), true)) {
                $product->status = ProductStatus::Vendido;
            }
            $product->save();

            \App\Models\ProductEvent::record($product, 'perda', ['quantity' => -$quantity, 'reason' => $reason, 'note' => $note, 'new_value' => round($product->unitCost() * $quantity, 2)]);
            AuditService::log('produto_perda', "Perda de {$quantity} un. de {$product->fullName()} (".(\App\Models\ProductEvent::REASONS[$reason] ?? $reason).')', $product);

            return $product;
        });
    }

    /** Ajuste do inventário: deixa a quantidade igual à contada. Retorna a diferença aplicada. */
    public function adjustStock(Product $product, int $counted, string $note = 'Inventário'): int
    {
        return DB::transaction(function () use ($product, $counted, $note) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $diff = max(0, $counted) - (int) $product->quantity;
            if ($diff === 0) {
                return 0;
            }

            $product->quantity = max(0, $counted);
            if ($product->quantity > $product->initial_quantity) {
                $product->initial_quantity = $product->quantity;
            }
            if ($product->quantity <= 0 && in_array($product->status->value, ProductStatus::inStock(), true)) {
                $product->status = ProductStatus::Vendido;
            } elseif ($product->quantity > 0 && $product->status === ProductStatus::Vendido) {
                $product->status = ProductStatus::Disponivel;
            }
            $product->save();

            \App\Models\ProductEvent::record($product, 'ajuste', ['quantity' => $diff, 'note' => $note]);
            AuditService::log('produto_editado', "{$note}: {$product->fullName()} ".($diff > 0 ? '+' : '').$diff.' un.', $product);

            return $diff;
        });
    }

    public function delete(Product $product): \App\Models\UndoSnapshot
    {
        return DB::transaction(function () use ($product) {
            // Na grade, as fotos ficam num item só: se ele sair, elas passam para outro tamanho em vez de serem apagadas.
            $heir = $product->photos && $product->isVariant()
                ? $product->siblings()->get()->first(fn (Product $p) => empty($p->photos))
                : null;
            $heir?->update(['photos' => $product->photos]);

            $snapshot = app(UndoService::class)->capture(
                "Produto {$product->fullName()}",
                ['products' => [$product->id], 'product_expenses' => $product->expenses()->pluck('id')->all()],
                files: $heir ? [] : ($product->photos ?? []),
            );

            AuditService::log('produto_excluido', "Produto {$product->fullName()} excluído");
            $product->delete();

            return $snapshot;
        });
    }

    public function addExpense(Product $product, array $data, bool $registerCash = true): ProductExpense
    {
        return DB::transaction(function () use ($product, $data, $registerCash) {
            $expense = $product->expenses()->create($data);
            $this->recalculate($product);

            if ($registerCash) {
                $this->finance->record(
                    TransactionType::Saida,
                    'despesa_produto',
                    "{$expense->description} · {$product->fullName()}",
                    (float) $expense->amount,
                    $expense->date,
                    null,
                    $expense->category,
                    $expense,
                );
            }

            AuditService::log('despesa_registrada', "Despesa {$expense->description} de ".money($expense->amount)." no produto {$product->fullName()}", $product);

            return $expense;
        });
    }

    public function removeExpense(ProductExpense $expense): \App\Models\UndoSnapshot
    {
        return DB::transaction(function () use ($expense) {
            $product = $expense->product;
            $snapshot = app(UndoService::class)->capture(
                "Despesa {$expense->description}",
                [
                    'product_expenses' => [$expense->id],
                    'financial_transactions' => \App\Models\FinancialTransaction::where('source_type', $expense->getMorphClass())->where('source_id', $expense->id)->pluck('id')->all(),
                ],
                after: [['recalc_product', $product->id]],
            );
            $this->finance->removeFor($expense);
            $expense->delete();
            $this->recalculate($product);
            AuditService::log('despesa_removida', "Despesa {$expense->description} removida do produto {$product->fullName()}", $product);

            return $snapshot;
        });
    }

    public function recalculate(Product $product): void
    {
        $product->update(['expenses_total' => (float) $product->expenses()->sum('amount')]);
    }

    private function storePhotos(array $photos): array
    {
        return array_values(array_map(
            fn (UploadedFile $file) => $file->store('products/'.tenant_id(), 'public'),
            array_filter($photos, fn ($file) => $file instanceof UploadedFile && $file->isValid()),
        ));
    }

    private function notifyMaintenance(Product $product): void
    {
        $this->notifications->notify('produto_manutencao', "Produto em manutenção · {$product->fullName()}", null, route('products.show', $product));
    }
}
