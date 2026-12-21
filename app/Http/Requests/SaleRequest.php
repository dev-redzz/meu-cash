<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaleRequest extends MoneyRequest
{
    protected array $moneyFields = ['discount', 'down_payment'];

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
                'unit_cost' => to_decimal($item['unit_cost'] ?? 0),
            ])
            ->values()
            ->all();

        $subtotal = collect($items)->sum(fn ($i) => (float) $i['unit_price'] * $i['quantity']);
        $total = max(0, $subtotal - (float) ($this->input('discount') ?? 0));
        $down = $this->input('down_payment');

        if ($down === null) {
            $down = $this->input('payment_method') === 'parcelado' ? 0 : $total;
        }

        // Várias formas de pagamento: o que foi pago agora é a soma das formas.
        $splits = collect($this->input('splits', []))
            ->filter(fn ($row) => is_array($row) && filled($row['method'] ?? null) && (float) to_decimal($row['amount'] ?? 0) > 0)
            ->map(fn ($row) => ['method' => (string) $row['method'], 'amount' => to_decimal($row['amount'])])
            ->values()->all();
        if (count($splits) >= 2) {
            $down = round(collect($splits)->sum(fn ($r) => (float) $r['amount']), 2);
            $this->merge(['payment_method' => collect($splits)->sortByDesc(fn ($r) => (float) $r['amount'])->first()['method']]);
        } else {
            $splits = [];
        }

        $this->merge(['items' => $items, 'discount' => $this->input('discount') ?? 0, 'down_payment' => $down, 'splits' => $splits]);
    }

    public function messages(): array
    {
        return [
            'sale_date.before_or_equal' => 'A data da venda não pode ser no futuro. Confira o ano.',
            'sale_date.after_or_equal' => 'Data da venda inválida. Confira o ano.',
            'first_due_date.after_or_equal' => 'O primeiro vencimento não pode ser antes da data da venda.',
            'first_due_date.before_or_equal' => 'Vencimento muito distante. Confira o ano.',
        ];
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('company_id', tenant_id())],
            'user_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', tenant_id())->where('active', true)],
            'sale_date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:'.now()->addDay()->toDateString()],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('company_id', tenant_id())],
            'items.*.description' => ['required_without:items.*.product_id', 'nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'down_payment_method' => ['nullable', Rule::in(array_keys(PaymentMethod::receiving()))],
            'down_payment' => ['nullable', 'numeric', 'min:0'],
            'installments_count' => ['nullable', 'integer', 'min:1', 'max:60'],
            'first_due_date' => ['nullable', 'date', 'after_or_equal:sale_date', 'before_or_equal:'.now()->addYears(5)->toDateString()],
            'interval_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'splits' => ['nullable', 'array', 'max:6'],
            'splits.*.method' => ['required', Rule::in(array_keys(PaymentMethod::receiving()))],
            'splits.*.amount' => ['required', 'numeric', 'min:0.01'],
            'card_installments' => ['nullable', 'integer', 'min:1', 'max:24'],
            'followup' => ['nullable', 'boolean'],
            'approval_id' => ['nullable', 'integer'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $subtotal = collect($this->input('items', []))->sum(fn ($i) => (float) ($i['unit_price'] ?? 0) * (int) ($i['quantity'] ?? 1));
                $total = $subtotal - (float) $this->input('discount', 0);

                if ($total < 0) {
                    $validator->errors()->add('discount', 'O desconto não pode ser maior que o subtotal.');
                }

                if ((float) $this->input('down_payment', 0) > $total + 0.001) {
                    $validator->errors()->add('down_payment', 'A entrada não pode ser maior que o total da venda.');
                }

                if ($total - (float) $this->input('down_payment', 0) > 0.009 && blank($this->input('first_due_date'))) {
                    $validator->errors()->add('first_due_date', 'Informe o vencimento da primeira parcela.');
                }

                // Fiado sem cliente: as parcelas ficariam sem ninguém para cobrar.
                if ($total - (float) $this->input('down_payment', 0) > 0.009 && blank($this->input('customer_id'))) {
                    $validator->errors()->add('customer_id', 'Para vender parcelado, escolha o cliente que vai pagar as parcelas.');
                }
            },
        ];
    }
}
