{{-- Ferramentas de produtos: tudo o que ajuda a organizar o cadastro, num lugar só. --}}
@php
    $toolTabs = [
        ['Código de barras', 'tools.barcodes', 'tools.barcodes*', 'barcode'],
        ['Etiquetas', 'labels.index', 'labels.*', 'printer'],
        ['Catálogo em PDF', 'tools.catalog-pdf', 'tools.catalog-pdf*', 'whatsapp'],
        ['Categorias', 'categories.index', 'categories.*', 'tag'],
        ['Importar planilha', 'products.import.create', 'products.import.*', 'upload'],
    ];
    if (auth()->user()->isAdmin()) {
        $toolTabs[] = ['Campos do produto', 'tools.fields', 'tools.fields*', 'pencil'];
        $toolTabs[] = ['Termo de garantia', 'tools.warranty', 'tools.warranty*', 'lock'];
    }
@endphp
<nav class="mb-3" aria-label="Ferramentas de produtos">
    <ul class="nav nav-tabs-plain tools-tabs">
        @foreach ($toolTabs as [$label, $route, $pattern, $icon])
            <li class="nav-item">
                <a @class(['nav-link', 'active' => request()->routeIs($pattern)]) href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                    <x-icon :name="$icon" width="15" height="15" /> {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
