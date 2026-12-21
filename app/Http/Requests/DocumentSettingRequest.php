<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Configurações › Documentos: cláusulas do comprovante e mensagens do WhatsApp. */
class DocumentSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'receipt_terms' => ['nullable', 'string', 'max:5000'],
            'whatsapp_template_lembrete' => ['required', 'string', 'max:1000'],
            'whatsapp_template_vence_hoje' => ['required', 'string', 'max:1000'],
            'whatsapp_template_atrasada' => ['required', 'string', 'max:1000'],
            'whatsapp_template_pagamento' => ['required', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['receipt_terms' => 'cláusulas', 'whatsapp_template_lembrete' => 'lembrete', 'whatsapp_template_vence_hoje' => 'vencendo hoje', 'whatsapp_template_atrasada' => 'atrasada', 'whatsapp_template_pagamento' => 'confirmação de pagamento'];
    }
}
