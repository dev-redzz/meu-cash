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
        return [
            'customer_id.required' => 'Esta venda tem parcelas em aberto: escolha o cliente que vai pagar.',
            'sale_date.before_or_equal' => 'A data da venda não pode ser no futuro. Confira o ano.',
            'sale_date.after_or_equal' => 'Data da venda inválida. Confira o ano.',
        ];
    }

    public function rules(): array
    {
        return [
            // Venda com parcela em aberto precisa de cliente: sem ele não há de quem cobrar.
            'customer_id' => [$this->hasOpenInstallments() ? 'required' : 'nullable', Rule::exists('customers', 'id')->where('company_id', tenant_id())],
            'sale_date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:'.now()->addDay()->toDateString()],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
