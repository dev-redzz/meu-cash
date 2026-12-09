<?php

namespace App\Services;

use App\Models\CatalogOrder;
use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Transforma o pedido da loja online em venda (ou recusa). */
class CatalogOrderService
{
    /** Forma de pagamento escolhida na sacola → forma de pagamento da venda. */
    public const PAYMENTS = ['Pix' => 'pix', 'Dinheiro' => 'dinheiro', 'Cartão de crédito' => 'credito', 'Cartão de débito' => 'debito'];

    public function __construct(private readonly SaleService $sales)
    {
    }

    public function suggestedPayment(CatalogOrder $order): string
    {
        foreach (self::PAYMENTS as $label => $method) {
            if ($order->payment && str_starts_with(mb_strtolower($order->payment), mb_strtolower($label))) {
                return $method;
            }
        }

        return 'pix';
    }

    public function confirm(CatalogOrder $order, string $paymentMethod): Sale
    {
        return DB::transaction(function () use ($order, $paymentMethod) {
            $order = CatalogOrder::lockForUpdate()->findOrFail($order->id);
            if (! $order->isPending()) {
                throw ValidationException::withMessages(['order' => 'Este pedido já foi '.($order->status === 'confirmado' ? 'confirmado' : 'recusado').'.']);
            }

            $notes = array_filter([
                'Pedido da loja online #'.$order->ref,
                $order->delivery === 'entrega' ? 'Entrega: '.$order->address : 'Retirada na loja',
                $order->note ? 'Obs.: '.$order->note : null,
            ]);

            // SaleService confere o estoque de novo: se algo acabou desde o pedido, a venda não é criada e o motivo aparece.
            $sale = $this->sales->create([
                'customer_id' => $this->customer($order)?->id,
                'sale_date' => now()->toDateString(),
                'payment_method' => $paymentMethod,
                'notes' => implode(' · ', $notes),
                'items' => collect($order->items)->map(fn ($i) => ['product_id' => $i['product_id'], 'quantity' => $i['qty'], 'unit_price' => $i['price']])->all(),
            ]);

            $order->update(['status' => 'confirmado', 'sale_id' => $sale->id, 'handled_by' => auth()->id(), 'handled_at' => now()]);
            AuditService::log('pedido_loja', "Pedido #{$order->ref} da loja online confirmado (venda {$sale->code})", $sale);

            return $sale;
        });
    }

    public function reject(CatalogOrder $order): void
    {
        if (! $order->isPending()) {
            return;
        }
        $order->update(['status' => 'recusado', 'handled_by' => auth()->id(), 'handled_at' => now()]);
        AuditService::log('pedido_loja', "Pedido #{$order->ref} da loja online recusado");
    }

    /** Cliente pelo WhatsApp (se já existe) ou novo cadastro com nome e WhatsApp. Sem nome, a venda fica sem cliente. */
    private function customer(CatalogOrder $order): ?Customer
    {
        $phone = (string) $order->customer_phone;
        if (strlen($phone) >= 10) {
            $tail = substr($phone, -8);
            $found = Customer::where(fn ($q) => $q->where('whatsapp', 'like', "%{$tail}")->orWhere('phone', 'like', "%{$tail}"))->get()
                ->first(fn (Customer $c) => str_ends_with(preg_replace('/\D/', '', (string) ($c->whatsapp ?: $c->phone)), $tail));
            if ($found) {
                return $found;
            }
        }

        if (! $order->customer_name) {
            return null;
        }

        return Customer::where('name', $order->customer_name)->first()
            ?? Customer::create(['name' => $order->customer_name, 'whatsapp' => $phone ?: null, 'address' => $order->delivery === 'entrega' ? $order->address : null]);
    }
}
