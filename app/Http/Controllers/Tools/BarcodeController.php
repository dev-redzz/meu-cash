<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\BarcodeService;
use App\Support\Barcode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Produtos › Etiquetas e códigos › Código de barras próprio da loja. */
class BarcodeController extends Controller
{
    public function __construct(private readonly BarcodeService $barcodes)
    {
    }

    public function index(): View
    {
        $sample = Barcode::internalEan(tenant_id(), (int) (Product::max('id') ?? 0) + 1);

        return view('tools.barcodes', [
            'auto' => $this->barcodes->autoEnabled(),
            'stats' => $this->barcodes->stats(),
            'sample' => $sample,
            'sampleSvg' => Barcode::svg($sample),
            'withoutCode' => Product::where(fn ($q) => $q->whereNull('barcode')->orWhere('barcode', ''))->orderBy('name')->limit(8)->get(['id', 'name', 'model', 'size', 'color', 'variant_group', 'photos', 'quantity', 'sale_price']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Setting::put('barcode_auto', $request->boolean('auto') ? '1' : '0');

        return back()->with('success', $request->boolean('auto') ? 'Pronto: todo produto novo ganha código de barras.' : 'Geração automática desligada.');
    }

    public function generate(): RedirectResponse
    {
        $count = $this->barcodes->fillMissing();
        if ($count) {
            AuditService::log('produto', "Código de barras gerado para {$count} produtos");
        }

        return back()->with('success', $count ? "{$count} ".($count === 1 ? 'produto ganhou' : 'produtos ganharam').' código de barras.' : 'Todos os produtos já têm código de barras.');
    }

    /** Botão "Gerar código" na tela do produto. */
    public function product(Product $product): RedirectResponse
    {
        $code = $this->barcodes->assign($product);

        return back()->with('success', "Código {$code} gerado. Já pode imprimir a etiqueta.");
    }
}
