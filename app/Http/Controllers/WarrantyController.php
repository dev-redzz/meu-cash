<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\WarrantyService;

/** Termo de garantia de uma venda, pronto para imprimir. */
class WarrantyController extends Controller
{
    public function pdf(Sale $sale, WarrantyService $warranty)
    {
        return $warranty->pdf($sale)->stream('termo-de-garantia-'.$sale->code.'.pdf');
    }
}
