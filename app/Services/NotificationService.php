<?php

namespace App\Services;

use App\Enums\InstallmentStatus;
use App\Models\AppNotification;
use App\Models\Installment;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class NotificationService
{
    public function notify(string $type, string $title, ?string $message = null, ?string $url = null, ?string $key = null): AppNotification
    {
        $data = ['type' => $type, 'title' => $title, 'message' => $message, 'url' => $url];

        if ($key) {
            return AppNotification::firstOrCreate(['key' => $key], $data);
        }

        return AppNotification::create($data);
    }

    public function notifyCatalogOrder(\App\Models\CatalogOrder $order): void
    {
        $this->notify(
            'pedido_loja',
            'Novo pedido de '.$order->name(),
            count($order->items).' '.(count($order->items) === 1 ? 'item' : 'itens').', '.money($order->total).'. Confirme para virar venda.',
            route('orders.index'),
            'pedido-loja-'.$order->id,
        );
    }

    public function syncIfDue(): void
    {
        if (Cache::add('meucash.alerts-sync.'.tenant_id(), true, now()->addMinutes(30))) {
            $this->sync();
        }
    }

    public function sync(): void
    {
        $today = Carbon::today();
        $limit = $today->copy()->addDays(max(0, (int) Setting::get('due_reminder_days', 3)));

        Installment::where('status', InstallmentStatus::Pendente->value)->where('due_date', '<', $today->toDateString())->update(['status' => InstallmentStatus::Vencido->value]);

        // Um aviso por parcela (chave fixa): busca de uma vez as chaves que já existem e grava só as novas.
        $rows = [];
        Installment::with(['customer', 'sale'])
            ->open()
            ->where('due_date', '<=', $limit->toDateString())
            ->get()
            ->each(function (Installment $installment) use ($today, &$rows) {
                $overdue = $installment->due_date->lt($today);
                $who = $installment->customer?->name ?? 'Cliente';
                $key = ($overdue ? 'parcela_vencida_' : 'parcela_proxima_').$installment->id;
                $rows[$key] = [
                    'key' => $key,
                    'type' => $overdue ? 'parcela_vencida' : 'parcela_proxima',
                    'title' => $overdue ? "Parcela vencida · {$who}" : "Parcela vence em {$installment->due_date->format('d/m')} · {$who}",
                    'message' => "Parcela {$installment->label()} de ".money($installment->amount).' · '.$installment->originLabel(),
                    'url' => $installment->originUrl(),
                ];
            });

        if (! $rows) {
            return;
        }

        $existing = [];
        foreach (array_chunk(array_keys($rows), 500) as $keys) {
            $existing += AppNotification::whereIn('key', $keys)->pluck('key')->flip()->all();
        }

        $now = now();
        $new = array_map(fn ($row) => $row + ['company_id' => tenant_id(), 'created_at' => $now, 'updated_at' => $now], array_values(array_diff_key($rows, $existing)));
        foreach (array_chunk($new, 200) as $chunk) {
            AppNotification::insert($chunk);
        }

    }
}
