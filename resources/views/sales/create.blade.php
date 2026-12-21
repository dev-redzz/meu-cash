@extends('layouts.app')

@section('title', 'Nova venda')

@section('content')
@php
    $oldItems = old('items') ?: $quoteItems;
    $initialDiscount = old('discount', $quote && $quote->discount > 0 ? number_format((float) $quote->discount, 2, ',', '') : '');
    if (! $oldItems) {
        $oldItems = [['product_id' => $selectedProduct, 'description' => '', 'quantity' => 1, 'unit_price' => '']];
    }
@endphp
@if ($quote)
    <div class="alert alert-info d-flex flex-wrap gap-2 align-items-center">
        <x-icon name="receipt" width="18" height="18" />
        <span>Venda do orçamento <a href="{{ route('quotes.show', $quote) }}" class="fw-semibold">{{ $quote->code }}</a>{{ ! $quote->customer_id ? ' de '.$quote->name().' (sem cadastro: escolha ou cadastre o cliente se for parcelar)' : '' }}. Confira e escolha a forma de pagamento.</span>
        @if ($quoteWarnings)<span class="w-100 small text-warning-emphasis">Atenção: {{ implode('; ', $quoteWarnings) }}.</span>@endif
    </div>
@endif
<form method="POST" action="{{ route('sales.store') }}" data-offline-queue="venda" x-data="saleForm()" x-init="init()" @submit="submitting = true">
    @csrf
    @if ($quote)<input type="hidden" name="quote_id" value="{{ $quote->id }}">@endif
    <input type="hidden" name="approval_id" :value="approval && approval.status === 'aprovado' ? approval.id : ''">
    <div class="held-bar" x-show="held.length" x-cloak>
        <span class="held-bar-title"><x-icon name="clock" width="16" height="16" /> Em espera</span>
        <template x-for="(h, i) in held" :key="h.id">
            <span class="held-chip">
                <button type="button" @click="restoreHeld(i)" :title="'Voltar para esta venda'"><strong x-text="h.label"></strong> <span x-text="brl(h.total) + ' · ' + h.time"></span></button>
                <button type="button" class="held-chip-x" @click="dropHeld(i)" :aria-label="'Descartar venda em espera de ' + h.label"><x-icon name="x" width="12" height="12" /></button>
            </span>
        </template>
    </div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel mb-3">
                <div class="form-section-head"><span class="stat-icon accent-blue"><x-icon name="user" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Cliente</h2><p class="form-section-desc">Quem está comprando e quando.</p></div></div>
                <div class="panel-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-8">
                            <label class="form-label" for="customer_id">Cliente</label>
                            <select name="customer_id" id="customer_id" class="form-select @error('customer_id') is-invalid @enderror" x-model="customer">
                                <option value="">Consumidor final (sem cadastro)</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" @selected((string) old('customer_id', $selectedCustomer) === (string) $customer->id)>{{ $customer->name }}{{ $customer->whatsapp ? ' · '.phone_br($customer->whatsapp) : '' }}</option>
                                @endforeach
                            </select>
                            @error('customer_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <a href="{{ route('customers.create', ['redirect' => 'sale']) }}" class="btn btn-cta btn-cta-light w-100 justify-content-start"><span class="btn-cta-icon"><x-icon name="plus" width="16" height="16" /></span>Cadastrar cliente</a>
                        </div>
                        <div class="col-md-4">
                            <x-input name="sale_date" type="date" label="Data da venda" :value="now()->toDateString()" required class="mb-0" />
                        </div>
                        @if (auth()->user()->isAdmin() && $sellers->count() > 1)
                            <div class="col-md-4">
                                <x-select name="user_id" label="Vendedor" :options="$sellers->pluck('name', 'id')" :value="auth()->id()" class="mb-0" />
                            </div>
                        @endif
                    </div>
                    <div class="form-text" x-show="remaining() > 0 && !customer">Para vender parcelado, selecione um cliente cadastrado para poder cobrar as parcelas.</div>
                </div>
            </div>

            <div class="panel mb-3">
                <div class="form-section-head"><span class="stat-icon accent-violet"><x-icon name="box" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Produtos e itens</h2><p class="form-section-desc">Bipe o código ou escolha da lista.</p></div>
                    <div class="ms-auto form-section-aside">
                    <button type="button" class="btn btn-cta btn-cta-light btn-cta-sm" @click="addItem()"><span class="btn-cta-icon"><x-icon name="plus" width="14" height="14" /></span>Adicionar item</button>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="scan-bar mb-3">
                        <label class="form-label" for="barcode_scan">Código de barras</label>
                        <div class="input-group">
                            <input type="text" id="barcode_scan" class="form-control" placeholder="Bipe ou digite o código + Enter" autocomplete="off"
                                x-model="scanCode" @keydown.enter.prevent="scan(scanCode)">
                            <button type="button" class="btn btn-light" x-show="cameraSupported" @click="openCamera()">Câmera</button>
                        </div>
                        <div class="form-text" role="status" aria-live="polite" :class="scanError ? 'text-negative' : 'text-positive'" x-show="scanMessage" x-text="scanMessage"></div>
                        <div class="scan-camera mt-2" x-show="cameraOpen">
                            <video x-ref="video" playsinline muted></video>
                            <button type="button" class="btn btn-sm btn-light mt-2" @click="closeCamera()">Fechar câmera</button>
                        </div>
                    </div>
                    @error('items')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                    <template x-for="(item, index) in items" :key="item.key">
                        <div class="line-item">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <span class="form-label d-block" aria-hidden="true">Produto do estoque</span>
                                    <select class="form-select form-select-sm" :aria-label="`Produto do item ${index + 1}`" :name="`items[${index}][product_id]`" x-model="item.product_id" @change="pickProduct(item)">
                                        <option value="">Item avulso (digitar)</option>
                                        <template x-for="p in products" :key="p.id">
                                            <option :value="String(p.id)" x-text="`${p.name} · ${brl(p.price)} · ${p.stock} em estoque`" :selected="String(p.id) === String(item.product_id)"></option>
                                        </template>
                                    </select>
                                </div>
                                <div class="col-md-3" x-show="!item.product_id">
                                    <span class="form-label d-block" aria-hidden="true">Descrição</span>
                                    <input type="text" class="form-control form-control-sm" :aria-label="`Descrição do item ${index + 1}`" :name="`items[${index}][description]`" x-model="item.description" maxlength="255" placeholder="Ex.: capinha">
                                </div>
                                <div class="col-4 col-md-1">
                                    <span class="form-label d-block" aria-hidden="true">Qtd.</span>
                                    <input type="number" min="1" class="form-control form-control-sm" :aria-label="`Quantidade do item ${index + 1}`" :name="`items[${index}][quantity]`" x-model.number="item.quantity" :max="maxQty(item)">
                                </div>
                                <div class="col-8 col-md-2">
                                    <span class="form-label d-block" aria-hidden="true">Preço un.</span>
                                    <input type="text" inputmode="decimal" class="form-control form-control-sm" :aria-label="`Preço unitário do item ${index + 1}`" :name="`items[${index}][unit_price]`" x-model="item.unit_price" placeholder="0,00">
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="icon-btn icon-btn-danger line-item-remove" @click="removeItem(index)" x-show="items.length > 1" title="Remover item" :aria-label="`Remover item ${index + 1}`"><x-icon name="trash" width="16" height="16" /></button>
                                </div>
                            </div>
                            <div class="line-item-foot" x-show="item.product_id">
                                Subtotal <span x-text="brl(lineTotal(item))"></span> · lucro estimado <span x-text="brl(lineTotal(item) - costOf(item))"></span>
                            </div>
                            @foreach (array_keys(old('items', [])) as $i)
                                @error("items.$i.product_id")<div class="text-danger small" x-show="index === {{ $i }}">{{ $message }}</div>@enderror
                                @error("items.$i.description")<div class="text-danger small" x-show="index === {{ $i }}">{{ $message }}</div>@enderror
                            @endforeach
                        </div>
                    </template>
                </div>
            </div>

            <div class="panel">
                <div class="form-section-head"><span class="stat-icon accent-green"><x-icon name="wallet" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Pagamento</h2><p class="form-section-desc">Forma de pagamento, entrada e parcelas.</p></div></div>
                <div class="panel-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="split_toggle" x-model="split" @change="splitChanged()">
                        <label class="form-check-label fw-semibold" for="split_toggle">Pagar em mais de uma forma</label>
                    </div>
                    <div class="split-box mb-3" x-show="split" x-cloak>
                        <template x-for="(row, i) in splits" :key="row.key">
                            <div class="split-row">
                                <select class="form-select form-select-sm" :name="split ? `splits[${i}][method]` : ''" x-model="row.method" :aria-label="`Forma ${i + 1}`">
                                    @foreach ($receivingMethods as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <input type="text" inputmode="decimal" class="form-control form-control-sm" :name="split ? `splits[${i}][amount]` : ''" x-model="row.amount" placeholder="0,00" :aria-label="`Valor da forma ${i + 1}`">
                                <button type="button" class="icon-btn icon-btn-danger" @click="splits.splice(i, 1)" x-show="splits.length > 2" :aria-label="`Remover forma ${i + 1}`"><x-icon name="trash" width="15" height="15" /></button>
                            </div>
                        </template>
                        <div class="split-foot">
                            <button type="button" class="chip" @click="addSplit()" x-show="splits.length < 6">+ Outra forma</button>
                            <button type="button" class="chip" @click="fillLastSplit()">Completar com o que falta</button>
                            <span class="ms-auto">Falta <strong :class="splitMissing() > 0.004 ? 'text-negative' : 'text-positive'" x-text="brl(Math.max(0, splitMissing()))"></strong>
                                <span x-show="splitMissing() > 0.004 && customer" class="small text-muted-2">(vira parcela)</span></span>
                        </div>
                    </div>
                    <div class="row gx-3">
                        <div class="col-md-4" x-show="!split">
                            <label class="form-label" for="payment_method">Forma de pagamento</label>
                            <select name="payment_method" id="payment_method" class="form-select" x-model="method" @change="methodChanged()">
                                @foreach ($methods as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <x-input name="discount" label="Desconto" inputmode="decimal" placeholder="0,00" x-model="discount" />
                        </div>
                        <div class="col-md-4" x-show="usesCredit()">
                            <label class="form-label" for="card_installments">Parcelas no cartão</label>
                            <select name="card_installments" id="card_installments" class="form-select" x-model.number="cardInstallments">
                                @foreach (range(1, 12) as $n)
                                    <option value="{{ $n }}">{{ $n === 1 ? 'À vista' : $n.'x' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4" x-show="!split">
                            <label class="form-label" for="down_payment">Valor pago agora (entrada)</label>
                            <input type="text" name="down_payment" id="down_payment" inputmode="decimal" class="form-control @error('down_payment') is-invalid @enderror" x-model="down" placeholder="0,00">
                            @error('down_payment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="quick-chips">
                                <button type="button" class="chip" @click="down = format(total())">Recebi o total</button>
                                <button type="button" class="chip" @click="down = '0,00'">Nada agora</button>
                            </div>
                        </div>
                        <div class="col-md-4" x-show="toNumber(down) > 0 && method === 'parcelado'">
                            <label class="form-label" for="down_payment_method">Entrada recebida em</label>
                            <select name="down_payment_method" id="down_payment_method" class="form-select">
                                @foreach ($receivingMethods as $value => $label)
                                    <option value="{{ $value }}" @selected($value === 'pix')>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="installments-box" x-show="remaining() > 0">
                        <div class="installments-box-title"><x-icon name="calendar" width="16" height="16" /> Restante de <strong x-text="brl(remaining())"></strong> em parcelas</div>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label" for="installments_count">Parcelas</label>
                                <input type="number" min="1" max="60" name="installments_count" id="installments_count" class="form-control" x-model.number="count">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="first_due_date">1º vencimento</label>
                                <input type="date" name="first_due_date" id="first_due_date" class="form-control @error('first_due_date') is-invalid @enderror" x-model="firstDue">
                                @error('first_due_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <label class="form-label" for="interval_days">Intervalo</label>
                                <select name="interval_days" id="interval_days" class="form-select" x-model="interval">
                                    <option value="0">Mensal (mesmo dia)</option>
                                    <option value="7">Semanal</option>
                                    <option value="15">Quinzenal</option>
                                    <option value="30">A cada 30 dias</option>
                                </select>
                            </div>
                        </div>
                        <div class="installments-box-foot" x-text="`${count}x de ${brl(remaining() / Math.max(1, count || 1))}`"></div>
                    </div>

                    @if ($followupDays > 0)
                        <div class="form-check form-switch mt-3" x-show="customer">
                            <input type="hidden" name="followup" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" name="followup" id="followup" value="1" checked>
                            <label class="form-check-label" for="followup">Pós-venda: lembrar de mandar mensagem em {{ $followupDays }} {{ $followupDays === 1 ? 'dia' : 'dias' }} perguntando se deu tudo certo</label>
                        </div>
                    @endif
                    <div class="mt-3"><x-textarea name="notes" label="Observações" rows="2" :value="$quote?->notes" /></div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
          <div class="sale-side">
            <div class="panel">
                <div class="form-section-head"><span class="stat-icon accent-amber"><x-icon name="receipt" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Resumo</h2></div></div>
                <div class="panel-body">
                    <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span class="num" x-text="brl(subtotal())"></span></div>
                    <div class="d-flex justify-content-between mb-1"><span>Desconto</span><span class="num" x-text="'− ' + brl(toNumber(discount))"></span></div>
                    <div class="summary-total"><span>Total</span><span class="num" x-text="brl(total())"></span></div>
                    <div class="d-flex justify-content-between mt-2"><span>Recebido agora</span><span class="num text-positive" x-text="brl(Math.min(toNumber(down), total()))"></span></div>
                    <div class="d-flex justify-content-between"><span>A receber</span><span class="num text-negative" x-text="brl(remaining())"></span></div>
                    <div class="d-flex justify-content-between small text-muted-2 mt-2"><span>Lucro estimado</span><span class="num" x-text="brl(total() - totalCost())"></span></div>
                </div>
                <div class="discount-alert" x-show="needsApproval()" x-cloak>
                    <div class="fw-bold" x-text="`Desconto de ${discountPct().toLocaleString('pt-BR', { maximumFractionDigits: 1 })}% passa do limite (${maxDiscount}%)`"></div>
                    <template x-if="!approval">
                        <div>
                            <div class="small mb-2">O dono recebe o pedido no celular e aprova na hora.</div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-warning" @click="askApproval()" :disabled="asking">Pedir aprovação</button>
                                <button type="button" class="btn btn-sm btn-light" @click="useMaxDiscount()" x-text="`Usar ${maxDiscount}%`"></button>
                            </div>
                        </div>
                    </template>
                    <template x-if="approval && approval.status === 'pendente'"><div class="small">Esperando o dono responder…</div></template>
                    <template x-if="approval && approval.status === 'aprovado'"><div class="small text-positive fw-semibold" x-text="`Aprovado${approval.by ? ' por ' + approval.by : ''}. Pode confirmar.`"></div></template>
                    <template x-if="approval && approval.status === 'recusado'"><div class="small fw-semibold">Recusado. Ajuste o desconto. <button type="button" class="btn btn-link btn-sm p-0" @click="approval = null">Pedir de novo</button></div></template>
                </div>
                <div class="summary-actions">
                    <button type="submit" class="btn btn-cta w-100 justify-content-start" :disabled="submitting || total() <= 0 || blockedByDiscount()"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Confirmar venda</button>
                    <button type="button" class="btn btn-light w-100" @click="hold()" :disabled="subtotal() <= 0"><x-icon name="clock" width="15" height="15" /> Deixar em espera</button>
                    <a href="{{ route('sales.index') }}" class="btn btn-light w-100">Cancelar</a>
                </div>
            </div>

            <div class="panel mt-3" x-show="total() > 0">
                <div class="panel-header"><h2 class="panel-title">Quanto sobra desta venda</h2></div>
                <div class="list-row"><span>Total</span><span class="num" x-text="brl(total())"></span></div>
                <div class="list-row"><span>Custo dos produtos</span><span class="num" x-text="'− ' + brl(totalCost())"></span></div>
                <div class="list-row"><span x-text="`Taxa do cartão${feeLabel()}`"></span><span class="num" x-text="'− ' + brl(cardFee())"></span></div>
                <div class="list-row"><span x-text="`Comissão${sellerRate() ? ' (' + sellerRate().toLocaleString('pt-BR') + '%)' : ''}`"></span><span class="num" x-text="'− ' + brl(commission())"></span></div>
                <div class="list-row fw-bold"><span>Sobra para a loja</span><span class="num" :class="leftover() >= 0 ? 'text-positive' : 'text-negative'" x-text="brl(leftover())"></span></div>
            </div>

            <div class="panel mt-3" x-show="total() > 0">
                <div class="panel-header"><h2 class="panel-title">Simular cartão</h2><span class="small text-muted-2" x-text="brl(total())"></span></div>
                <template x-for="row in simulate()" :key="row.label">
                    <div class="list-row sim-row">
                        <span><span class="fw-semibold" x-text="row.label"></span><small x-show="row.n > 1" x-text="`${row.n}x de ${brl(total() / row.n)}`"></small></span>
                        <span class="text-end"><strong class="num" x-text="brl(total() - row.fee)"></strong><small x-text="'taxa ' + brl(row.fee)"></small></span>
                    </div>
                </template>
                <div class="panel-body pt-2 small text-muted-2">Valor que cai na conta. @can('admin')<a href="{{ route('settings.edit') }}#taxas">Ajustar taxas</a>@endcan</div>
            </div>
          </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
function saleForm() {
    return {
        products: @json($products),
        items: @json(array_values($oldItems)).map((item, i) => ({
            key: i + 1,
            product_id: item.product_id ? String(item.product_id) : '',
            description: item.description || '',
            quantity: Number(item.quantity) || 1,
            unit_price: item.unit_price ?? '',
        })),
        customer: @json((string) old('customer_id', $selectedCustomer ?? '')),
        method: @json(old('payment_method', 'pix')),
        discount: @json($initialDiscount),
        down: @json(old('down_payment', '')),
        count: Number(@json(old('installments_count', 1))) || 1,
        firstDue: @json(old('first_due_date', now()->addMonthNoOverflow()->toDateString())),
        interval: @json((string) old('interval_days', '0')),
        submitting: false,
        nextKey: 100,
        fees: @json($fees),
        sellers: @json($sellers->map(fn ($u) => ['id' => $u->id, 'rate' => (float) $u->commission_rate])),
        me: {{ auth()->id() }},
        isAdmin: @json(auth()->user()->isAdmin()),
        maxDiscount: {{ $maxDiscount }},
        split: @json(count(old('splits', [])) >= 2),
        splits: (@json(array_values(old('splits', []))).length ? @json(array_values(old('splits', []))) : [{ method: 'dinheiro', amount: '' }, { method: 'pix', amount: '' }]).map((r, i) => ({ key: i + 1, method: r.method, amount: r.amount })),
        cardInstallments: Number(@json(old('card_installments', 1))) || 1,
        approval: null,
        asking: false,
        sellerId: {{ auth()->id() }},
        held: [],
        heldKey: 'mc-espera-{{ tenant_id() }}-{{ auth()->id() }}',
        init() {
            const sellerSel = document.getElementById('user_id');
            if (sellerSel) { this.sellerId = Number(sellerSel.value); sellerSel.addEventListener('change', () => { this.sellerId = Number(sellerSel.value); }); }
            try { this.held = JSON.parse(localStorage.getItem(this.heldKey) || '[]') || []; } catch (e) { this.held = []; }
            this.$watch('splits', () => { if (this.split) this.down = this.format(this.splitSum()); }, { deep: true });
            this.items.forEach(item => { if (item.product_id && item.unit_price === '') this.pickProduct(item); });
            if (this.down === '' || this.down === null) this.down = this.method === 'parcelado' ? '0,00' : this.format(this.total());
            this.$watch('items', () => this.syncDown(), { deep: true });
            this.$watch('discount', () => this.syncDown());
        },
        brl(v) { return window.brl(v); },
        toNumber(v) { return window.parseMoney(v); },
        format(v) { return (Number(v) || 0).toFixed(2).replace('.', ','); },
        product(id) { return this.products.find(p => String(p.id) === String(id)); },
        pickProduct(item) {
            const p = this.product(item.product_id);
            if (p) { item.unit_price = this.format(p.price); item.description = ''; item.quantity = Math.min(item.quantity || 1, p.stock); }
        },
        maxQty(item) { const p = this.product(item.product_id); return p ? p.stock : 10000; },
        lineTotal(item) { return this.toNumber(item.unit_price) * (Number(item.quantity) || 0); },
        costOf(item) { const p = this.product(item.product_id); return p ? p.cost * (Number(item.quantity) || 0) : 0; },
        subtotal() { return this.items.reduce((sum, item) => sum + this.lineTotal(item), 0); },
        totalCost() { return this.items.reduce((sum, item) => sum + this.costOf(item), 0); },
        total() { return Math.max(0, this.subtotal() - this.toNumber(this.discount)); },
        remaining() { return Math.max(0, Math.round((this.total() - this.toNumber(this.down)) * 100) / 100); },
        scanCode: '',
        scanMessage: '',
        scanError: false,
        cameraOpen: false,
        cameraSupported: 'BarcodeDetector' in window && !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia),
        stream: null,
        scan(code) {
            code = String(code || '').trim();
            if (!code) return;
            const p = this.products.find(x => x.barcode && x.barcode === code) || this.products.find(x => (x.codes || []).includes(code.replace(/\s+/g, '')));
            this.scanCode = '';
            if (!p) { this.scanError = true; this.scanMessage = `Nenhum produto disponível com o código ${code}.`; return; }
            let item = this.items.find(i => String(i.product_id) === String(p.id));
            if (item) {
                if (item.quantity >= p.stock) { this.scanError = true; this.scanMessage = `${p.name}: só há ${p.stock} em estoque.`; return; }
                item.quantity++;
            } else {
                item = this.items.find(i => !i.product_id && !i.description && !i.unit_price);
                if (!item) { this.addItem(); item = this.items[this.items.length - 1]; }
                item.product_id = String(p.id);
                item.quantity = 1;
                this.pickProduct(item);
            }
            this.scanError = false;
            this.scanMessage = `${p.name} adicionado (${item.quantity} un.).`;
        },
        async openCamera() {
            try {
                const detector = new BarcodeDetector();
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                this.cameraOpen = true;
                const video = this.$refs.video;
                video.srcObject = this.stream;
                await video.play();
                let last = '';
                const loop = async () => {
                    if (!this.cameraOpen) return;
                    try {
                        const codes = await detector.detect(video);
                        if (codes.length && codes[0].rawValue !== last) {
                            last = codes[0].rawValue;
                            this.scan(last);
                            setTimeout(() => { last = ''; }, 1500);
                        }
                    } catch (e) {}
                    requestAnimationFrame(loop);
                };
                loop();
            } catch (e) {
                this.scanError = true;
                this.scanMessage = 'Não foi possível abrir a câmera. Verifique a permissão do navegador.';
                this.closeCamera();
            }
        },
        closeCamera() {
            this.cameraOpen = false;
            if (this.stream) { this.stream.getTracks().forEach(t => t.stop()); this.stream = null; }
        },
        addItem() { this.items.push({ key: this.nextKey++, product_id: '', description: '', quantity: 1, unit_price: '' }); },
        removeItem(i) { this.items.splice(i, 1); },
        // Várias formas de pagamento
        splitSum() { return this.splits.reduce((s, r) => s + this.toNumber(r.amount), 0); },
        splitMissing() { return Math.round((this.total() - this.splitSum()) * 100) / 100; },
        addSplit() { this.splits.push({ key: this.nextKey++, method: 'credito', amount: '' }); },
        fillLastSplit() { const last = this.splits[this.splits.length - 1]; last.amount = this.format(Math.max(0, this.toNumber(last.amount) + this.splitMissing())); },
        splitChanged() {
            if (this.split) { if (!this.splitSum()) { this.splits[0].amount = this.format(this.total()); } this.down = this.format(this.splitSum()); }
            else { this.syncDown(); }
        },
        usesCredit() { return this.split ? this.splits.some(r => r.method === 'credito' && this.toNumber(r.amount) > 0) : this.method === 'credito'; },
        // Taxa da maquininha e o que sobra
        rate(method, n) {
            if (method === 'debito') return this.fees.debit;
            if (method === 'credito') return this.fees.credit + Math.max(0, (n || 1) - 1) * this.fees.perInstallment;
            return 0;
        },
        cardFee() {
            if (this.split) return this.splits.reduce((s, r) => s + this.toNumber(r.amount) * this.rate(r.method, this.cardInstallments) / 100, 0);
            return Math.min(this.toNumber(this.down), this.total()) * this.rate(this.method, this.cardInstallments) / 100;
        },
        feeLabel() {
            const methods = this.split ? this.splits.filter(r => this.toNumber(r.amount) > 0).map(r => r.method) : [this.method];
            if (methods.includes('credito')) return this.cardInstallments > 1 ? ` (crédito ${this.cardInstallments}x)` : ' (crédito)';
            if (methods.includes('debito')) return ' (débito)';
            return '';
        },
        sellerRate() {
            const s = this.sellers.find(x => x.id === Number(this.sellerId));
            return s ? s.rate : 0;
        },
        commission() { return this.total() * this.sellerRate() / 100; },
        leftover() { return this.total() - this.totalCost() - this.cardFee() - this.commission(); },
        simulate() {
            const rows = [{ label: 'Débito', n: 1, rate: this.fees.debit }];
            [1, 2, 3, 6, 10, 12].forEach(n => rows.push({ label: n === 1 ? 'Crédito à vista' : `Crédito ${n}x`, n, rate: this.rate('credito', n) }));
            return rows.map(r => ({ ...r, fee: this.total() * r.rate / 100 }));
        },
        // Desconto com aprovação
        discountPct() { return this.subtotal() > 0 ? this.toNumber(this.discount) / this.subtotal() * 100 : 0; },
        needsApproval() { return !this.isAdmin && this.discountPct() > this.maxDiscount + 0.01; },
        blockedByDiscount() { return this.needsApproval() && !(this.approval && this.approval.status === 'aprovado' && this.approval.percent + 0.01 >= this.discountPct()); },
        useMaxDiscount() { this.discount = this.format(Math.floor(this.subtotal() * this.maxDiscount) / 100); },
        async askApproval() {
            this.asking = true;
            try {
                const sel = document.getElementById('customer_id');
                const res = await fetch(@json(route('approvals.discount')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ percent: Math.round(this.discountPct() * 10) / 10, amount: this.toNumber(this.discount), total: this.total(), customer: sel && sel.value ? sel.options[sel.selectedIndex].text.split(' · ')[0] : null }),
                });
                const data = await res.json();
                this.approval = { id: data.id, status: data.status, percent: Math.round(this.discountPct() * 10) / 10 };
                this.poll();
            } catch (e) { alert('Não foi possível enviar o pedido. Tente de novo.'); }
            this.asking = false;
        },
        poll() {
            if (!this.approval || this.approval.status !== 'pendente') return;
            setTimeout(async () => {
                try {
                    const res = await fetch(@json(url('/aprovacoes')) + '/' + this.approval.id + '/status', { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    this.approval = { ...this.approval, status: data.status, by: data.by };
                } catch (e) {}
                this.poll();
            }, 4000);
        },
        // Venda em espera (fica neste aparelho)
        hold() {
            const sel = document.getElementById('customer_id');
            const label = sel && sel.value ? sel.options[sel.selectedIndex].text.split(' · ')[0] : 'Cliente sem cadastro';
            const notes = document.getElementById('notes');
            this.held.push({
                id: Date.now(), label, total: this.total(), time: new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }),
                state: { items: this.items.map(i => ({ product_id: i.product_id, description: i.description, quantity: i.quantity, unit_price: i.unit_price })), customer: this.customer, method: this.method, discount: this.discount, notes: notes ? notes.value : '' },
            });
            this.saveHeld();
            this.items = [{ key: this.nextKey++, product_id: '', description: '', quantity: 1, unit_price: '' }];
            this.customer = ''; this.discount = ''; this.approval = null; this.split = false;
            if (notes) notes.value = '';
            this.$nextTick(() => { this.syncDown(); const s = document.getElementById('barcode_scan'); if (s) s.focus(); });
        },
        restoreHeld(i) {
            const h = this.held[i];
            if (this.subtotal() > 0 && !confirm('A venda atual vai para a espera. Continuar?')) return;
            if (this.subtotal() > 0) { this.held.splice(i, 1); this.hold(); } else { this.held.splice(i, 1); }
            const st = h.state;
            this.items = st.items.map(it => ({ key: this.nextKey++, ...it }));
            this.customer = st.customer; this.method = st.method; this.discount = st.discount;
            const notes = document.getElementById('notes'); if (notes) notes.value = st.notes || '';
            this.saveHeld();
            this.$nextTick(() => this.syncDown());
        },
        dropHeld(i) { if (confirm('Descartar esta venda em espera?')) { this.held.splice(i, 1); this.saveHeld(); } },
        saveHeld() { try { localStorage.setItem(this.heldKey, JSON.stringify(this.held)); } catch (e) {} },
        methodChanged() { this.down = this.method === 'parcelado' ? '0,00' : this.format(this.total()); },
        syncDown() { if (this.split) { this.down = this.format(this.splitSum()); return; } if (this.method !== 'parcelado') this.down = this.format(this.total()); },
    };
}
</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
@endpush
