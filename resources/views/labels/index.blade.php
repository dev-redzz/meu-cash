@extends('layouts.app')

@section('title', 'Ferramentas de produtos')

@section('subtitle', 'Escolha os produtos e quantas etiquetas de cada. Produto sem código de barras ganha um código da loja na hora.')

@section('content')
@include('tools._tabs')
<form method="GET" action="{{ route('labels.print') }}" target="_blank" class="row g-3" data-labels>
    <div class="col-xl-8">
        <div class="panel">
            <div class="panel-toolbar labels-toolbar">
                <div class="pdv-search flex-grow-1">
                    <x-icon name="search" width="18" height="18" />
                    <input type="search" class="form-control" placeholder="Filtrar por nome ou código" data-labels-filter autocomplete="off">
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-sm btn-light" data-labels-fill="stock">Quantidade = estoque</button>
                    <button type="button" class="btn btn-sm btn-light" data-labels-fill="one">1 de cada</button>
                    <button type="button" class="btn btn-sm btn-light" data-labels-fill="zero">Zerar</button>
                </div>
            </div>
            <div class="table-responsive labels-table">
                <table class="table align-middle mb-0 no-stack">
                    <thead><tr><th>Produto</th><th class="num d-none d-sm-table-cell">Preço</th><th class="num d-none d-sm-table-cell">Estoque</th><th class="num">Etiquetas</th></tr></thead>
                    <tbody>
                        @forelse ($products as $product)
                            @php $pre = in_array($product->id, $selected, true) ? ($product->variant_group && $product->quantity <= 0 ? 0 : max(1, min(100, $product->quantity))) : 0; @endphp
                            <tr data-label-row data-search="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($product->fullName().' '.$product->barcode)) }}" data-stock="{{ max(0, $product->quantity) }}">
                                {{-- O nome quebra em linhas: nome comprido não pode empurrar o campo de quantidade para fora da tela. --}}
                                <td class="wrap">
                                    <div class="fw-semibold labels-name">{{ $product->fullName() }}</div>
                                    <div class="labels-code">{{ $product->barcode ?: 'Sem código: será gerado ao imprimir' }}<span class="d-sm-none"> · {{ money($product->sale_price) }} · {{ $product->quantity }} em estoque</span></div>
                                </td>
                                <td class="num d-none d-sm-table-cell">{{ money($product->sale_price) }}</td>
                                <td class="num d-none d-sm-table-cell">{{ $product->quantity }}</td>
                                <td class="num"><input type="number" min="0" max="500" name="qty[{{ $product->id }}]" value="{{ $pre }}" class="form-control form-control-sm labels-qty" aria-label="Etiquetas de {{ $product->fullName() }}"></td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty message="Cadastre produtos para imprimir etiquetas." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <aside class="panel labels-aside">
            <div class="panel-body">
                <label class="form-label" for="layout">Modelo da etiqueta</label>
                <select name="layout" id="layout" class="form-select mb-1" data-labels-layout aria-describedby="layout-hint">
                    @foreach (collect($layouts)->groupBy('group', true) as $group => $items)
                        <optgroup label="{{ $group }}">
                            @foreach ($items as $key => $item)
                                <option value="{{ $key }}" data-hint="{{ $item['hint'] }}" data-sheet="{{ ($item['sheet'] ?? false) ? $item['cols'] * $item['rows'] : 0 }}" @selected($key === $layout)>{{ $item['label'] }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <div class="form-text mb-3" id="layout-hint" data-labels-hint></div>

                <div class="mb-3" data-labels-skip hidden>
                    <label class="form-label" for="skip">Etiquetas já usadas nesta folha</label>
                    <input type="number" name="skip" id="skip" class="form-control" min="0" max="64" value="0" inputmode="numeric" aria-describedby="skip-hint">
                    <div class="form-text" id="skip-hint">Para aproveitar uma folha começada: essas posições ficam em branco.</div>
                </div>

                <fieldset class="mb-3">
                    <legend class="form-label">O que aparece</legend>
                    <div class="form-check mb-1">
                        <input type="hidden" name="price" value="0">
                        <input class="form-check-input" type="checkbox" name="price" value="1" id="lp" checked>
                        <label class="form-check-label" for="lp">Preço</label>
                    </div>
                    <div class="form-check">
                        <input type="hidden" name="store" value="0">
                        <input class="form-check-input" type="checkbox" name="store" value="1" id="ls" checked>
                        <label class="form-check-label" for="ls">Nome da loja</label>
                    </div>
                </fieldset>

                <details class="labels-adjust mb-3" @if ($dx || $dy || $rotate) open @endif>
                    <summary>Ajuste fino (se imprimir deslocado ou de lado)</summary>
                    <div class="row g-2 mt-1">
                        <div class="col-12">
                            <label class="form-label small" for="rotate">Etiqueta térmica saindo de lado</label>
                            <select name="rotate" id="rotate" class="form-select form-select-sm">
                                @foreach ([0 => 'Normal', 90 => 'Girar para a direita', 270 => 'Girar para a esquerda'] as $deg => $text)
                                    <option value="{{ $deg }}" @selected($rotate === $deg)>{{ $text }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small" for="dx">Para a direita (mm)</label>
                            <input type="number" name="dx" id="dx" class="form-control form-control-sm" step="0.5" min="-15" max="15" value="{{ $dx }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small" for="dy">Para baixo (mm)</label>
                            <input type="number" name="dy" id="dy" class="form-control form-control-sm" step="0.5" min="-15" max="15" value="{{ $dy }}">
                        </div>
                    </div>
                    <div class="form-text">Use número negativo para mover para a esquerda ou para cima. Fica salvo para as próximas vezes.</div>
                </details>

                <div class="labels-count" role="status" aria-live="polite"><strong data-labels-total>0</strong> etiquetas</div>
                <button class="btn btn-cta w-100 justify-content-start mt-2" data-labels-submit><span class="btn-cta-icon"><x-icon name="printer" width="16" height="16" /></span>Gerar etiquetas</button>
                <p class="small text-muted-2 mt-3 mb-0">Abre uma página pronta para imprimir, com as instruções do papel e das margens.</p>
            </div>
        </aside>
    </div>
</form>

<script>
(function () {
    var root = document.querySelector('[data-labels]');
    if (!root) return;
    var rows = Array.prototype.slice.call(root.querySelectorAll('[data-label-row]'));
    var total = root.querySelector('[data-labels-total]');
    var submit = root.querySelector('[data-labels-submit]');
    var visible = function (r) { return !r.hidden; };
    var sum = function () {
        var n = rows.reduce(function (s, r) { return s + (parseInt(r.querySelector('input').value, 10) || 0); }, 0);
        total.textContent = n;
        submit.disabled = n === 0;
    };
    root.addEventListener('input', sum);
    var norm = function (s) { return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); };
    root.querySelector('[data-labels-filter]').addEventListener('input', function (e) {
        var q = norm(e.target.value.trim());
        rows.forEach(function (r) { r.hidden = q && r.getAttribute('data-search').indexOf(q) === -1; });
    });
    root.querySelectorAll('[data-labels-fill]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.getAttribute('data-labels-fill');
            rows.filter(visible).forEach(function (r) {
                var input = r.querySelector('input');
                input.value = mode === 'zero' ? 0 : mode === 'one' ? 1 : Math.min(500, parseInt(r.getAttribute('data-stock'), 10) || 0);
            });
            sum();
        });
    });
    var layout = root.querySelector('[data-labels-layout]');
    var syncLayout = function () {
        var opt = layout.options[layout.selectedIndex];
        var perSheet = parseInt(opt.getAttribute('data-sheet'), 10) || 0;
        root.querySelector('[data-labels-hint]').textContent = opt.getAttribute('data-hint') || '';
        var skip = root.querySelector('[data-labels-skip]');
        skip.hidden = !perSheet;
        var input = skip.querySelector('input');
        input.max = Math.max(0, perSheet - 1);
        if (!perSheet || parseInt(input.value, 10) >= perSheet) input.value = 0;
    };
    layout.addEventListener('change', syncLayout);
    syncLayout();
    root.addEventListener('submit', function () {
        rows.forEach(function (r) { var i = r.querySelector('input'); i.disabled = !(parseInt(i.value, 10) > 0); });
        setTimeout(function () { rows.forEach(function (r) { r.querySelector('input').disabled = false; }); }, 50);
    });
    sum();
})();
</script>
@endsection
