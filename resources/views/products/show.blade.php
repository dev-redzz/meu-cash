@extends('layouts.app')

@section('title', $product->fullName())

@section('subtitle')
    <a href="{{ route('products.index') }}" class="back-link"><x-icon name="arrow-left" width="15" height="15" /> Produtos</a>
@endsection

@section('actions')
    @if (in_array($product->status->value, ['disponivel', 'reservado']) && $product->quantity > 0)
        <a href="{{ route('sales.create', ['product_id' => $product->id]) }}" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="cart" width="16" height="16" /></span>Vender</a>
    @endif
    @if ($product->quantity > 0)
        <button type="button" class="btn btn-cta btn-cta-light btn-cta-warn" data-bs-toggle="modal" data-bs-target="#lossModal"><span class="btn-cta-icon"><x-icon name="minus" width="16" height="16" /></span>Registrar perda</button>
    @endif
    <button type="button" class="btn btn-cta btn-cta-light" data-bs-toggle="modal" data-bs-target="#restockModal"><span class="btn-cta-icon"><x-icon name="box" width="16" height="16" /></span>Repor estoque</button>
    <a href="{{ route('labels.index', ['ids' => $product->isVariant() ? $grade->pluck('id')->join(',') : $product->id]) }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="barcode" width="16" height="16" /></span>Etiquetas</a>
    <a href="{{ route('products.edit', $product) }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="pencil" width="16" height="16" /></span>Editar</a>
    @can('admin')
        <form method="POST" action="{{ route('products.destroy', $product) }}" data-confirm="Excluir este produto e suas despesas?">
            @csrf @method('DELETE')
            <button class="btn btn-cta btn-cta-light btn-cta-warn"><span class="btn-cta-icon"><x-icon name="trash" width="16" height="16" /></span>Excluir</button>
        </form>
    @endcan
@endsection

@php
    $photos = $product->displayPhotoUrls();
    $profit = $product->expectedProfit();
    $margin = $product->totalInvested() > 0 ? $profit / $product->totalInvested() * 100 : null;
    $sold = max(0, $product->initial_quantity - $product->quantity);
    $soldPct = $product->initial_quantity > 0 ? round($sold / $product->initial_quantity * 100) : 0;
    $expenseOpen = $errors->hasAny(['description', 'amount', 'date', 'category']);
@endphp

