<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Campos extras do produto, criados pela própria loja (ex.: IMEI, nº de série, saúde da bateria).
 * Cada campo tem uma chave fixa: trocar o nome do campo não apaga o que já foi preenchido.
 */
class ProductFields
{
    public const MAX = 6;

    public const SUGGESTIONS = ['IMEI', 'Nº de série', 'Saúde da bateria', 'Armazenamento', 'Material', 'Validade'];

    /** @return array<string, string> chave => nome */
    public static function all(): array
    {
        $rows = json_decode((string) Setting::get('product_fields'), true);

        return is_array($rows) ? collect($rows)->filter(fn ($r) => is_array($r) && ! empty($r['key']) && ! empty($r['label']))
            ->mapWithKeys(fn ($r) => [$r['key'] => $r['label']])->all() : [];
    }

    /** @param array<int, array{key?: string, label?: string}> $rows */
    public static function save(array $rows): void
    {
        $out = [];
        foreach (array_slice($rows, 0, self::MAX) as $row) {
            $label = trim(preg_replace('/\s+/', ' ', (string) ($row['label'] ?? '')));
            if ($label === '') {
                continue;
            }
            $key = preg_match('/^f[a-z0-9]{6}$/', (string) ($row['key'] ?? '')) ? $row['key'] : 'f'.Str::lower(Str::random(6));
            $out[] = ['key' => $key, 'label' => mb_substr($label, 0, 30)];
        }
        Setting::put('product_fields', json_encode($out, JSON_UNESCAPED_UNICODE));
    }

    /** Só os campos configurados e preenchidos, na ordem da loja: nome => valor. */
    public static function values(?array $extra): array
    {
        $extra ??= [];
        $out = [];
        foreach (self::all() as $key => $label) {
            if (filled($extra[$key] ?? null)) {
                $out[$label] = $extra[$key];
            }
        }

        return $out;
    }
}
