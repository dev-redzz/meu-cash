<?php

namespace App\Http\Controllers;

use App\Models\CatalogOrder;
use App\Services\CatalogOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Pedidos que chegaram pela loja online. */
class OrderController extends Controller
{
    public function __construct(private readonly CatalogOrderService $orders)
    {
    }

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['confirmado', 'recusado'], true) ? $request->query('status') : 'pendente';

        $orders = CatalogOrder::with('sale', 'handler')->where('status', $status)->latest('id')->paginate(20)->withQueryString();
        $ids = $orders->getCollection()->flatMap(fn (CatalogOrder $o) => collect($o->items)->pluck('product_id'))->unique();
        $photos = \App\Models\Product::whereIn('id', $ids)->get()->mapWithKeys(fn ($p) => [$p->id => $p->displayPhotoUrls()[0] ?? null]);

        return view('orders.index', [
            'status' => $status,
            'orders' => $orders,
            'photos' => $photos,
            'counts' => CatalogOrder::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status'),
            'service' => $this->orders,
        ]);
    }

    public function confirm(Request $request, CatalogOrder $order): RedirectResponse
    {
        $data = $request->validate(['payment_method' => ['required', Rule::in(array_values(CatalogOrderService::PAYMENTS))]]);

        try {
            $sale = $this->orders->confirm($order, $data['payment_method']);
        } catch (ValidationException $e) {
            return back()->with('error', 'Não deu para confirmar: '.collect($e->errors())->flatten()->first());
        }

        return redirect()->route('sales.show', $sale)->with('success', "Pedido confirmado: virou a venda {$sale->code} e o estoque já baixou.");
    }

    public function reject(CatalogOrder $order): RedirectResponse
    {
        $this->orders->reject($order);

        return back()->with('success', 'Pedido recusado.');
    }
}
