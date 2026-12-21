{{-- Etiquetas e códigos: imprimir etiquetas e cuidar dos códigos de barras da loja. --}}
<nav class="mb-3" aria-label="Etiquetas e códigos">
    <ul class="nav nav-tabs-plain tools-tabs">
        @foreach ([['Etiquetas', 'labels.index', 'labels.*', 'printer'], ['Código de barras', 'tools.barcodes', 'tools.barcodes*', 'barcode']] as [$label, $route, $pattern, $icon])
            <li class="nav-item">
                <a @class(['nav-link', 'active' => request()->routeIs($pattern)]) href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                    <x-icon :name="$icon" width="15" height="15" /> {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
