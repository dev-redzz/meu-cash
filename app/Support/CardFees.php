<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Taxas da maquininha configuradas pela loja (Ferramentas › Vendas e caixa › Taxas da maquininha).
 * Crédito parcelado = taxa à vista + taxa extra por parcela depois da 1ª.
 */
class CardFees
{
    public static function debit(): float
    {
        return max(0, (float) Setting::get('card_fee_debit'));
    }

    public static function credit(int $installments = 1): float
    {
        return max(0, (float) Setting::get('card_fee_credit')) + max(0, $installments - 1) * max(0, (float) Setting::get('card_fee_installment'));
    }

    /** Taxa em % para a forma de pagamento (débito, crédito); zero para dinheiro, Pix etc. */
    public static function rate(string|\BackedEnum|null $method, int $installments = 1): float
    {
        $method = $method instanceof \BackedEnum ? $method->value : $method;

        return match ($method) {
            'debito' => self::debit(),
            'credito' => self::credit(max(1, $installments)),
            default => 0.0,
        };
    }

    public static function fee(float $amount, string|\BackedEnum|null $method, int $installments = 1): float
    {
        return round($amount * self::rate($method, $installments) / 100, 2);
    }

    /** Linhas do simulador: parcelas, valor da parcela, taxa e o que cai na conta. */
    public static function simulate(float $amount, int $max = 12): array
    {
        $rows = [['label' => 'Débito', 'installments' => 1, 'rate' => self::debit()]];
        foreach ([1, 2, 3, 4, 6, 10, 12] as $n) {
            if ($n <= $max) {
                $rows[] = ['label' => $n === 1 ? 'Crédito à vista' : "Crédito {$n}x", 'installments' => $n, 'rate' => self::credit($n)];
            }
        }

        return array_map(fn ($r) => $r + [
            'each' => round($amount / $r['installments'], 2),
            'fee' => round($amount * $r['rate'] / 100, 2),
            'net' => round($amount - $amount * $r['rate'] / 100, 2),
        ], $rows);
    }

    /** Para o JavaScript da venda. */
    public static function config(): array
    {
        return ['debit' => self::debit(), 'credit' => (float) Setting::get('card_fee_credit'), 'perInstallment' => (float) Setting::get('card_fee_installment')];
    }

    /**
     * Taxa média que a loja paga por venda, pela mistura real de formas de pagamento dos últimos 90 dias
     * (vendas em dinheiro e Pix entram com zero). Sem vendas, usa a taxa do crédito à vista.
     */
    public static function averageRate(): float
    {
        static $cache = [];
        $key = tenant_id();
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $rows = \App\Models\Sale::completed()->where('sale_date', '>=', now()->subDays(90)->toDateString())
            ->selectRaw('payment_method, SUM(total) as total')->groupBy('payment_method')->get();
        $sum = (float) $rows->sum('total');

        return $cache[$key] = $sum > 0
            ? round($rows->sum(fn ($r) => self::rate($r->payment_method) * (float) $r->total) / $sum, 2)
            : self::credit();
    }
}
