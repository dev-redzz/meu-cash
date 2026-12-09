<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Setting;
use App\Support\WarrantyTemplates;
use Barryvdh\DomPDF\Facade\Pdf;

/** Termo de garantia entregue ao cliente depois da venda. */
class WarrantyService
{
    public const LISTS = ['covers', 'excludes', 'conditions'];

    /** Configuração da loja; o que estiver vazio vem do modelo do tipo de loja. */
    public function settings(): array
    {
        $niche = Setting::get('warranty_niche', 'geral');
        $niche = isset(WarrantyTemplates::NICHES[$niche]) ? $niche : 'geral';
        $t = WarrantyTemplates::get($niche);

        $s = [
            'enabled' => Setting::get('warranty_enabled', '0') === '1',
            'niche' => $niche,
            'days' => (int) (Setting::get('warranty_days') ?: $t['days']),
            'declaration' => Setting::get('warranty_declaration') ?: $t['declaration'],
            'city' => Setting::get('warranty_city') ?: trim(Setting::get('fiscal_city', '').(Setting::get('fiscal_uf') ? ' – '.Setting::get('fiscal_uf') : '')),
            'object' => $t['object'],
            'fields' => $t['fields'],
        ];
        foreach (self::LISTS as $list) {
            $saved = $this->lines((string) Setting::get('warranty_'.$list));
            $s[$list] = $saved ?: $t[$list];
        }

        return $s;
    }

    public function save(array $data): void
    {
        Setting::put('warranty_enabled', ! empty($data['enabled']) ? '1' : '0');
        Setting::put('warranty_niche', $data['niche']);
        Setting::put('warranty_days', (string) (int) $data['days']);
        Setting::put('warranty_city', trim((string) ($data['city'] ?? '')));
        Setting::put('warranty_declaration', trim((string) ($data['declaration'] ?? '')));
        foreach (self::LISTS as $list) {
            Setting::put('warranty_'.$list, implode("\n", $this->lines((string) ($data[$list] ?? ''))));
        }
    }

    /** Volta os textos para o modelo do tipo de loja escolhido. */
    public function reset(string $niche, ?string $city = null): void
    {
        Setting::put('warranty_city', trim((string) $city));
        Setting::put('warranty_niche', isset(WarrantyTemplates::NICHES[$niche]) ? $niche : 'geral');
        foreach (['days', 'declaration', ...self::LISTS] as $key) {
            Setting::put('warranty_'.$key, '');
        }
    }

    /** Dados desta venda (prazo e detalhes por item), já preenchidos com o que o sistema sabe. */
    public function forSale(Sale $sale): array
    {
        $s = $this->settings();
        $saved = $sale->warranty ?? [];
        $items = [];
        foreach ($sale->items as $item) {
            $product = $item->product;
            $known = array_filter([
                'model' => $product?->model,
                'color' => $product?->color,
                'size' => $product?->size,
            ]);
            $items[$item->id] = array_merge(array_intersect_key($known, $s['fields']), array_filter($saved['items'][$item->id] ?? [], fn ($v) => filled($v)));
        }

        return ['days' => (int) ($saved['days'] ?? $s['days']), 'items' => $items];
    }

    public function saveForSale(Sale $sale, array $data): void
    {
        $fields = array_keys($this->settings()['fields']);
        $items = [];
        foreach ($sale->items as $item) {
            $row = array_intersect_key($data['items'][$item->id] ?? [], array_flip($fields));
            $items[$item->id] = array_map(fn ($v) => mb_substr(trim((string) $v), 0, 60), array_filter($row, fn ($v) => filled($v)));
        }
        $sale->update(['warranty' => ['days' => (int) $data['days'], 'items' => $items]]);
    }

    /** Tudo o que o termo impresso precisa, com {loja} e {dias} já trocados. */
    public function termData(Sale $sale): array
    {
        $sale->loadMissing(['customer', 'items.product']);
        $s = $this->settings();
        $w = $this->forSale($sale);
        $company = tenant()->company();
        $replace = fn (string $text) => strtr($text, ['{loja}' => $company->name, '{dias}' => (string) $w['days']]);
        foreach (self::LISTS as $list) {
            $s[$list] = array_map($replace, $s[$list]);
        }
        $s['declaration'] = $replace($s['declaration']);

        return ['sale' => $sale, 'company' => $company, 's' => $s, 'w' => $w];
    }

    public function pdf(Sale $sale)
    {
        return Pdf::loadView('warranty.term', $this->termData($sale))->setPaper('a4');
    }

    private function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text)), fn ($l) => $l !== ''));
    }
}
