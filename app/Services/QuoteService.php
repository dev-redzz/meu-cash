<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Quote;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class QuoteService
{
    public function save(array $data, ?Quote $quote = null): Quote
    {
        return DB::transaction(function () use ($data, $quote) {
            $products = Product::whereIn('id', collect($data['items'])->pluck('product_id')->filter())->get()->keyBy('id');
            $items = collect($data['items'])->map(function ($item) use ($products) {
                $product = $item['product_id'] ? $products->get($item['product_id']) : null;

                return [
                    'product_id' => $product?->id,
                    'description' => $product ? $product->fullName() : trim((string) $item['description']),
                    'quantity' => $item['quantity'],
                    'unit_price' => round((float) $item['unit_price'], 2),
                    'total' => round((float) $item['unit_price'] * $item['quantity'], 2),
                ];
            });

            $subtotal = round($items->sum('total'), 2);
            $discount = min(round((float) ($data['discount'] ?? 0), 2), $subtotal);
            $fields = [
                'customer_id' => $data['customer_id'] ?? null,
                'customer_name' => empty($data['customer_id']) ? trim((string) ($data['customer_name'] ?? '')) : null,
                'customer_phone' => empty($data['customer_id']) ? ($data['customer_phone'] ?? null) : null,
                'valid_until' => $data['valid_until'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => round($subtotal - $discount, 2),
                'notes' => $data['notes'] ?? null,
            ];

            if ($quote) {
                $quote->update($fields);
                $quote->items()->delete();
            } else {
                $quote = Quote::create($fields + ['code' => 'TMP', 'user_id' => auth()->id(), 'status' => 'aberto']);
                $quote->update(['code' => $this->nextCode($quote)]);
            }
            $quote->items()->createMany($items->all());

            return $quote->fresh('items');
        });
    }

    /** Mensagem pronta para mandar no WhatsApp. */
    public function message(Quote $quote): string
    {
        $quote->loadMissing('items');
        $first = str($quote->name())->explode(' ')->first();
        $lines = $quote->items->map(fn ($i) => '• '.$i->quantity.'x '.$i->description.' — '.money($i->total))->join("\n");

        return "Olá, {$first}! Segue o orçamento {$quote->code} da ".tenant()->company()->name.":\n\n"
            .$lines."\n\n"
            .($quote->discount > 0 ? 'Desconto: − '.money($quote->discount)."\n" : '')
            .'*Total: '.money($quote->total)."*\n"
            .'Válido até '.$quote->valid_until->format('d/m/Y').'.'
            .($quote->notes ? "\n\n".$quote->notes : '');
    }

    /** Liga o orçamento à venda feita a partir dele. */
    public function convert(Quote $quote, Sale $sale): void
    {
        $quote->update(['status' => 'convertido', 'sale_id' => $sale->id]);
    }

    private function nextCode(Quote $quote): string
    {
        $last = Quote::where('id', '!=', $quote->id)->where('code', 'like', 'O%')
            ->orderByRaw('LENGTH(code) DESC')->orderByDesc('code')->value('code');

        return 'O'.str_pad((string) ((int) substr((string) $last, 1) + 1), 5, '0', STR_PAD_LEFT);
    }
}
