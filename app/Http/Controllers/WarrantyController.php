<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\AuditService;
use App\Services\WarrantyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Termo de garantia de uma venda: completar os dados (IMEI, nº de série, cor...) e imprimir. */
class WarrantyController extends Controller
{
    public function __construct(private readonly WarrantyService $warranty)
    {
    }

    public function edit(Sale $sale): View
    {
        $sale->load(['customer', 'items.product']);

        return view('warranty.edit', ['sale' => $sale, 's' => $this->warranty->settings(), 'w' => $this->warranty->forSale($sale)]);
    }

    public function update(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:3650'],
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'array'],
            'items.*.*' => ['nullable', 'string', 'max:60'],
        ], [], ['days' => 'prazo']);

        $sale->load('items');
        $this->warranty->saveForSale($sale, $data);
        AuditService::log('garantia', "Termo de garantia da venda {$sale->code} preenchido", $sale);

        return redirect()->route('warranty.edit', [$sale, 'imprimir' => 1])->with('success', 'Dados salvos. Se o termo não abrir sozinho, clique em "Imprimir termo".');
    }

    public function pdf(Sale $sale)
    {
        return $this->warranty->pdf($sale)->stream('termo-de-garantia-'.$sale->code.'.pdf');
    }
}
