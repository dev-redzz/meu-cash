@extends('layouts.app')

@section('title', $quote->exists ? 'Editar orçamento '.$quote->code : 'Novo orçamento')

@php
    $oldItems = old('items') ?: ($quote->exists
        ? $quote->items->map(fn ($i) => ['product_id' => $i->product_id, 'description' => $i->product_id ? '' : $i->description, 'quantity' => $i->quantity, 'unit_price' => number_format((float) $i->unit_price, 2, ',', '')])->all()
        : [['product_id' => '', 'description' => '', 'quantity' => 1, 'unit_price' => '']]);
    $initialDiscount = old('discount', $quote->discount > 0 ? number_format((float) $quote->discount, 2, ',', '') : '');
    $manual = old('customer_id', $quote->customer_id) ? false : (bool) old('customer_name', $quote->customer_name);
@endphp

@section('content')
<form method="POST" action="{{ $quote->exists ? route('quotes.update', $quote) : route('quotes.store') }}" x-data="quoteForm()" x-init="init()">
    @csrf @if ($quote->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel mb-3">
                <div class="form-section-head"><span class="stat-icon accent-blue"><x-icon name="user" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Para quem</h2></div></div>
                <div class="panel-body">
                    <div x-show="!manual">
                        <label class="form-label" for="customer_id">Cliente</label>
                        <select name="customer_id" id="customer_id" class="form-select @error('customer_id') is-invalid @enderror" :disabled="manual">
                            <option value="">Escolha o cliente</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}" @selected((string) old('customer_id', $quote->customer_id) === (string) $c->id)>{{ $c->name }}{{ $c->whatsapp ? ' · '.phone_br($c->whatsapp) : '' }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-link btn-sm px-0" @click="manual = true">Não tem cadastro? Escrever nome e WhatsApp</button>
                    </div>
                    <div class="row g-2" x-show="manual" x-cloak>
                        <div class="col-md-7"><x-input name="customer_name" label="Nome" :value="$quote->customer_name" maxlength="120" x-bind:disabled="!manual" class="mb-0" /></div>
                        <div class="col-md-5"><x-input name="customer_phone" label="WhatsApp" type="tel" :value="$quote->customer_phone ? phone_br($quote->customer_phone) : ''" placeholder="(99) 99999-9999" x-bind:disabled="!manual" class="mb-0" /></div>
                        <div class="col-12"><button type="button" class="btn btn-link btn-sm px-0" @click="manual = false">Escolher cliente cadastrado</button></div>
                    </div>
                    @error('customer_name')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="panel mb-3">
                <div class="form-section-head"><span class="stat-icon accent-violet"><x-icon name="box" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Produtos</h2></div>
                    <div class="ms-auto form-section-aside"><button type="button" class="btn btn-cta btn-cta-light btn-cta-sm" @click="addItem()"><span class="btn-cta-icon"><x-icon name="plus" width="14" height="14" /></span>Adicionar item</button></div>
                </div>
                <div class="panel-body">
                    @error('items')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                    <template x-for="(item, index) in items" :key="item.key">
                        <div class="line-item">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <span class="form-label d-block" aria-hidden="true">Produto</span>
                                    <select class="form-select form-select-sm" :aria-label="`Produto do item ${index + 1}`" :name="`items[${index}][product_id]`" x-model="item.product_id" @change="pickProduct(item)">
                                        <option value="">Item avulso (digitar)</option>
                                        <template x-for="p in products" :key="p.id">
                                            <option :value="String(p.id)" x-text="`${p.name} · ${brl(p.price)}${p.stock > 0 ? '' : ' · sem estoque'}`" :selected="String(p.id) === String(item.product_id)"></option>
                                        </template>
                                    </select>
                                </div>
                                <div class="col-md-3" x-show="!item.product_id">
                                    <span class="form-label d-block" aria-hidden="true">Descrição</span>
                                    <input type="text" class="form-control form-control-sm" :aria-label="`Descrição do item ${index + 1}`" :name="`items[${index}][description]`" x-model="item.description" maxlength="255" placeholder="Ex.: película">
                                </div>
                                <div class="col-4 col-md-1">
                                    <span class="form-label d-block" aria-hidden="true">Qtd.</span>
                                    <input type="number" min="1" class="form-control form-control-sm" :aria-label="`Quantidade do item ${index + 1}`" :name="`items[${index}][quantity]`" x-model.number="item.quantity">
                                </div>
                                <div class="col-8 col-md-2">
                                    <span class="form-label d-block" aria-hidden="true">Preço un.</span>
                                    <input type="text" inputmode="decimal" class="form-control form-control-sm" :aria-label="`Preço do item ${index + 1}`" :name="`items[${index}][unit_price]`" x-model="item.unit_price" placeholder="0,00">
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="icon-btn icon-btn-danger line-item-remove" @click="items.splice(index, 1)" x-show="items.length > 1" :aria-label="`Remover item ${index + 1}`"><x-icon name="trash" width="16" height="16" /></button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="panel">
                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-4"><x-input name="valid_until" type="date" label="Vale até" :value="optional($quote->valid_until)->toDateString()" required /></div>
                        <div class="col-md-4"><x-input name="discount" label="Desconto" inputmode="decimal" placeholder="0,00" x-model="discount" /></div>
                    </div>
                    <x-textarea name="notes" label="Observação para o cliente" rows="2" :value="$quote->notes" placeholder="Ex.: entrega grátis no centro; parcela em até 3x." />
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="panel position-sticky" style="top: 80px;">
                <div class="panel-body">
                    <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span class="num" x-text="brl(subtotal())"></span></div>
                    <div class="d-flex justify-content-between mb-1"><span>Desconto</span><span class="num" x-text="'− ' + brl(toNumber(discount))"></span></div>
                    <div class="summary-total"><span>Total</span><span class="num" x-text="brl(total())"></span></div>
                </div>
                <div class="summary-actions">
                    <button type="submit" class="btn btn-cta w-100 justify-content-start" :disabled="total() <= 0"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Salvar orçamento</button>
                    <a href="{{ $quote->exists ? route('quotes.show', $quote) : route('quotes.index') }}" class="btn btn-light w-100">Cancelar</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
function quoteForm() {
    return {
        products: @json($products),
        items: @json(array_values($oldItems)).map((item, i) => ({ key: i + 1, product_id: item.product_id ? String(item.product_id) : '', description: item.description || '', quantity: Number(item.quantity) || 1, unit_price: item.unit_price ?? '' })),
        discount: @json($initialDiscount),
        manual: @json($manual),
        nextKey: 100,
        init() { this.items.forEach(item => { if (item.product_id && item.unit_price === '') this.pickProduct(item); }); },
        brl(v) { return window.brl(v); },
        toNumber(v) { return window.parseMoney(v); },
        product(id) { return this.products.find(p => String(p.id) === String(id)); },
        pickProduct(item) { const p = this.product(item.product_id); if (p) { item.unit_price = (p.price || 0).toFixed(2).replace('.', ','); item.description = ''; } },
        subtotal() { return this.items.reduce((s, i) => s + this.toNumber(i.unit_price) * (Number(i.quantity) || 0), 0); },
        total() { return Math.max(0, this.subtotal() - this.toNumber(this.discount)); },
        addItem() { this.items.push({ key: this.nextKey++, product_id: '', description: '', quantity: 1, unit_price: '' }); },
    };
}
</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
@endpush
