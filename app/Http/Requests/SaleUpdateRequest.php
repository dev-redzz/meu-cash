<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaleUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function hasOpenInstallments(): bool
    {
        $sale = $this->route('sale');

        return $sale instanceof \App\Models\Sale && $sale->installments()->open()->exists();
    }

    public function messages(): array
    {
        return ['customer_id.required' => 'Esta venda tem parcelas em aberto: escolha o cliente que vai pagar.'];
    }

    public function rules(): array
    {
        return [
            // Venda com parcela em aberto precisa de cliente: sem ele não há de quem cobrar.
            'customer_id' => [$this->hasOpenInstallments() ? 'required' : 'nullable', Rule::exists('customers', 'id')->where('company_id', tenant_id())],
            'sale_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
