<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;
use App\Support\Barcode;

/**
 * Código de barras próprio da loja: EAN-13 começando com 2 (faixa de uso interno),
 * lido por qualquer leitor e pronto para a etiqueta.
 */
class BarcodeService
{
    public function autoEnabled(): bool
    {
        return Setting::get('barcode_auto') === '1';
    }

    /** Dá um código próprio ao produto, se ele ainda não tiver. Devolve o código. */
    public function assign(Product $product): string
    {
        if ($product->barcode) {
            return $product->barcode;
        }

        // Usa a empresa do próprio produto: funciona mesmo fora de uma tela da loja (importação, comandos).
        $company = (int) $product->company_id;
        $taken = fn (string $code) => Product::withoutGlobalScopes()->where('company_id', $company)
            ->where('barcode', $code)->where('id', '!=', $product->id)->exists();

        $code = Barcode::internalEan($company, $product->id);
        while ($taken($code)) {
            $code = Barcode::internalEan($company, $product->id + random_int(100000, 999999));
        }
        $product->forceFill(['barcode' => $code])->saveQuietly();

        return $code;
    }

    /** Gera código para todos os produtos da loja que estão sem. Devolve quantos ganharam. */
    public function fillMissing(): int
    {
        $count = 0;
        Product::where(fn ($q) => $q->whereNull('barcode')->orWhere('barcode', ''))
            ->orderBy('id')
            ->each(function (Product $product) use (&$count) {
                $this->assign($product);
                $count++;
            });

        return $count;
    }

    public function stats(): array
    {
        $total = Product::count();
        $missing = Product::where(fn ($q) => $q->whereNull('barcode')->orWhere('barcode', ''))->count();
        $own = Product::where('barcode', 'like', '2%')->whereRaw('LENGTH(barcode) = 13')->count();

        return ['total' => $total, 'missing' => $missing, 'own' => $own, 'other' => $total - $missing - $own];
    }
}
