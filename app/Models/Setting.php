<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use BelongsToCompany;

    public const DEFAULTS = [
        'initial_balance' => '0',
        'monthly_goal' => '0',
        'due_reminder_days' => '3',
        'target_markup' => '40',
        'weekly_summary' => '1',
        'barcode_auto' => '1',
        'card_fee_debit' => '1.99',
        'card_fee_credit' => '3.49',
        'card_fee_installment' => '1.5',
        'max_discount' => '10',
        'followup_days' => '3',
        'whatsapp_template_posvenda' => 'Olá, {cliente}! Aqui é da {empresa}. Passando para saber se deu tudo certo com {produto}. Qualquer coisa, é só chamar por aqui!',
        'receipt_terms' => "O COMPRADOR declara ter recebido os produtos descritos neste documento, conferidos e em perfeito estado de funcionamento.\nNas compras parceladas, o COMPRADOR reconhece o saldo em aberto como dívida e se compromete a pagar cada parcela até a data de vencimento indicada.\nO atraso no pagamento pode gerar a cobrança dos valores devidos, conforme combinado entre as partes.\nOs produtos têm a garantia legal prevista no Código de Defesa do Consumidor. A garantia não cobre mau uso, quedas, contato com líquidos ou violação do aparelho.\nEste documento não substitui a nota fiscal.",
        'whatsapp_template_lembrete' => 'Olá, {cliente}! Passando para lembrar que a parcela {parcela} no valor de {valor} vence em {vencimento}. Qualquer dúvida, estou à disposição. {empresa}',
        'whatsapp_template_vence_hoje' => 'Olá, {cliente}! A parcela {parcela} no valor de {valor} vence hoje ({vencimento}). Pode me enviar o comprovante por aqui quando pagar. {empresa}',
        'whatsapp_template_atrasada' => 'Olá, {cliente}! A parcela {parcela} no valor de {valor}, com vencimento em {vencimento}, consta em aberto. Podemos combinar o pagamento? {empresa}',
        'whatsapp_template_pagamento' => 'Olá, {cliente}! Confirmo o recebimento da parcela {parcela} no valor de {valor}. Obrigado! {empresa}',
    ];

    protected $fillable = ['key', 'value'];

    /** Configurações já lidas nesta requisição: [empresa => [quando, [chave => valor]]]. */
    private static array $loaded = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        $company = tenant_id();
        $value = $company ? (self::all_for($company)[$key] ?? null) : null;

        return $value ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    /** Todas as configurações da empresa numa consulta só (e num item só do cache), em vez de uma por chave. */
    private static function all_for(int $company): array
    {
        $slot = spl_object_id(app()).':'.$company;
        $hit = self::$loaded[$slot] ?? null;
        if ($hit && $hit[0] > microtime(true) - 30) {
            return $hit[1];
        }

        $values = Cache::rememberForever("settings.{$company}", fn () => static::query()->pluck('value', 'key')->all());
        self::$loaded = [$slot => [microtime(true), $values]] + array_slice(self::$loaded, 0, 50, true);

        return $values;
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        $company = tenant_id();
        Cache::forget("settings.{$company}");
        Cache::forget("setting.{$company}.{$key}");
        unset(self::$loaded[spl_object_id(app()).':'.$company]);
    }
}
