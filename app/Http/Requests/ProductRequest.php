<?php

namespace App\Http\Requests;

use App\Enums\ProductStatus;
use Illuminate\Validation\Rule;

class ProductRequest extends MoneyRequest
{
    protected array $moneyFields = ['purchase_price', 'sale_price'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $digits = [];
        foreach (['ncm', 'cest', 'cfop'] as $field) {
            if ($this->filled($field)) {
                $digits[$field] = preg_replace('/\D/', '', (string) $this->input($field));
            }
        }
        $digits['unit'] = $this->filled('unit') ? strtoupper(trim((string) $this->input('unit'))) : 'UN';
        $digits['origin'] = $this->filled('origin') ? $this->input('origin') : 0;
        $digits['in_catalog'] = $this->has('in_catalog') ? $this->boolean('in_catalog') : true;
        $digits['featured'] = $this->boolean('featured');

        // Campos extras da loja (IMEI, nº de série...): só os que existem e estão preenchidos.
        // Valores de campos que a loja apagou ficam guardados, caso o campo volte.
        $fields = array_keys(\App\Support\ProductFields::all());
        $current = $this->route('product')?->extra ?? [];
        $extra = array_diff_key(is_array($current) ? $current : [], array_flip($fields));
        foreach ($fields as $key) {
            $value = trim((string) data_get($this->input('extra'), $key, ''));
            if ($value !== '') {
                $extra[$key] = $value;
            }
        }
        $digits['extra'] = $extra ?: null;

        // Grade de tamanho e cor (só no cadastro): cada linha vira um produto. A quantidade total é a soma.
        if (! $this->route('product') && $this->boolean('has_grade')) {
            $grade = collect($this->input('grade', []))
                ->filter(fn ($row) => is_array($row))
                ->map(fn ($row) => [
                    'size' => filled($row['size'] ?? null) ? trim((string) $row['size']) : null,
                    'color' => filled($row['color'] ?? null) ? trim((string) $row['color']) : null,
                    'quantity' => (int) ($row['quantity'] ?? 0),
                ])
                ->filter(fn ($row) => $row['size'] !== null || $row['color'] !== null)
                ->unique(fn ($row) => mb_strtolower($row['size'].'|'.$row['color']))
                ->values()
                ->all();
            $digits['grade'] = $grade;
            $digits['quantity'] = array_sum(array_column($grade, 'quantity'));
            $digits['barcode'] = null;
        } else {
            $digits['grade'] = null;
        }

        foreach (['size', 'color'] as $field) {
            if ($this->has($field)) {
                $digits[$field] = filled($this->input($field)) ? trim((string) $this->input($field)) : null;
            }
        }

        $this->merge($digits);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('company_id', tenant_id())],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'extra' => ['nullable', 'array'],
            'extra.*' => ['nullable', 'string', 'max:80'],
            'barcode' => ['nullable', 'string', 'max:50', Rule::unique('products', 'barcode')->where('company_id', tenant_id())->ignore($this->route('product'))],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'sale_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'min_stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'notes' => ['nullable', 'string', 'max:5000'],
            'register_purchase' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:6'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['string'],
            'ncm' => ['nullable', 'regex:/^\d{8}$/'],
            'cest' => ['nullable', 'regex:/^\d{7}$/'],
            'cfop' => ['nullable', 'regex:/^5\d{3}$/'],
            'csosn' => ['nullable', Rule::in(array_keys(\App\Services\Fiscal\InvoiceService::CSOSN))],
            'origin' => ['nullable', 'integer', 'between:0,8'],
            'unit' => ['nullable', 'string', 'max:6'],
            'in_catalog' => ['nullable', 'boolean'],
            'featured' => ['boolean'],
            'description' => ['nullable', 'string', 'max:1500'],
            'grade' => ['nullable', 'array', 'max:120'],
            'grade.*.size' => ['nullable', 'string', 'max:20'],
            'grade.*.color' => ['nullable', 'string', 'max:30'],
            'grade.*.quantity' => ['integer', 'min:0', 'max:100000'],
            'size' => ['nullable', 'string', 'max:20'],
            'color' => ['nullable', 'string', 'max:30'],
            'apply_to_grade' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (\Illuminate\Validation\Validator $validator) {
                if (! $this->route('product') && $this->boolean('has_grade') && empty($this->input('grade'))) {
                    $validator->errors()->add('grade', 'Informe pelo menos um tamanho ou uma cor para montar a grade.');
                }

                $product = $this->route('product');
                if ($product instanceof \App\Models\Product && $product->isVariant()) {
                    $same = $product->siblings()->get(['size', 'color'])->first(fn ($o) => mb_strtolower((string) $o->size) === mb_strtolower((string) $this->input('size'))
                        && mb_strtolower((string) $o->color) === mb_strtolower((string) $this->input('color')));
                    if ($same) {
                        $validator->errors()->add('size', 'Já existe esse tamanho e cor nesta grade.');
                    }
                    if (blank($this->input('size')) && blank($this->input('color'))) {
                        $validator->errors()->add('size', 'Informe o tamanho ou a cor deste item da grade.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'ncm.regex' => 'O NCM tem 8 números (ex.: 8517.13.00).',
            'cest.regex' => 'O CEST tem 7 números.',
            'cfop.regex' => 'Use um CFOP de venda dentro do estado (começa com 5, ex.: 5102).',
            'grade.max' => 'A grade pode ter no máximo 120 combinações de tamanho e cor.',
        ];
    }
}
