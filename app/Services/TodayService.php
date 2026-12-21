<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\CatalogOrder;
use App\Models\Installment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\TodayCheck;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * "Hoje na sua loja": o que fazer hoje, cada item com o botão que resolve e a opção de marcar como feito.
 * Item: key, tone (late|today|stock|order|setup), title, text, action [label, url, external], done (null ou "HH:MM"), doneLabel.
 */
class TodayService
{
    public function tasks(User $user): array
    {
        $today = Carbon::today();
        $checks = TodayCheck::where('day', $today->toDateString())->pluck('updated_at', 'key');
        $tasks = [];

        // Pedidos da loja online esperando: é venda pronta, vem primeiro.
        $orders = CatalogOrder::pending()->count();
        if ($orders > 0) {
            $tasks[] = [
                'key' => 'orders', 'tone' => 'order',
                'title' => $orders === 1 ? '1 pedido da loja online esperando' : "{$orders} pedidos da loja online esperando",
                'text' => 'Confirme para virar venda e separar o estoque.',
                'action' => ['label' => 'Ver pedidos', 'url' => route('orders.index')],
            ];
        }

        // Parcelas que vencem hoje: uma linha por cliente, com o lembrete no WhatsApp.
        $dueToday = Installment::with('customer')->open()->whereDate('due_date', $today->toDateString())->orderByDesc('amount')->get();
        $reminded = WhatsAppMessage::whereIn('installment_id', $dueToday->pluck('id'))->whereDate('created_at', $today)->latest('id')->get()->unique('installment_id')->keyBy('installment_id');
        foreach ($dueToday->take(5) as $installment) {
            $key = 'due-'.$installment->id;
            $sent = $reminded->get($installment->id);
            $tasks[] = [
                'key' => $key, 'tone' => 'today',
                'title' => 'Lembrar '.($installment->customer?->name ?? 'cliente sem cadastro'),
                'text' => 'Parcela de '.money($installment->amount).' vence hoje.',
                'action' => $installment->customer ? ['label' => 'Lembrar', 'url' => route('installments.whatsapp', [$installment, 'tipo' => 'vence_hoje']), 'external' => true, 'whatsapp' => true] : null,
                'done' => $sent?->created_at ?? $checks->get($key),
                'doneLabel' => $sent ? 'Lembrado' : 'Feito',
                'locked' => (bool) $sent,
            ];
        }
        if ($dueToday->count() > 5) {
            $tasks[] = [
                'key' => 'due-more', 'tone' => 'today',
                'title' => 'Mais '.($dueToday->count() - 5).' parcelas vencem hoje',
                'text' => 'Somam '.money($dueToday->skip(5)->sum('amount')).'.',
                'action' => ['label' => 'Ver todas', 'url' => '#cobrancas'],
            ];
        }

        // Chegou o que o cliente pediu: produto voltou ao estoque e tem gente esperando.
        $arrived = \App\Models\ProductWait::waiting()
            ->whereHas('product', fn ($q) => $q->where('quantity', '>', 0))
            ->with('product')->get()->groupBy('product_id');
        foreach ($arrived->take(4) as $waits) {
            $product = $waits->first()->product;
            $names = $waits->pluck('name')->map(fn ($n) => str($n)->explode(' ')->first());
            $tasks[] = [
                'key' => 'arrived-'.$product->id, 'tone' => 'order',
                'title' => 'Chegou '.$product->fullName(),
                'text' => ($waits->count() === 1 ? $names->first().' está esperando.' : $names->take(3)->join(', ', ' e ').($waits->count() > 3 ? ' e mais '.($waits->count() - 3) : '').' estão esperando.'),
                'action' => ['label' => 'Avisar', 'url' => route('products.show', $product).'#espera'],
            ];
        }

        // Pós-venda: perguntar se deu tudo certo, no dia marcado na venda.
        $followups = \App\Models\Sale::with(['customer', 'items'])->completed()->whereDate('followup_at', $today->toDateString())->whereNotNull('customer_id')->limit(5)->get();
        foreach ($followups as $sale) {
            $phone = $sale->customer?->whatsappNumber();
            $first = $sale->items->first()?->description ?? 'a compra';
            $product = $sale->items->count() > 1 ? $first.' e os outros itens' : $first;
            $text = strtr((string) \App\Models\Setting::get('whatsapp_template_posvenda'), [
                '{cliente}' => str($sale->customer->name)->explode(' ')->first(),
                '{produto}' => mb_strtolower(mb_substr($product, 0, 1)) === mb_substr($product, 0, 1) ? $product : 'o '.$product,
                '{empresa}' => tenant()->company()?->name ?? '',
            ]);
            $key = 'followup-'.$sale->id;
            $tasks[] = [
                'key' => $key, 'tone' => 'today',
                'title' => 'Pós-venda: '.$sale->customer->name,
                'text' => 'Comprou '.$first.' em '.$sale->sale_date->format('d/m').'. Pergunte se deu tudo certo.',
                'action' => $phone ? ['label' => 'Perguntar', 'url' => app(WhatsAppService::class)->link($phone, $text), 'external' => true, 'whatsapp' => true] : ['label' => 'Ver venda', 'url' => route('sales.show', $sale)],
                'done' => $checks->get($key),
                'doneLabel' => 'Feito',
            ];
        }

        // Atrasadas.
        $late = Installment::open()->whereDate('due_date', '<', $today->toDateString());
        $lateCount = (clone $late)->count();
        if ($lateCount > 0) {
            $people = (clone $late)->distinct()->count('customer_id');
            $tasks[] = [
                'key' => 'late', 'tone' => 'late',
                'title' => $lateCount === 1 ? '1 parcela atrasada' : "{$lateCount} parcelas atrasadas",
                'text' => money((clone $late)->sum('amount')).' na rua, de '.($people === 1 ? '1 cliente' : "{$people} clientes").'.',
                'action' => ['label' => 'Cobrar', 'url' => '#cobrancas'],
            ];
        }

        // Esgotou e estava vendendo: uma linha por produto.
        $hot = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'concluida')
            ->where('sales.sale_date', '>=', $today->copy()->subDays(30)->toDateString())
            ->where('products.quantity', '<=', 0)
            ->where('products.status', '!=', ProductStatus::Cancelado->value)
            ->where('products.company_id', tenant_id())
            ->select('sale_items.product_id', DB::raw('SUM(sale_items.quantity) as qty'))
            ->groupBy('sale_items.product_id')
            ->havingRaw('SUM(sale_items.quantity) >= 2')
            ->orderByDesc('qty')
            ->limit(3)
            ->get();
        $hotProducts = Product::whereIn('id', $hot->pluck('product_id'))->get()->keyBy('id');
        foreach ($hot as $row) {
            if (! $product = $hotProducts->get($row->product_id)) {
                continue;
            }
            $tasks[] = [
                'key' => 'restock-'.$product->id, 'tone' => 'stock',
                'title' => 'Repor '.$product->fullName(),
                'text' => 'Esgotou e vendeu '.(int) $row->qty.' nos últimos 30 dias.',
                'action' => ['label' => 'Ver produto', 'url' => route('products.show', $product)],
            ];
        }

