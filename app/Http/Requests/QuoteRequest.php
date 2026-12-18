<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class QuoteRequest extends MoneyRequest
{
    protected array $moneyFields = ['discount'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $items = collect($this->input('items', []))
            ->filter(fn ($item) => is_array($item) && (filled($item['product_id'] ?? null) || filled($item['description'] ?? null)))
            ->map(fn ($item) => [
                'product_id' => filled($item['product_id'] ?? null) ? (int) $item['product_id'] : null,
                'description' => $item['description'] ?? null,
                'quantity' => (int) ($item['quantity'] ?? 1),
                'unit_price' => to_decimal($item['unit_price'] ?? 0),
            ])->values()->all();

        $this->merge(['items' => $items, 'discount' => $this->input('discount') ?? 0, 'customer_phone' => only_digits($this->input('customer_phone')) ?: null]);
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('company_id', tenant_id())],
            'customer_name' => ['nullable', 'required_without:customer_id', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'min:10', 'max:13'],
            'valid_until' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.now()->addYear()->toDateString()],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('company_id', tenant_id())],
            'items.*.description' => ['required_without:items.*.product_id', 'nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required_without' => 'Escolha um cliente ou escreva o nome de quem pediu o orçamento.',
            'items.required' => 'Adicione pelo menos um produto.',
            'valid_until.after_or_equal' => 'A validade não pode ser antes de hoje.',
            'customer_phone.min' => 'WhatsApp incompleto: use DDD + número.',
        ];
    }

    public function attributes(): array
    {
        return ['valid_until' => 'validade', 'customer_phone' => 'WhatsApp'];
    }
}