@section('content')
<section class="panel product-hero mb-3">
    <div class="product-gallery" data-gallery>
        @if ($photos)
            <div class="product-gallery-main">
                @foreach ($photos as $i => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener" data-gallery-item @if ($i) hidden @endif>
                        <img src="{{ $url }}" alt="Foto {{ $i + 1 }} de {{ $product->name }}" onerror="this.classList.add('img-missing')">
                    </a>
                @endforeach
            </div>
            @if (count($photos) > 1)
                <div class="product-gallery-thumbs">
                    @foreach ($photos as $i => $url)
                        <button type="button" data-gallery-thumb="{{ $i }}" @class(['active' => $i === 0]) aria-label="Ver foto {{ $i + 1 }}">
                            <img src="{{ $url }}" alt="" onerror="this.classList.add('img-missing')">
                        </button>
                    @endforeach
                </div>
            @endif
        @else
            <a href="{{ route('products.edit', $product) }}" class="product-gallery-empty">
                <x-icon name="image" width="30" height="30" />
                <span>Adicionar fotos</span>
            </a>
        @endif
    </div>

    <div class="product-info">
        <div class="product-info-top">
            <span class="product-card-meta">{{ $product->category?->name ?? 'Sem categoria' }}@if ($product->brand) · {{ $product->brand }}@endif</span>
            <x-status :value="$product->status" />
        </div>
        <div class="product-info-price">
            <span>{{ money($product->sale_price) }}</span>
            @if ($product->initial_quantity > 1)<small>por unidade</small>@endif
        </div>

        <div @class(['stock-meter', 'is-low' => $product->isLowStock()])>
            <div class="d-flex justify-content-between small mb-1">
                <span>
                    <strong>{{ $product->quantity }}</strong> em estoque
                    @if ($product->min_stock !== null)
                        <span class="text-muted-2">· mínimo {{ $product->min_stock }}</span>
                    @endif
                    @if ($product->isLowStock())
                        <span class="pill pill-warning ms-1">Repor</span>
                    @endif
                </span>
                <span class="text-muted-2">{{ $sold }} de {{ $product->initial_quantity }} vendidas</span>
            </div>
            <div class="goal-track goal-track-sm"><div class="goal-fill is-good" style="width: {{ $soldPct }}%"></div></div>
        </div>

        <dl class="spec-grid">
            @if ($product->size || $product->color)
                {{-- Com tamanho e cor são 9 quadros: a grade de 3 colunas fecha certinho. --}}
                <div><dt>Tamanho</dt><dd>{{ $product->size ?: '—' }}</dd></div>
                <div><dt>Cor</dt><dd>{{ $product->color ?: '—' }}</dd></div>
                <div><dt>Estoque mínimo</dt><dd>{{ $product->min_stock ?? '—' }}</dd></div>
            @endif
            <div><dt>Marca</dt><dd>{{ $product->brand ?: '—' }}</dd></div>
            <div><dt>Modelo</dt><dd>{{ $product->model ?: '—' }}</dd></div>
            @foreach (\App\Support\ProductFields::values($product->extra) as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
            <div><dt>Código de barras</dt><dd>
                @if ($product->barcode)
                    {{ $product->barcode }}
                @else
                    <form method="POST" action="{{ route('products.barcode', $product) }}" class="d-inline">@csrf<button class="btn btn-sm btn-light py-0">Gerar código</button></form>
                @endif
            </dd></div>
            <div><dt>Data da compra</dt><dd>{{ date_br($product->purchase_date) }}</dd></div>
            <div><dt>Compra por unidade</dt><dd>{{ money($product->purchase_price) }}</dd></div>
            <div><dt>Custo por unidade</dt><dd>{{ money($product->unitCost()) }}</dd></div>
        </dl>

        @if ($product->notes)
            <div class="callout callout-plain mt-3 mb-0">
                <x-icon name="note" width="18" height="18" />
                <div style="white-space: pre-line">{{ $product->notes }}</div>
            </div>
        @endif
    </div>
</section>

@include('products._grade')

@if ($showWaits)
    @include('products._waits')
@endif

@php $i = $insights; @endphp
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><x-stat label="Lucro líquido por unidade" icon="trend-up" accent="green" :value="money($i['net'])" :tone="$i['net'] >= 0 ? 'positive' : 'negative'" :hint="'Venda '.money($product->sale_price).' − custo '.money($i['cost']).' − taxa '.money($i['fee']).' ('.number_format($i['feeRate'], 1, ',', '.').'% média)'" /></div>
    <div class="col-6 col-xl-3">
        @if ($product->quantity <= 0)
            <x-stat label="O estoque dura" icon="clock" accent="amber" value="Esgotado" tone="negative" hint="Sem unidades em estoque" />
        @elseif ($i['days'] === null)
            <x-stat label="O estoque dura" icon="clock" accent="amber" value="—" hint="Sem vendas nos últimos 30 dias" />
        @else
            <x-stat label="O estoque dura" icon="clock" accent="amber" :value="$i['days'] > 365 ? 'Mais de 1 ano' : '≈ '.$i['days'].' '.($i['days'] === 1 ? 'dia' : 'dias')" :tone="$i['days'] <= 14 ? 'negative' : null" :hint="'Vende '.number_format($i['perDay'], 1, ',', '.').' por dia'.($i['days'] <= 60 ? ' · repor até '.$i['restockBy']->format('d/m') : '')" />
        @endif
    </div>
    <div class="col-6 col-xl-3"><x-stat label="Última venda" icon="cart" accent="blue" :value="$i['lastSold'] ? ($i['staleDays'] === 0 ? 'Hoje' : 'Há '.$i['staleDays'].' '.($i['staleDays'] === 1 ? 'dia' : 'dias')) : 'Nunca'" :tone="$i['staleDays'] >= 60 && $product->quantity > 0 ? 'negative' : null" :hint="$i['staleDays'] >= 60 && $product->quantity > 0 ? 'Produto parado: pense numa promoção' : ($i['lastSold'] ? $i['lastSold']->format('d/m/Y') : 'Cadastrado há '.$i['staleDays'].' dias')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Lucro esperado" icon="dollar" accent="violet" :value="money($profit)" :tone="$profit >= 0 ? 'positive' : 'negative'" :hint="'Investido '.money($product->totalInvested()).($margin !== null ? ' · margem '.number_format($margin, 1, ',', '.').'%' : '')" /></div>
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <section class="panel h-100">
            <header class="form-section-head">
                <span class="stat-icon accent-blue"><x-icon name="clock" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Histórico do produto</h2>
                    <p class="form-section-desc">Compras, vendas, trocas, perdas e preço numa linha só.</p>
                </div>
            </header>
            @if ($timeline->isEmpty())
                <x-empty icon="clock" message="Nada aconteceu com este produto ainda." />
            @else
                <ul class="entry-list history-list">
                    @foreach ($timeline as $row)
                        <li @class(['is-'.$row->kind, 'is-canceled' => $row->canceled ?? false])>
                            <span class="history-icon"><x-icon :name="$row->icon" width="15" height="15" /></span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-semibold text-truncate">
                                    @if ($row->url)<a href="{{ $row->url }}" class="text-body">{{ $row->title }}</a>@else{{ $row->title }}@endif
                                    @if ($row->canceled ?? false)<span class="pill pill-danger ms-1">cancelada</span>@endif
                                </div>
                                <div class="small text-muted-2 text-truncate">{{ $row->at?->format('d/m/Y H:i') }}@if ($row->text) · {{ $row->text }}@endif @if ($row->user) · {{ $row->user }}@endif</div>
                            </div>
                            @if ($row->qty !== null)
                                <span @class(['history-qty', 'is-in' => $row->qty > 0, 'is-out' => $row->qty < 0])>{{ $row->qty > 0 ? '+' : '' }}{{ $row->qty }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="col-xl-5 d-flex flex-column gap-3">
        <section class="panel">
            <header class="form-section-head">
                <span class="stat-icon accent-green"><x-icon name="tag" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Histórico de preço</h2>
                    <p class="form-section-desc">Preço de venda ao longo do tempo.</p>
                </div>
            </header>
            @if ($priceHistory)
                @php
                    $prices = array_column($priceHistory, 'price');
                    $pMin = min($prices) * 0.9; $pMax = max($prices) * 1.05; $span = max(0.01, $pMax - $pMin);
                    $n = count($priceHistory); $W = 400; $H = 120;
                    $pts = []; foreach ($priceHistory as $k => $pt) { $x = $n > 1 ? round($k / ($n - 1) * ($W - 20) + 10, 1) : $W / 2; $y = round($H - 10 - ($pt['price'] - $pMin) / $span * ($H - 30), 1); $pts[] = [$x, $y]; }
                    $path = ''; foreach ($pts as $k => [$x, $y]) { $path .= $k === 0 ? "M{$x},{$y}" : 'H'.$x.'V'.$y; }
                @endphp
                <div class="panel-body pt-0">
                    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="price-chart" role="img" aria-label="Preço de venda de {{ money($prices[0]) }} até {{ money(end($prices)) }}">
                        <path d="{{ $path }}" class="price-line" />
                        @foreach ($pts as $k => [$x, $y])
                            <circle cx="{{ $x }}" cy="{{ $y }}" r="4" class="price-dot" />
                            <text x="{{ $x }}" y="{{ $y - 9 }}" text-anchor="{{ $k === 0 ? 'start' : ($k === $n - 1 ? 'end' : 'middle') }}" class="price-label">{{ money($priceHistory[$k]['price']) }}</text>
                        @endforeach
                    </svg>
                    <div class="d-flex justify-content-between small text-muted-2"><span>{{ $priceHistory[0]['date'] }}</span><span>{{ end($priceHistory)['date'] }}</span></div>
                </div>
            @else
                <x-empty icon="tag" message="O preço ainda não mudou. Quando mudar, aparece aqui." />
            @endif
        </section>

        <section class="panel">
            <header class="form-section-head">
                <span class="stat-icon accent-violet"><x-icon name="wrench" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Despesas do produto</h2>
                    <p class="form-section-desc">Peças, manutenção, frete e outros custos.</p>
                </div>
                <button type="button" class="btn btn-cta btn-cta-sm ms-auto" data-bs-toggle="collapse" data-bs-target="#expense-form" aria-expanded="{{ $expenseOpen ? 'true' : 'false' }}" aria-controls="expense-form">
                    <span class="btn-cta-icon"><x-icon name="plus" width="14" height="14" /></span>Nova despesa
                </button>
            </header>

            <div @class(['collapse', 'show' => $expenseOpen]) id="expense-form">
                <form method="POST" action="{{ route('products.expenses.store', $product) }}" class="panel-body inset-form">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="e_desc">Descrição</label>
                            <input type="text" name="description" id="e_desc" value="{{ old('description') }}" class="form-control @error('description') is-invalid @enderror" required maxlength="255" placeholder="Ex.: troca de tela">
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="e_cat">Categoria</label>
                            <select name="category" id="e_cat" class="form-select">
                                @foreach (config('meucash.product_expense_categories') as $key => $label)
                                    <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="e_amount">Valor</label>
                            <input type="text" name="amount" id="e_amount" value="{{ old('amount') }}" class="form-control @error('amount') is-invalid @enderror" inputmode="decimal" required placeholder="0,00">
                            @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="e_date">Data</label>
                            <input type="date" name="date" id="e_date" value="{{ old('date', now()->toDateString()) }}" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="e_notes">Observação <span class="text-muted-2 fw-normal">(opcional)</span></label>
                            <input type="text" name="notes" id="e_notes" value="{{ old('notes') }}" class="form-control" maxlength="2000">
                        </div>
                        <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                            <div class="form-check form-switch mb-0 me-auto">
                                <input type="hidden" name="register_cash" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" name="register_cash" id="register_cash" value="1" checked>
                                <label class="form-check-label" for="register_cash">Lançar como saída no caixa</label>
                            </div>
                            <button type="button" class="btn btn-light" data-bs-toggle="collapse" data-bs-target="#expense-form">Cancelar</button>
                            <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Adicionar despesa</button>
                        </div>
                    </div>
                </form>
            </div>

            @if ($product->expenses->isEmpty())
                <x-empty icon="wrench" message="Nenhuma despesa registrada para este produto." />
            @else
                <ul class="entry-list">
                    @foreach ($product->expenses as $expense)
                        <li>
                            <span class="entry-date"><strong>{{ $expense->date->format('d') }}</strong>{{ $expense->date->translatedFormat('M') }}</span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-semibold text-truncate">{{ $expense->description }}</div>
                                <div class="small text-muted-2 text-truncate">{{ $expense->categoryLabel() }}@if ($expense->notes) · {{ $expense->notes }}@endif</div>
                            </div>
                            <span class="fw-semibold text-negative text-nowrap">− {{ money($expense->amount) }}</span>
                            @can('admin')
                                <form method="POST" action="{{ route('products.expenses.destroy', [$product, $expense]) }}" data-confirm="Remover esta despesa?">
                                    @csrf @method('DELETE')
                                    <button class="icon-btn icon-btn-danger" title="Remover" aria-label="Remover despesa {{ $expense->description }}"><x-icon name="trash" width="15" height="15" /></button>
                                </form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
<div class="modal fade" id="restockModal" tabindex="-1" aria-labelledby="restockTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('products.restock', $product) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <div class="modal-head"><span class="stat-icon accent-green"><x-icon name="box" width="18" height="18" /></span><h5 class="modal-title" id="restockTitle">Repor estoque</h5></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted-2">Some as unidades que chegaram. O custo médio do produto é recalculado sozinho.</p>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="r_qty">Quantidade que chegou</label>
                        <input type="number" name="quantity" id="r_qty" min="1" value="{{ old('quantity', max(1, (int) ($product->min_stock ?? 1))) }}" class="form-control @error('quantity') is-invalid @enderror" required>
                        @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="r_cost">Custo por unidade</label>
                        <input type="text" name="unit_cost" id="r_cost" inputmode="decimal" value="{{ old('unit_cost', number_format((float) $product->purchase_price, 2, ',', '.')) }}" class="form-control @error('unit_cost') is-invalid @enderror" required>
                        @error('unit_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 mt-3">
                        <div class="form-check form-switch">
                            <input type="hidden" name="register_cash" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" name="register_cash" id="r_cash" value="1" checked>
                            <label class="form-check-label" for="r_cash">Lançar a compra como saída no caixa</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Registrar entrada</button>
            </div>
        </form>
    </div>
</div>
<div class="modal fade" id="lossModal" tabindex="-1" aria-labelledby="lossTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('products.loss', $product) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <div class="modal-head"><span class="stat-icon accent-rose"><x-icon name="minus" width="18" height="18" /></span><h5 class="modal-title" id="lossTitle">Registrar perda</h5></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted-2">Produto que quebrou, sumiu ou foi usado na loja sai do estoque com o motivo. O caixa não muda: o custo perdido fica no histórico.</p>
                <div class="row g-2">
                    <div class="col-4">
                        <label class="form-label" for="l_qty">Quantidade</label>
                        <input type="number" name="loss_quantity" id="l_qty" min="1" max="{{ max(1, $product->quantity) }}" value="{{ old('loss_quantity', 1) }}" class="form-control @error('loss_quantity') is-invalid @enderror" required>
                        @error('loss_quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-8">
                        <label class="form-label" for="l_reason">Motivo</label>
                        <select name="loss_reason" id="l_reason" class="form-select" required>
                            @foreach (\App\Models\ProductEvent::REASONS as $key => $label)
                                <option value="{{ $key }}" @selected(old('loss_reason') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="l_note">Observação <span class="text-muted-2 fw-normal">(opcional)</span></label>
                        <input type="text" name="loss_note" id="l_note" maxlength="255" value="{{ old('loss_note') }}" class="form-control" placeholder="Ex.: caixa amassada na entrega">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Registrar perda</button>
            </div>
        </form>
    </div>
</div>
@if ($errors->hasAny(['loss_quantity', 'loss_reason']))
    @push('scripts')
        <script>document.addEventListener('DOMContentLoaded', function () { bootstrap.Modal.getOrCreateInstance(document.getElementById('lossModal')).show(); });</script>
    @endpush
@endif
@if ($errors->hasAny(['quantity', 'unit_cost']))
    @push('scripts')
        <script>document.addEventListener('DOMContentLoaded', function () { bootstrap.Modal.getOrCreateInstance(document.getElementById('restockModal')).show(); });</script>
    @endpush
@endif
@endsection