        // Estoque no mínimo.
        $lowQuery = Product::lowStock()->whereNotIn('id', $hot->pluck('product_id'));
        $low = (clone $lowQuery)->count();
        if ($low > 0) {
            $tasks[] = [
                'key' => 'low', 'tone' => 'stock',
                'title' => $low === 1 ? '1 produto no estoque mínimo' : "{$low} produtos no estoque mínimo",
                'text' => (clone $lowQuery)->orderBy('quantity')->limit(3)->get()->map(fn (Product $p) => $p->fullName().' ('.$p->quantity.')')->join(', ').($low > 3 ? ' e outros.' : '.'),
                'action' => ['label' => 'Ver lista', 'url' => route('products.index', ['repor' => 1])],
            ];
        }

        // Primeiros passos (só para quem administra).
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

        // Marcado como feito hoje: fica riscado, no fim da lista.
        $tasks = array_map(function (array $task) use ($checks) {
            $task['action'] ??= null;
            $task['done'] ??= $checks->get($task['key']);
            $task['doneLabel'] ??= 'Feito';
            $task['locked'] ??= false;
            $task['done'] = $task['done'] ? Carbon::parse($task['done'])->format('H:i') : null;

            return $task;
        }, $tasks);
        usort($tasks, fn ($a, $b) => (int) (bool) $a['done'] <=> (int) (bool) $b['done']);

        return $tasks;
    }

    public function toggle(string $key, bool $done, User $user): void
    {
        $today = Carbon::today()->toDateString();
        if ($done) {
            TodayCheck::updateOrCreate(['day' => $today, 'key' => $key], ['user_id' => $user->id]);
        } else {
            TodayCheck::where('day', $today)->where('key', $key)->delete();
        }
    }
}
