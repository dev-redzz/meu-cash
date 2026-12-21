@extends('layouts.app')

@section('title', $product->exists ? 'Editar produto' : 'Novo produto')

@section('subtitle', $product->exists ? 'Atualize os dados, fotos e valores do produto.' : 'Cadastre o produto com os valores de compra e venda para acompanhar o lucro.')

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="form-page">
    @csrf
    @if ($product->exists) @method('PUT') @endif
    <div class="form-grid has-aside">
        <div class="form-main">
            <x-form-section title="Dados do produto" icon="box" description="Nome, categoria e identificação do item.">
                <div class="row gx-3">
                    <div class="col-md-8"><x-input name="name" label="Nome" :value="$product->name" required maxlength="255" placeholder="Ex.: iPhone 13 128GB" autofocus /></div>
                    <div class="col-md-4">
                        <x-select name="category_id" label="Categoria" :options="$categories->pluck('name', 'id')" :value="$product->category_id" placeholder="Sem categoria" />
                    </div>
                    <div class="col-md-4"><x-input name="brand" label="Marca" :value="$product->brand" maxlength="100" list="brands" placeholder="Ex.: Apple" /></div>
                    <div class="col-md-4"><x-input name="model" label="Modelo" :value="$product->model" maxlength="100" placeholder="Ex.: A2633" /></div>
                    <div class="col-md-4" data-no-grade><x-input name="barcode" label="Código de barras" :value="$product->barcode" maxlength="50" placeholder="Bipe ou digite" :help="\App\Models\Setting::get('barcode_auto') === '1' && ! $product->barcode ? 'Deixe em branco para gerar o código da loja.' : null" /></div>
                    @foreach (\App\Support\ProductFields::all() as $key => $label)
                        <div class="col-md-4"><x-input name="extra[{{ $key }}]" id="extra-{{ $key }}" :label="$label" :value="old('extra.'.$key, $product->extra[$key] ?? '')" maxlength="80" /></div>
                    @endforeach
                    @if ($product->exists)
                        <div class="col-6 col-md-4"><x-input name="size" label="Tamanho" :value="$product->size" maxlength="20" list="size-suggestions" placeholder="Ex.: M" /></div>
                        <div class="col-6 col-md-4"><x-input name="color" label="Cor" :value="$product->color" maxlength="30" list="color-suggestions" placeholder="Ex.: Azul" /></div>
                    @endif
                </div>
                @if ($product->exists && $product->isVariant())
                    @php $siblings = $product->siblings()->count(); @endphp
                    <div class="form-check form-switch mt-1">
                        <input type="hidden" name="apply_to_grade" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="apply_to_grade" id="apply_to_grade" value="1" @checked(old('apply_to_grade', '1') == '1')>
                        <label class="form-check-label" for="apply_to_grade">Aplicar nome, preços, categoria, descrição e dados fiscais aos outros {{ $siblings }} {{ $siblings === 1 ? 'item' : 'itens' }} da grade</label>
                    </div>
                @endif
            </x-form-section>

            @unless ($product->exists)
                @php
                    $oldGrade = collect(old('grade', []))->filter(fn ($r) => is_array($r))->values();
                    $gradeOn = old('has_grade') == '1';
                @endphp
                <x-form-section title="Tamanhos e cores" icon="layers" accent="rose" description="Para roupa, calçado e tudo o que tem grade: cada tamanho e cor ganha estoque, código e etiqueta próprios.">
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="has_grade" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="has_grade" id="has_grade" value="1" @checked($gradeOn) aria-controls="grade-builder">
                        <label class="form-check-label" for="has_grade">Este produto tem tamanhos ou cores</label>
                    </div>
                    <div id="grade-builder" class="grade-builder" @unless ($gradeOn) hidden @endunless data-old='@json($oldGrade)'>
                        <div class="row gx-3">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="grade_sizes">Tamanhos</label>
                                <input type="text" id="grade_sizes" class="form-control" placeholder="Ex.: P, M, G, GG" aria-describedby="grade_sizes_help" autocomplete="off">
                                <div class="grade-presets" role="group" aria-label="Tamanhos prontos">
                                    <button type="button" class="chip-btn" data-grade-preset="P, M, G, GG">P M G GG</button>
                                    <button type="button" class="chip-btn" data-grade-preset="PP, P, M, G, GG, XG">PP ao XG</button>
                                    <button type="button" class="chip-btn" data-grade-preset="36, 38, 40, 42, 44">36 ao 44</button>
                                    <button type="button" class="chip-btn" data-grade-preset="34, 35, 36, 37, 38, 39">Calçado 34–39</button>
                                    <button type="button" class="chip-btn" data-grade-preset="Único">Único</button>
                                </div>
                                <div class="form-text" id="grade_sizes_help">Separe por vírgula.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="grade_colors">Cores <span class="text-muted-2 fw-normal">(opcional)</span></label>
                                <input type="text" id="grade_colors" class="form-control" placeholder="Ex.: Preto, Branco, Azul" autocomplete="off">
                                <div class="form-text">Deixe vazio se o produto tem uma cor só.</div>
                            </div>
                        </div>
                        <div class="grade-wrap">
                            <table class="grade-table is-input" data-grade-table>
                                <caption class="visually-hidden">Quantidade em estoque de cada tamanho e cor</caption>
                            </table>
                        </div>
                        <p class="grade-summary" data-grade-summary aria-live="polite"></p>
                        @error('grade')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div data-grade-inputs></div>
                    </div>
                </x-form-section>
            @endunless

            <x-form-section title="Estoque" icon="layers" accent="violet" description="Situação e quantidade disponível para venda.">
                <div class="row gx-3">
                    <div class="col-md-6 col-xl-3"><x-input name="purchase_date" type="date" label="Data da compra" :value="$product->purchase_date?->toDateString()" /></div>
                    <div class="col-md-6 col-xl-3"><x-select name="status" label="Status" :options="\App\Enums\ProductStatus::options()" :value="$product->status" required /></div>
                    <div class="col-6 col-xl-3" data-no-grade><x-input name="quantity" type="number" min="0" label="Quantidade" :value="$product->quantity ?? 1" required /></div>
                    <div class="col-6 col-xl-3"><x-input name="min_stock" type="number" min="0" label="Estoque mínimo" :value="$product->min_stock" placeholder="Ex.: 3" help="Avisamos quando chegar nisso." /></div>
                    <div class="col-12"><x-textarea name="notes" label="Observações internas" :value="$product->notes" rows="3" placeholder="Estado, saúde da bateria, IMEI, detalhes..." help="Só a sua equipe vê." /></div>
                </div>
            </x-form-section>

            <x-form-section title="Dados fiscais" icon="receipt" accent="amber" description="Usados na nota fiscal (NFC-e). O NCM é obrigatório para emitir; os outros campos podem ficar no padrão. Na dúvida, pergunte ao seu contador.">
                <div class="row gx-3">
                    <div class="col-sm-6 col-xl-3"><x-input name="ncm" label="NCM" :value="$product->ncm" maxlength="10" inputmode="numeric" placeholder="Ex.: 85171300" help="Classificação do produto." /></div>
                    <div class="col-sm-6 col-xl-3"><x-input name="cfop" label="CFOP" :value="$product->cfop" maxlength="4" inputmode="numeric" placeholder="Padrão da loja" /></div>
                    <div class="col-sm-6 col-xl-3"><x-input name="cest" label="CEST" :value="$product->cest" maxlength="9" inputmode="numeric" placeholder="Se tiver" /></div>
                    <div class="col-sm-6 col-xl-3"><x-input name="unit" label="Unidade" :value="$product->unit ?? 'UN'" maxlength="6" placeholder="UN" /></div>
                    <div class="col-md-6"><x-select name="csosn" label="Situação do ICMS (CSOSN)" :options="\App\Services\Fiscal\InvoiceService::CSOSN" :value="$product->csosn" placeholder="Padrão da loja" /></div>
                    <div class="col-md-6"><x-select name="origin" label="Origem" :options="\App\Services\Fiscal\InvoiceService::ORIGIN" :value="$product->origin ?? 0" /></div>
                </div>
            </x-form-section>

            <x-form-section title="Fotos" icon="image" accent="green" description="Até 6 fotos, JPG, PNG ou WEBP, com no máximo 4 MB cada.">
                @if ($product->exists && $product->photos)
                    <div class="photo-grid mb-3">
                        @foreach ($product->photos as $path)
                            <label class="photo-tile">
                                <img src="{{ route('photos.show', $path) }}" alt="Foto do produto" onerror="this.classList.add('img-missing')">
                                <span class="photo-tile-remove"><input type="checkbox" name="remove_photos[]" value="{{ $path }}" class="form-check-input"> Remover</span>
                            </label>
                        @endforeach
                    </div>
                @endif
                <label class="dropzone @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror">
                    <span class="stat-icon accent-blue"><x-icon name="image" width="18" height="18" /></span>
                    <span class="dropzone-text"><strong>Escolher fotos</strong><span data-dropzone-label>Clique aqui ou arraste as imagens</span></span>
                    <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" data-dropzone>
                </label>
                @error('photos')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @error('photos.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </x-form-section>

            <x-form-section title="Catálogo online" icon="store" accent="blue" description="Como este produto aparece na sua loja online.">
                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="in_catalog" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" name="in_catalog" id="in_catalog" value="1" @checked(old('in_catalog', ($product->in_catalog ?? true) ? '1' : '0') === '1')>
                    <label class="form-check-label" for="in_catalog">Mostrar no catálogo online</label>
                </div>
                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="featured" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" name="featured" id="featured" value="1" aria-describedby="featured_help" @checked(old('featured', ($product->featured ?? false) ? '1' : '0') === '1')>
                    <label class="form-check-label" for="featured">Destaque na loja</label>
                    <div class="form-text" id="featured_help">Aparece primeiro na vitrine, com o selo "Destaque".</div>
                </div>
                <x-textarea name="description" label="Descrição para o cliente" :value="$product->description" rows="3" maxlength="1500" placeholder="Ex.: Tecido leve, forrado, veste do 38 ao 42. Modelo usa M." help="Aparece na página do produto no catálogo. As observações acima são só suas." />
            </x-form-section>
        </div>

        <aside class="form-aside">
            <x-form-section title="Valores" icon="dollar" description="Valores por unidade.">
                <x-input name="purchase_price" label="Valor de compra" :value="$product->exists ? number_format((float) $product->purchase_price, 2, ',', '.') : ''" inputmode="decimal" placeholder="0,00" required data-calc />
                <div class="suggest" id="price-suggest">
                    <div class="suggest-head">
                        <span class="suggest-title"><x-icon name="tag" width="15" height="15" /> Preço sugerido</span>
                        <label class="suggest-markup">
                            lucro de
                            <input type="number" id="suggest_markup" min="0" max="1000" step="1" value="{{ (int) \App\Models\Setting::get('target_markup', 40) }}" aria-label="Lucro desejado sobre o custo, em porcentagem">
                            %
                        </label>
                    </div>
                    <div class="suggest-body">
                        <strong id="suggest-value">—</strong>
                        <button type="button" class="btn btn-sm btn-light" id="suggest-use" disabled>Usar este preço</button>
                    </div>
                    <p class="suggest-note" id="suggest-note">Informe o valor de compra para ver a sugestão.</p>
                </div>
                <x-input name="sale_price" label="Preço de venda" :value="$product->exists ? number_format((float) $product->sale_price, 2, ',', '.') : ''" inputmode="decimal" placeholder="0,00" required data-calc />

                <div class="calc-card">
                    <div class="calc-row"><span>Despesas adicionais</span><span class="num">{{ money($product->expenses_total ?? 0) }}</span></div>
                    <div class="calc-row"><span>Total investido</span><span class="num fw-semibold" id="calc-invested">—</span></div>
                    <div class="calc-row calc-row-total"><span>Lucro esperado</span><span class="num" id="calc-profit">—</span></div>
                </div>
                @unless ($product->exists)
                    <p class="form-text mt-2 mb-0">Despesas como peças e manutenção são adicionadas na página do produto depois de cadastrar.</p>
                    <div class="form-check form-switch mt-3">
                        <input type="hidden" name="register_purchase" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="register_purchase" id="register_purchase" value="1" @checked(old('register_purchase', '1') == '1')>
                        <label class="form-check-label" for="register_purchase">Lançar a compra como saída no caixa</label>
                    </div>
                @endunless

                <div class="aside-actions">
                    <button type="submit" class="btn btn-cta w-100"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>{{ $product->exists ? 'Salvar alterações' : 'Cadastrar produto' }}</button>
                    <a href="{{ $product->exists ? route('products.show', $product) : route('products.index') }}" class="btn btn-light w-100">Cancelar</a>
                </div>
            </x-form-section>
        </aside>
    </div>

</form>
<datalist id="size-suggestions">
    @foreach (['PP', 'P', 'M', 'G', 'GG', 'XG', '34', '36', '38', '40', '42', '44', '46', 'Único'] as $s)<option value="{{ $s }}">@endforeach
</datalist>
<datalist id="color-suggestions">
    @foreach (['Preto', 'Branco', 'Off-white', 'Bege', 'Azul', 'Azul-marinho', 'Verde', 'Vermelho', 'Rosa', 'Vinho', 'Cinza', 'Marrom', 'Amarelo', 'Jeans'] as $c)<option value="{{ $c }}">@endforeach
</datalist>
<datalist id="brands">
    @foreach (\App\Models\Product::whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand') as $brand)
        <option value="{{ $brand }}">
    @endforeach
</datalist>
@endsection

@push('scripts')
<script>
(function () {
    const expenses = {{ (float) ($product->expenses_total ?? 0) }};
    const purchase = document.getElementById('purchase_price');
    const sale = document.getElementById('sale_price');
    const qty = document.getElementById('quantity');
    const initialQty = {{ (int) ($product->initial_quantity ?? 0) }};
    const gradeQty = () => window.gradeTotal ? window.gradeTotal() : null;
    function update() {
        const q = Math.max(1, initialQty || (gradeQty() ?? parseInt(qty.value || '1', 10)));
        const invested = parseMoney(purchase.value) * q + expenses;
        const profit = parseMoney(sale.value) * q - invested;
        document.getElementById('calc-invested').textContent = brl(invested);
        const el = document.getElementById('calc-profit');
        el.textContent = brl(profit);
        el.className = 'num ' + (profit >= 0 ? 'text-positive' : 'text-negative');
    }
    [purchase, sale, qty].forEach(el => el.addEventListener('input', update));
    update();

    // Preço sugerido: custo por unidade (compra + despesas divididas) + lucro desejado, arredondado para ,90
    const markup = document.getElementById('suggest_markup');
    const feeRate = {{ (float) \App\Support\CardFees::averageRate() }};
    const out = document.getElementById('suggest-value');
    const note = document.getElementById('suggest-note');
    const use = document.getElementById('suggest-use');
    let suggested = 0;
    function suggest() {
        const q = Math.max(1, initialQty || (gradeQty() ?? parseInt(qty.value || '1', 10)));
        const cost = parseMoney(purchase.value) + expenses / q;
        const pct = Math.max(0, parseFloat(markup.value || '0'));
        if (cost <= 0) {
            suggested = 0; out.textContent = '—'; use.disabled = true;
            note.textContent = 'Informe o valor de compra para ver a sugestão.';
            note.className = 'suggest-note';
            return;
        }
        // Soma a taxa média do cartão que a loja paga, para o lucro desejado sobrar depois da taxa.
        const raw = cost * (1 + pct / 100) / (1 - Math.min(feeRate, 50) / 100);
        suggested = raw < 10 ? Math.ceil(raw * 10) / 10 : Math.ceil(raw - 0.9) + 0.9;
        out.textContent = brl(suggested);
        use.disabled = false;
        const price = parseMoney(sale.value);
        if (price > 0) {
            const real = (price - cost) / cost * 100;
            note.textContent = price < cost
                ? 'Atenção: o preço atual fica abaixo do custo (' + brl(cost) + ').'
                : 'Com o preço atual, seu lucro é de ' + real.toLocaleString('pt-BR', { maximumFractionDigits: 0 }) + '% sobre o custo de ' + brl(cost) + '.';
            note.className = 'suggest-note ' + (price < cost ? 'is-bad' : (real + 0.5 < pct ? 'is-warn' : 'is-good'));
        } else {
            note.textContent = 'Custo por unidade: ' + brl(cost) + (feeRate > 0 ? '. Já conta ' + feeRate.toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + '% de taxa média do cartão.' : '.');
            note.className = 'suggest-note';
        }
    }
    [purchase, sale, qty, markup].forEach(el => el.addEventListener('input', suggest));
    use.addEventListener('click', () => {
        sale.value = suggested.toFixed(2).replace('.', ',');
        sale.dispatchEvent(new Event('input', { bubbles: true }));
    });
    suggest();
    document.addEventListener('grade:change', () => { update(); suggest(); });
})();

// Grade: monta a tabela tamanho × cor e gera os campos grade[i][size|color|quantity] para enviar.
(function () {
    const toggle = document.getElementById('has_grade');
    const box = document.getElementById('grade-builder');
    if (!toggle || !box) return;
    const sizesEl = document.getElementById('grade_sizes');
    const colorsEl = document.getElementById('grade_colors');
    const table = box.querySelector('[data-grade-table]');
    const inputs = box.querySelector('[data-grade-inputs]');
    const summary = box.querySelector('[data-grade-summary]');
    const qtyField = document.getElementById('quantity');
    const qtyCols = document.querySelectorAll('[data-no-grade]');
    const values = {};
    const key = (s, c) => (s || '') + '|' + (c || '');
    const list = (el) => {
        const seen = new Set();
        return el.value.split(/[,;\n]+/).map(v => v.trim()).filter(v => v && !seen.has(v.toLowerCase()) && seen.add(v.toLowerCase()));
    };
    const esc = (s) => { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; };

    try {
        const old = JSON.parse(box.getAttribute('data-old') || '[]');
        if (old.length) {
            const sz = [], cl = [];
            old.forEach(r => {
                if (r.size && !sz.includes(r.size)) sz.push(r.size);
                if (r.color && !cl.includes(r.color)) cl.push(r.color);
                values[key(r.size, r.color)] = parseInt(r.quantity, 10) || 0;
            });
            sizesEl.value = sz.join(', ');
            colorsEl.value = cl.join(', ');
        }
    } catch (e) { /* sem dados antigos */ }

    window.gradeTotal = () => toggle.checked ? Object.keys(values).reduce((t, k) => t + (cells().includes(k) ? values[k] || 0 : 0), 0) : null;
    const cells = () => {
        const sizes = list(sizesEl), colors = list(colorsEl);
        const out = [];
        (colors.length ? colors : [null]).forEach(c => (sizes.length ? sizes : [null]).forEach(s => { if (s || c) out.push(key(s, c)); }));
        return out;
    };

    function render() {
        const sizes = list(sizesEl), colors = list(colorsEl);
        if (!sizes.length && !colors.length) {
            table.innerHTML = '';
            summary.textContent = 'Digite os tamanhos (e as cores, se tiver) para montar a grade.';
            sync();
            return;
        }
        const cols = sizes.length ? sizes : [null];
        const rows = colors.length ? colors : [null];
        // Digitou as cores (ou os tamanhos) depois das quantidades: a quantidade já preenchida vai para a primeira cor/tamanho, em vez de sumir.
        rows.forEach((c, ci) => cols.forEach((s, si) => {
            const k = key(s, c);
            if (values[k] !== undefined) return;
            if (c && ci === 0 && values[key(s, null)] !== undefined) values[k] = values[key(s, null)];
            else if (s && si === 0 && values[key(null, c)] !== undefined) values[k] = values[key(null, c)];
        }));
        let html = '<caption class="visually-hidden">Quantidade em estoque de cada tamanho e cor</caption><thead><tr><th scope="col">' + (colors.length ? 'Cor' : '<span class="visually-hidden">Linha</span>') + '</th>';
        cols.forEach(s => { html += '<th scope="col">' + esc(s || 'Quantidade') + '</th>'; });
        html += '</tr></thead><tbody>';
        rows.forEach(c => {
            html += '<tr><th scope="row">' + esc(c || 'Quantidade') + '</th>';
            cols.forEach(s => {
                const k = key(s, c);
                const label = 'Quantidade de ' + [s, c].filter(Boolean).join(' ');
                html += '<td><input type="number" min="0" max="100000" inputmode="numeric" class="form-control form-control-sm" data-grade-cell="' + esc(k) + '" value="' + (values[k] ?? 0) + '" aria-label="' + esc(label) + '"></td>';
            });
            html += '</tr>';
        });
        table.innerHTML = html + '</tbody>';
        sync();
    }

    function sync() {
        const on = toggle.checked;
        box.hidden = !on;
        qtyCols.forEach(el => { el.hidden = on; });
        if (qtyField) { qtyField.required = !on; qtyField.disabled = on; }
        inputs.innerHTML = '';
        if (on) {
            cells().forEach((k, i) => {
                const [s, c] = k.split('|');
                inputs.insertAdjacentHTML('beforeend',
                    '<input type="hidden" name="grade[' + i + '][size]" value="' + esc(s) + '">' +
                    '<input type="hidden" name="grade[' + i + '][color]" value="' + esc(c) + '">' +
                    '<input type="hidden" name="grade[' + i + '][quantity]" value="' + (values[k] || 0) + '">');
            });
            summary.classList.remove('is-error');
            const n = cells().length, total = window.gradeTotal();
            if (n) summary.textContent = n + (n === 1 ? ' combinação' : ' combinações') + ' · ' + total + (total === 1 ? ' peça' : ' peças') + ' no total. Cada uma vira um item com estoque próprio.';
        }
        document.dispatchEvent(new Event('grade:change'));
    }

    table.addEventListener('input', (e) => {
        const k = e.target.getAttribute('data-grade-cell');
        if (k === null) return;
        values[k] = Math.max(0, parseInt(e.target.value, 10) || 0);
        sync();
    });
    // Enter dentro da grade vai para a próxima célula em vez de enviar o formulário.
    table.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' || !e.target.matches('[data-grade-cell]')) return;
        e.preventDefault();
        const all = Array.from(table.querySelectorAll('[data-grade-cell]'));
        const next = all[all.indexOf(e.target) + 1];
        if (next) { next.focus(); next.select(); }
    });
    [sizesEl, colorsEl].forEach(el => el.addEventListener('input', render));
    // Enter nos campos de tamanhos/cores NÃO salva o produto: vai para o próximo passo (antes salvava tudo com estoque zerado e sem cor).
    sizesEl.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); colorsEl.focus(); } });
    colorsEl.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const first = table.querySelector('[data-grade-cell]');
        if (first) { first.focus(); first.select(); }
    });
    // Grade com tudo zerado quase sempre é engano: avisa e leva para a primeira quantidade.
    toggle.form.addEventListener('submit', (e) => {
        if (!toggle.checked) return;
        let msg = '';
        if (!cells().length) msg = 'Digite pelo menos um tamanho ou uma cor para montar a grade.';
        else if (window.gradeTotal() === 0) msg = 'Preencha a quantidade em estoque de cada tamanho/cor (está tudo zerado).';
        if (!msg) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        summary.textContent = msg;
        summary.classList.add('is-error');
        const target = cells().length ? table.querySelector('[data-grade-cell]') : sizesEl;
        if (target) { target.focus(); if (target.select) target.select(); }
    }, true);
    box.querySelectorAll('[data-grade-preset]').forEach(b => b.addEventListener('click', () => {
        sizesEl.value = b.getAttribute('data-grade-preset');
        render();
        const first = table.querySelector('[data-grade-cell]');
        if (first) first.focus();
    }));
    toggle.addEventListener('change', () => { render(); if (toggle.checked) sizesEl.focus(); });
    render();
})();
</script>
@endpush
