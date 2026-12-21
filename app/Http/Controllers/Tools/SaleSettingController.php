<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use App\Support\CardFees;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Ferramentas de Vendas e caixa: taxas da maquininha e regras de venda. */
class SaleSettingController extends Controller
{
    public function index(): View
    {
        return view('tools.index');
    }

    public function fees(): View
    {
        return view('tools.fees', ['fees' => CardFees::config()]);
    }

    public function updateFees(Request $request): RedirectResponse
    {
        $keys = ['card_fee_debit', 'card_fee_credit', 'card_fee_installment'];
        $request->merge(collect($keys)->mapWithKeys(fn ($k) => [$k => to_decimal($request->input($k)) ?? 0])->all());
        $data = $request->validate([
            'card_fee_debit' => ['required', 'numeric', 'min:0', 'max:30'],
            'card_fee_credit' => ['required', 'numeric', 'min:0', 'max:30'],
            'card_fee_installment' => ['required', 'numeric', 'min:0', 'max:10'],
        ], [], ['card_fee_debit' => 'débito', 'card_fee_credit' => 'crédito', 'card_fee_installment' => 'taxa por parcela']);
        foreach ($data as $key => $value) {
            Setting::put($key, (string) $value);
        }
        AuditService::log('configuracoes', 'Taxas da maquininha atualizadas');

        return back()->with('success', 'Taxas salvas.');
    }

    public function rules(): View
    {
        return view('tools.sale-rules', ['rules' => [
            'max_discount' => Setting::get('max_discount'),
            'followup_days' => Setting::get('followup_days'),
            'whatsapp_template_posvenda' => Setting::get('whatsapp_template_posvenda'),
        ]]);
    }

    public function updateRules(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'max_discount' => ['required', 'integer', 'min:0', 'max:100'],
            'followup_days' => ['required', 'integer', 'min:0', 'max:60'],
            'whatsapp_template_posvenda' => ['required', 'string', 'max:1000'],
        ], [], ['max_discount' => 'desconto máximo', 'followup_days' => 'dias do pós-venda', 'whatsapp_template_posvenda' => 'mensagem']);
        foreach ($data as $key => $value) {
            Setting::put($key, (string) $value);
        }
        AuditService::log('configuracoes', 'Regras de venda atualizadas');

        return back()->with('success', 'Regras salvas.');
    }
}
