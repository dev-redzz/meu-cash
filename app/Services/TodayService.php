<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\Installment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * "Hoje na sua loja": o que a dona precisa fazer hoje, já com o botão para fazer.
 * Cada tarefa: key, tone (late|today|stock|setup), title, text, action [label, url], people (cobranças do dia).
 */
class TodayService
{
    public function tasks(User $user): array
    {
        $today = Carbon::today()->toDateString();
        $tasks = [];

        // 1. Parcelas que vencem hoje: lembrar agora ainda evita o atraso.
        $dueToday = Installment::with('customer')->open()->whereDate('due_date', $today)->orderBy('amount', 'desc')->get();
        if ($dueToday->isNotEmpty()) {
            $n = $dueToday->count();
            $tasks[] = [
                'key' => 'today',
                'tone' => 'today',
                'title' => $n === 1 ? '1 parcela vence hoje' : "{$n} parcelas vencem hoje",
                'text' => 'Somam '.money($dueToday->sum('amount')).'. Um lembrete agora costuma evitar o atraso.',
                'action' => null,
                'people' => $dueToday->take(4)->map(fn (Installment $i) => [
                    'name' => $i->customer?->name ?? 'Sem cliente',
                    'amount' => money($i->amount),
                    'url' => $i->customer ? route('installments.whatsapp', [$i, 'tipo' => 'vence_hoje']) : null,
                ])->all(),
                'more' => max(0, $n - 4),
            ];
        }

        // 2. Atrasadas.
        $late = Installment::open()->where('due_date', '<', $today);
        $lateCount = (clone $late)->count();
        if ($lateCount > 0) {
            $people = (clone $late)->distinct()->count('customer_id');
            $tasks[] = [
                'key' => 'late',
                'tone' => 'late',
                'title' => $lateCount === 1 ? '1 parcela atrasada' : "{$lateCount} parcelas atrasadas",
                'text' => money((clone $late)->sum('amount')).' na rua, de '.($people === 1 ? '1 cliente' : "{$people} clientes").'.',
                'action' => ['label' => 'Cobrar', 'url' => '#cobrancas'],
            ];
        }

        // 3. Esgotou e estava vendendo: é o que mais faz perder venda.
        $since = Carbon::today()->subDays(30)->toDateString();
        $hot = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'concluida')
            ->where('sales.sale_date', '>=', $since)
            ->where('products.quantity', '<=', 0)
            ->where('products.status', '!=', ProductStatus::Cancelado->value)
            ->where('products.company_id', tenant_id())
            ->select('sale_items.product_id', DB::raw('SUM(sale_items.quantity) as qty'))
            ->groupBy('sale_items.product_id')
            ->havingRaw('SUM(sale_items.quantity) >= 2')
            ->orderByDesc('qty')
            ->limit(3)
            ->get();
        if ($hot->isNotEmpty()) {
            $products = Product::whereIn('id', $hot->pluck('product_id'))->get()->keyBy('id');
            $first = $products->get($hot->first()->product_id);
            $tasks[] = [
                'key' => 'restock',
                'tone' => 'stock',
                'title' => $hot->count() === 1 ? 'Repor '.$first->fullName() : 'Repor '.$hot->count().' produtos que esgotaram',
                'text' => $hot->map(fn ($row) => ($products->get($row->product_id)?->fullName() ?? 'Produto').' vendeu '.(int) $row->qty)->join(', ', ' e ').' nos últimos 30 dias.',
                'action' => ['label' => 'Ver produto', 'url' => route('products.show', $first)],
            ];
        }

        // 4. Estoque no mínimo.
        $low = Product::lowStock()->whereNotIn('id', $hot->pluck('product_id'))->count();
        if ($low > 0) {
            $tasks[] = [
                'key' => 'low',
                'tone' => 'stock',
                'title' => $low === 1 ? '1 produto no estoque mínimo' : "{$low} produtos no estoque mínimo",
                'text' => Product::lowStock()->whereNotIn('id', $hot->pluck('product_id'))->orderBy('quantity')->limit(3)->get()->map(fn (Product $p) => $p->fullName().' ('.$p->quantity.')')->join(', ').($low > 3 ? ' e outros.' : '.'),
                'action' => ['label' => 'Ver lista', 'url' => route('products.index', ['repor' => 1])],
            ];
        }

        // 5. Primeiros passos (só para quem administra).
        if ($user->isAdmin()) {
            $productCount = Product::count();
            if ($productCount === 0) {
                $tasks[] = ['key' => 'first-product', 'tone' => 'setup', 'title' => 'Cadastre o primeiro produto', 'text' => 'Com o estoque no sistema, a venda baixa sozinha e a etiqueta sai pronta.', 'action' => ['label' => 'Cadastrar', 'url' => route('products.create')]];
            } elseif (! Sale::exists()) {
                $tasks[] = ['key' => 'first-sale', 'tone' => 'setup', 'title' => 'Registre a primeira venda', 'text' => 'Leva menos de um minuto: escolha o produto e a forma de pagamento.', 'action' => ['label' => 'Nova venda', 'url' => route('sales.create')]];
            } elseif ($productCount >= 3 && Setting::get('catalog_enabled', '0') !== '1') {
                $tasks[] = ['key' => 'catalog', 'tone' => 'setup', 'title' => 'Ligue a loja online', 'text' => 'Seus produtos viram uma vitrine com link para mandar no WhatsApp e no Instagram.', 'action' => ['label' => 'Configurar', 'url' => route('settings.catalog')]];
            }
        }

        return $tasks;
    }
}
