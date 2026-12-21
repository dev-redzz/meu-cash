<?php

namespace App\Services;

use App\Models\Setting;

use App\Enums\InstallmentStatus;
use App\Enums\ProductStatus;
use App\Enums\SaleStatus;
use App\Models\Company;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(
        private readonly InstallmentService $installments,
        private readonly NotificationService $notifications,
        private readonly FinanceService $finance,
    ) {
    }

    public function create(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            Company::whereKey(tenant_id())->lockForUpdate()->first();
            $lines = [];
            $taken = [];
            $subtotal = 0;
            $cost = 0;

            foreach ($data['items'] as $index => $item) {
                $quantity = max(1, (int) $item['quantity']);
                $price = round((float) $item['unit_price'], 2);
                $product = null;
                $unitCost = round((float) ($item['unit_cost'] ?? 0), 2);

                if (! empty($item['product_id'])) {
                    $product = Product::lockForUpdate()->find($item['product_id']);

                    // O mesmo produto pode aparecer em mais de uma linha: soma tudo antes de comparar com o estoque.
                    $wanted = ($taken[$product?->id] ?? 0) + $quantity;

                    if (! $product || ! in_array($product->status, [ProductStatus::Disponivel, ProductStatus::Reservado], true) || $product->quantity < $wanted) {
                        throw ValidationException::withMessages([
                            "items.{$index}.product_id" => 'Produto indisponível ou sem estoque suficiente'.($product ? " ({$product->fullName()}: {$product->quantity} em estoque)." : '.'),
                        ]);
                    }

                    $unitCost = $product->unitCost();
                    $taken[$product->id] = $wanted;
                }

                $lines[] = [
                    'product' => $product,
                    'description' => $product ? $product->fullName() : trim($item['description']),
                    'quantity' => $quantity,
                    'unit_price' => $price,
                    'unit_cost' => $unitCost,
                    'total' => round($price * $quantity, 2),
                ];

                $subtotal += $price * $quantity;
                $cost += $unitCost * $quantity;
            }

            $subtotal = round($subtotal, 2);
            $discount = min(round((float) ($data['discount'] ?? 0), 2), $subtotal);
            $total = round($subtotal - $discount, 2);
            $down = min(round((float) ($data['down_payment'] ?? 0), 2), $total);
            $remaining = round($total - $down, 2);
            $count = $remaining > 0 ? max(1, (int) ($data['installments_count'] ?? 1)) : 0;

            $seller = User::where('company_id', tenant_id())->find($data['user_id'] ?? null) ?? auth()->user();
            $rate = round((float) ($seller?->commission_rate ?? 0), 2);
            // Comissão por regra: a categoria do produto pode ter comissão própria, que vale no lugar da do vendedor.
            $commission = 0.0;
            $share = $subtotal > 0 ? $total / $subtotal : 0;
            foreach ($lines as $line) {
                $lineRate = $line['product']?->category?->commission_rate;
                $commission += $line['total'] * $share * (float) ($lineRate ?? $rate) / 100;
            }
            $commission = round($commission, 2);
            $rate = $total > 0 ? round($commission / $total * 100, 2) : $rate;

            $sale = Sale::create([
                'customer_id' => $data['customer_id'] ?? null,
                'user_id' => $seller?->id,
                'commission_rate' => $rate,
                'commission' => $commission,
                'sale_date' => $data['sale_date'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'cost_total' => round($cost, 2),
                'profit' => round($total - $cost, 2),
                'down_payment' => $down,
                'payment_method' => $data['payment_method'],
                'installments_count' => $count,
                'status' => SaleStatus::Concluida,
                'notes' => $data['notes'] ?? null,
                'payment_split' => ! empty($data['splits']) ? array_map(fn ($r) => ['method' => $r['method'], 'amount' => round((float) $r['amount'], 2)], $data['splits']) : null,
                'card_installments' => max(1, (int) ($data['card_installments'] ?? 1)),
                'followup_at' => ! empty($data['followup']) && $data['customer_id'] && (int) Setting::get('followup_days') > 0
                    ? Carbon::parse($data['sale_date'])->addDays((int) Setting::get('followup_days'))->toDateString() : null,
            ]);

            $sale->update(['code' => $this->nextCode($sale)]);

            foreach ($lines as $line) {
                $sale->items()->create([
                    'product_id' => $line['product']?->id,
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'unit_cost' => $line['unit_cost'],
                    'total' => $line['total'],
                ]);

                if ($line['product']) {
                    $this->decrementStock($line['product'], $line['quantity'], $sale);
                }
            }

            if (! empty($data['splits'])) {
                // Cada forma vira um pagamento próprio (e uma entrada no caixa com a forma certa).
                $left = $down;
                foreach ($data['splits'] as $i => $row) {
                    $amount = $i === count($data['splits']) - 1 ? $left : min($left, round((float) $row['amount'], 2));
                    $this->installments->registerDownPayment($sale, $amount, $sale->sale_date, $row['method']);
                    $left = round($left - $amount, 2);
                }
            } else {
                $downMethod = $data['down_payment_method'] ?? $data['payment_method'];
                $this->installments->registerDownPayment($sale, $down, $sale->sale_date, $downMethod === 'parcelado' ? 'outro' : $downMethod);
            }

            if ($remaining > 0) {
                $this->installments->generate(
                    $sale,
                    $sale->customer_id,
                    $remaining,
                    $count,
                    $data['first_due_date'] ?? Carbon::parse($sale->sale_date)->addMonthNoOverflow(),
                    (int) ($data['interval_days'] ?? 0),
                );
            }

            $sale->customer?->ensureAccessCode();

            $this->notifications->notify('venda_concluida', "Venda {$sale->code} concluída", $sale->customerName().' · '.money($total), route('sales.show', $sale));
            AuditService::log('venda_criada', "Venda {$sale->code} de ".money($total).' para '.$sale->customerName(), $sale);

            return $sale;
        });
    }

    public function update(Sale $sale, array $data): Sale
    {
        $before = ['customer' => $sale->customerName(), 'date' => $sale->sale_date?->format('d/m/Y'), 'notes' => (string) $sale->notes, 'seller' => $sale->user?->firstName()];
        $sale->update($data);
        $sale->refresh();
        $changes = [];
        if ($before['customer'] !== $sale->customerName()) {
            $changes[] = "cliente {$before['customer']} → {$sale->customerName()}";
        }
        if ($before['date'] !== $sale->sale_date?->format('d/m/Y')) {
            $changes[] = "data {$before['date']} → {$sale->sale_date->format('d/m/Y')}";
        }
        if ($before['seller'] !== $sale->user?->firstName()) {
            $changes[] = 'vendedor '.($before['seller'] ?? '—').' → '.($sale->user?->firstName() ?? '—');
        }
        if ($before['notes'] !== (string) $sale->notes) {
            $changes[] = 'observações';
        }

        if (array_key_exists('customer_id', $data)) {
            $sale->installments()->update(['customer_id' => $data['customer_id']]);
            $sale->payments()->update(['customer_id' => $data['customer_id']]);
        }

        AuditService::log('venda_editada', "Venda {$sale->code} editada".($changes ? ': '.implode('; ', $changes) : ''), $sale);

        return $sale;
    }

    public function cancel(Sale $sale): void
    {
        if ($sale->status === SaleStatus::Cancelada) {
            return;
        }

        DB::transaction(function () use ($sale) {
            foreach ($sale->items()->with('product')->get() as $item) {
                if ($item->product) {
                    $item->product->increment('quantity', $item->quantity);
                    if ($item->product->status === ProductStatus::Vendido) {
                        $item->product->update(['status' => ProductStatus::Disponivel]);
                    }
                }
            }

            $this->reverseMoney($sale);
            $sale->update(['status' => SaleStatus::Cancelada]);

            AuditService::log('venda_cancelada', "Venda {$sale->code} cancelada", $sale);
        });
    }

    public function delete(Sale $sale): void
    {
        DB::transaction(function () use ($sale) {
            if ($sale->status === SaleStatus::Cancelada) {
                $this->reverseMoney($sale);
            } else {
                $this->cancel($sale);
            }

            AuditService::log('venda_excluida', "Venda {$sale->code} de ".money($sale->total).' excluída', $sale);

            $sale->installments()->delete();
            $sale->items()->delete();
            $sale->delete();
        });
    }

    /** Tira do caixa tudo o que entrou por esta venda e cancela as parcelas. */
    private function reverseMoney(Sale $sale): void
    {
        foreach ($sale->payments()->get() as $payment) {
            $this->finance->removeFor($payment);
            $payment->delete();
        }

        $this->finance->removeFor($sale);

        $sale->installments()
            ->where('status', '!=', InstallmentStatus::Cancelado->value)
            ->update(['status' => InstallmentStatus::Cancelado->value, 'paid_at' => null, 'payment_method' => null]);
    }

    private function nextCode(Sale $sale): string
    {
        // Ordena pelo tamanho antes do texto: senão "V99999" ficaria na frente de "V100000" e o código se repetiria.
        $last = Sale::where('id', '!=', $sale->id)->where('code', 'like', 'V%')
            ->orderByRaw('LENGTH(code) DESC')->orderByDesc('code')->value('code');

        return 'V'.str_pad((string) ((int) substr((string) $last, 1) + 1), 5, '0', STR_PAD_LEFT);
    }

    public function decrementStock(Product $product, int $quantity, Sale $sale): void
    {
        $product->decrement('quantity', $quantity);
        $product->refresh();

        if ($product->quantity <= 0) {
            $product->update(['status' => ProductStatus::Vendido]);
        }

        if ($product->quantity <= 0 || $product->isLowStock()) {
            $this->notifications->notify(
                'estoque_baixo',
                $product->quantity <= 0 ? "Esgotado · {$product->fullName()}" : "Estoque baixo · {$product->fullName()}",
                $product->quantity <= 0 ? "Vendeu a última unidade na venda {$sale->code}." : "Restam {$product->quantity} un. (mínimo {$product->min_stock}).",
                route('products.show', $product),
                'estoque_baixo_'.$product->id.'_'.$product->quantity,
            );
        }
        AuditService::log('produto_vendido', "{$quantity}x {$product->fullName()} na venda {$sale->code}", $product);
    }
}
