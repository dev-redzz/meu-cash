{{-- Grade de tamanho e cor: um quadro com o estoque de cada combinação e o formulário para acrescentar. --}}
@php
    $sizes = \App\Models\Product::sortSizes($grade->pluck('size'));
    $colors = $grade->pluck('color')->filter()->unique(fn ($c) => mb_strtolower($c))->values()->all();
    $rows = $colors ?: [null];
    $cols = $sizes ?: [null];
    $find = fn ($color, $size) => $grade->first(fn ($p) => mb_strtolower((string) $p->color) === mb_strtolower((string) $color) && mb_strtolower((string) $p->size) === mb_strtolower((string) $size));
    $units = (int) $grade->sum('quantity');
    $hasErrors = $errors->variant->any();
    $needsCurrent = ! $product->isVariant() && blank($product->size) && blank($product->color);
@endphp
<section class="panel mb-3">
    <header class="form-section-head">
        <span class="stat-icon accent-rose"><x-icon name="layers" width="18" height="18" /></span>
        <div class="min-w-0">
            <h2 class="panel-title">Tamanhos e cores</h2>
            <p class="form-section-desc">
                @if ($product->isVariant())
                    {{ $grade->count() }} {{ $grade->count() === 1 ? 'combinação' : 'combinações' }} · {{ $units }} {{ $units === 1 ? 'peça' : 'peças' }} em estoque. Cada uma tem estoque, código e etiqueta próprios.
                @else
                    Vende este produto em outros tamanhos ou cores? Monte a grade: cada um terá estoque e etiqueta próprios.
                @endif
            </p>
        </div>
        <button type="button" class="btn btn-cta btn-cta-sm ms-auto" data-bs-toggle="collapse" data-bs-target="#variant-form" aria-expanded="{{ $hasErrors ? 'true' : 'false' }}" aria-controls="variant-form">
            <span class="btn-cta-icon"><x-icon name="plus" width="14" height="14" /></span>{{ $product->isVariant() ? 'Tamanho ou cor' : 'Montar grade' }}
        </button>
    </header>

    @if ($product->isVariant())
        <div class="panel-body pt-0">
            <div class="grade-wrap">
                <table class="grade-table">
                    <caption class="visually-hidden">Estoque por tamanho e cor</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ $colors ? 'Cor' : '' }}<span class="visually-hidden">{{ $colors ? '' : 'Item' }}</span></th>
                            @foreach ($cols as $size)
                                <th scope="col">{{ $size ?? 'Estoque' }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $color)
                            <tr>
                                <th scope="row">{{ $color ?? ($sizes ? 'Tamanho' : '—') }}</th>
                                @foreach ($cols as $size)
                                    @php $cell = $find($color, $size); @endphp
                                    <td>
                                        @if ($cell)
                                            <a href="{{ route('products.show', $cell) }}" @class(['grade-cell', 'is-current' => $cell->is($product), 'is-empty' => $cell->quantity <= 0, 'is-low' => $cell->quantity > 0 && $cell->isLowStock()])
                                               aria-label="{{ $cell->variantLabel() }}: {{ $cell->quantity }} em estoque{{ $cell->is($product) ? ' (este)' : '' }}" @if ($cell->is($product)) aria-current="page" @endif>
                                                {{ $cell->quantity }}
                                            </a>
                                        @else
                                            <span class="grade-cell is-none" aria-label="Não cadastrado">–</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="small text-muted-2 mt-2 mb-0">Clique num número para abrir aquele tamanho/cor. Para mudar o preço de toda a grade, edite qualquer um e deixe marcado "Aplicar a todos".</p>
        </div>
    @endif

    <div @class(['collapse', 'show' => $hasErrors]) id="variant-form">
        <form method="POST" action="{{ route('products.variants.store', $product) }}" class="panel-body inset-form">
            @csrf
            <div class="row g-3 align-items-end">
                @if ($needsCurrent)
                    <div class="col-12"><p class="small fw-semibold mb-0">Este produto que você já tem ({{ $product->quantity }} em estoque) é de qual tamanho/cor?</p></div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="v_cur_size">Tamanho dele</label>
                        <input type="text" name="current_size" id="v_cur_size" value="{{ old('current_size') }}" maxlength="20" class="form-control @error('current_size', 'variant') is-invalid @enderror" placeholder="Ex.: M">
                        @error('current_size', 'variant')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="v_cur_color">Cor dele</label>
                        <input type="text" name="current_color" id="v_cur_color" value="{{ old('current_color') }}" maxlength="30" class="form-control" placeholder="Opcional">
                    </div>
                    <div class="col-12"><p class="small fw-semibold mb-0">E o novo tamanho/cor:</p></div>
                @endif
                <div class="col-6 col-md-3">
                    <label class="form-label" for="v_size">Tamanho</label>
                    <input type="text" name="size" id="v_size" value="{{ old('size') }}" maxlength="20" list="size-suggestions" class="form-control @error('size', 'variant') is-invalid @enderror" placeholder="Ex.: G">
                    @error('size', 'variant')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="v_color">Cor</label>
                    <input type="text" name="color" id="v_color" value="{{ old('color', $product->isVariant() ? '' : '') }}" maxlength="30" list="color-suggestions" class="form-control" placeholder="Opcional">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="v_qty">Quantidade</label>
                    <input type="number" name="quantity" id="v_qty" value="{{ old('quantity', 0) }}" min="0" max="100000" class="form-control @error('quantity', 'variant') is-invalid @enderror" required>
                    @error('quantity', 'variant')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-md-4">
                    <button class="btn btn-cta w-100 justify-content-start"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Adicionar à grade</button>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch mb-0">
                        <input type="hidden" name="register_cash" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="register_cash" id="v_cash" value="1" @checked(old('register_cash') == '1')>
                        <label class="form-check-label" for="v_cash">Lançar a compra ({{ money($product->purchase_price) }} por peça) como saída no caixa</label>
                    </div>
                    <p class="form-text mb-0">Nome, preço, categoria e dados fiscais vêm deste produto.</p>
                </div>
            </div>
        </form>
    </div>
</section>
<datalist id="size-suggestions">
    @foreach (['PP', 'P', 'M', 'G', 'GG', 'XG', '34', '36', '38', '40', '42', '44', '46', 'Único'] as $s)<option value="{{ $s }}">@endforeach
</datalist>
<datalist id="color-suggestions">
    @foreach (['Preto', 'Branco', 'Off-white', 'Bege', 'Azul', 'Azul-marinho', 'Verde', 'Vermelho', 'Rosa', 'Vinho', 'Cinza', 'Marrom', 'Amarelo', 'Jeans'] as $c)<option value="{{ $c }}">@endforeach
</datalist>
