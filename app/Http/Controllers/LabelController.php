<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Support\Barcode;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LabelController extends Controller
{
    /**
     * Modelos de etiqueta, com as medidas reais em milímetros.
     * page = tamanho do papel; top/left = margem até a primeira etiqueta; gapx/gapy = espaço entre etiquetas.
     * Nas térmicas cada linha da bobina é uma "página".
     */
    public const LAYOUTS = [
        'termica-50x30' => ['label' => 'Térmica 50 × 30 mm', 'hint' => '1 coluna', 'group' => 'Impressora térmica (bobina)', 'page' => [50, 30], 'w' => 50, 'h' => 30, 'cols' => 1, 'rows' => 1, 'top' => 0, 'left' => 0, 'gapx' => 0, 'gapy' => 0],
        'termica-40x25' => ['label' => 'Térmica 40 × 25 mm', 'hint' => '1 coluna', 'group' => 'Impressora térmica (bobina)', 'page' => [40, 25], 'w' => 40, 'h' => 25, 'cols' => 1, 'rows' => 1, 'top' => 0, 'left' => 0, 'gapx' => 0, 'gapy' => 0],
        'termica-60x40' => ['label' => 'Térmica 60 × 40 mm', 'hint' => '1 coluna', 'group' => 'Impressora térmica (bobina)', 'page' => [60, 40], 'w' => 60, 'h' => 40, 'cols' => 1, 'rows' => 1, 'top' => 0, 'left' => 0, 'gapx' => 0, 'gapy' => 0],
        'termica-33x22' => ['label' => 'Térmica 33 × 22 mm', 'hint' => '3 colunas, bobina de 105 mm', 'group' => 'Impressora térmica (bobina)', 'page' => [105, 22], 'w' => 33, 'h' => 22, 'cols' => 3, 'rows' => 1, 'top' => 0, 'left' => 1, 'gapx' => 2, 'gapy' => 0],
        // Impressora de cupom (bobina contínua, sem picote): as etiquetas saem uma embaixo da outra, coladas, com linha de corte.
        'cupom-80' => ['label' => 'Bobina de cupom 80 mm (POS80)', 'hint' => 'impressora de cupom, papel contínuo · área de impressão 72 mm · etiqueta 72 × 40 mm', 'group' => 'Impressora de cupom (papel contínuo)', 'page' => [72, 40], 'w' => 72, 'h' => 40, 'cols' => 1, 'rows' => 1, 'top' => 0, 'left' => 0, 'gapx' => 0, 'gapy' => 0, 'roll' => true],
        'cupom-58' => ['label' => 'Bobina de cupom 58 mm (POS58)', 'hint' => 'impressora de cupom, papel contínuo · área de impressão 48 mm · etiqueta 48 × 32 mm', 'group' => 'Impressora de cupom (papel contínuo)', 'page' => [48, 32], 'w' => 48, 'h' => 32, 'cols' => 1, 'rows' => 1, 'top' => 0, 'left' => 0, 'gapx' => 0, 'gapy' => 0, 'roll' => true],
        'a4-21' => ['label' => 'Folha A4 com 21 etiquetas', 'hint' => '63,5 × 38,1 mm · Pimaco A4356', 'group' => 'Folha de etiquetas (jato de tinta ou laser)', 'page' => [210, 297], 'w' => 63.5, 'h' => 38.1, 'cols' => 3, 'rows' => 7, 'top' => 15.15, 'left' => 7.21, 'gapx' => 2.54, 'gapy' => 0, 'sheet' => true],
        'a4-65' => ['label' => 'Folha A4 com 65 etiquetas', 'hint' => '38,1 × 21,2 mm · Pimaco A4351', 'group' => 'Folha de etiquetas (jato de tinta ou laser)', 'page' => [210, 297], 'w' => 38.1, 'h' => 21.2, 'cols' => 5, 'rows' => 13, 'top' => 10.7, 'left' => 4.75, 'gapx' => 2.5, 'gapy' => 0, 'sheet' => true],
        'carta-30' => ['label' => 'Folha Carta com 30 etiquetas', 'hint' => '66,7 × 25,4 mm · Pimaco 6180', 'group' => 'Folha de etiquetas (jato de tinta ou laser)', 'page' => [215.9, 279.4], 'w' => 66.7, 'h' => 25.4, 'cols' => 3, 'rows' => 10, 'top' => 12.7, 'left' => 4.8, 'gapx' => 3.1, 'gapy' => 0, 'sheet' => true],
    ];

    /** Larguras do módulo (barra mais fina) em mm. Nas térmicas são múltiplos do ponto de 203 dpi (0,125 mm). */
    private const MODULE_THERMAL = [0.5, 0.375, 0.25];

    private const MODULE_SHEET = [0.5, 0.42, 0.375, 0.33, 0.3, 0.264];

    /** Escolher produtos e quantidades. */
    public function index(Request $request): View
    {
        $selected = collect(explode(',', (string) $request->query('ids')))->filter(fn ($id) => ctype_digit($id))->map(fn ($id) => (int) $id)->all();

        return view('labels.index', [
            'products' => Product::orderBy('name')->limit(1000)->get(['id', 'name', 'model', 'size', 'color', 'variant_group', 'barcode', 'sale_price', 'quantity', 'status'])
                ->sortBy(fn (Product $p) => [mb_strtolower($p->name), mb_strtolower((string) $p->color), Product::sizeRank($p->size)])->values(),
            'selected' => $selected,
            'layouts' => self::LAYOUTS,
            'layout' => $this->savedLayout(),
            'dx' => (float) Setting::get('label_dx', 0),
            'dy' => (float) Setting::get('label_dy', 0),
            'rotate' => (int) Setting::get('label_rotate', 0),
        ]);
    }

    /** Página de impressão. */
    public function print(Request $request): View
    {
        $data = $request->validate([
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:500'],
            'layout' => ['nullable', 'in:'.implode(',', array_keys(self::LAYOUTS))],
            'price' => ['nullable', 'boolean'],
            'store' => ['nullable', 'boolean'],
            'skip' => ['nullable', 'integer', 'min:0', 'max:200'],
            'dx' => ['nullable', 'numeric', 'between:-15,15'],
            'dy' => ['nullable', 'numeric', 'between:-15,15'],
            'rotate' => ['nullable', 'in:0,90,270'],
        ]);

        $qty = collect($data['qty'])->map(fn ($q) => (int) $q)->filter(fn ($q) => $q > 0);
        abort_if($qty->isEmpty(), 422, 'Escolha pelo menos um produto.');
        abort_if($qty->sum() > 2000, 422, 'No máximo 2.000 etiquetas por vez.');

        $key = $data['layout'] ?? $this->savedLayout();
        $layout = self::LAYOUTS[$key] + ['key' => $key, 'sheet' => false, 'roll' => false];
        $dx = round((float) ($data['dx'] ?? Setting::get('label_dx', 0)), 1);
        $dy = round((float) ($data['dy'] ?? Setting::get('label_dy', 0)), 1);

        Setting::put('label_layout', $key);
        Setting::put('label_dx', (string) $dx);
        Setting::put('label_dy', (string) $dy);
        // Algumas impressoras térmicas puxam a etiqueta de lado: girar o desenho resolve sem mexer no driver.
        $rotate = (int) ($data['rotate'] ?? Setting::get('label_rotate', 0));
        Setting::put('label_rotate', (string) $rotate);

        $products = Product::whereIn('id', $qty->keys())->get()->keyBy('id');
        $missing = $products->filter(fn ($p) => ! $p->barcode);
        foreach ($missing as $product) {
            app(\App\Services\BarcodeService::class)->assign($product);
        }

        $padX = $layout['w'] < 45 ? 1.5 : 2.5;
        $tooDense = [];
        $labels = [];

        foreach ($qty as $id => $count) {
            if (! $product = $products->get($id)) {
                continue;
            }

            $modules = Barcode::modules($product->barcode);
            $module = $this->moduleWidth($modules, $layout['w'] - 2 * $padX, $layout['sheet']);
            // Térmica de 203 dpi precisa de barra com pelo menos 2 pontos (0,25 mm); em folha, 0,19 mm ainda lê.
            if ($module < ($layout['sheet'] ? 0.19 : 0.25)) {
                $tooDense[] = $product->fullName();
            }

            $label = [
                'product' => $product,
                'svg' => Barcode::svg($product->barcode),
                'width' => round($modules * $module, 3),
            ];
            for ($i = 0; $i < $count; $i++) {
                $labels[] = $label;
            }
        }

        // Bobina contínua: todas as etiquetas numa tira só (em blocos de até 40), sem papel em branco entre elas.
        if ($layout['roll']) {
            $chunks = (int) ceil(count($labels) / 40);
            $layout['rows'] = (int) ceil(count($labels) / $chunks);
            // A tira precisa ser mais alta que larga: deitada (ex.: 1 etiqueta de 72 × 40), o Chrome manda a página
            // em paisagem e a impressora de cupom imprime a etiqueta de lado.
            $layout['page'] = [$layout['page'][0], max(round($layout['rows'] * $layout['h'], 2), $layout['page'][0] + 4)];
        }

        // Etiquetas já usadas no começo da folha ficam em branco.
        $perPage = $layout['cols'] * $layout['rows'];
        $skip = $layout['sheet'] ? min((int) ($data['skip'] ?? 0), $perPage - 1) : 0;
        $slots = array_merge(array_fill(0, $skip, null), $labels);

        return view('labels.print', [
            'pages' => array_chunk($slots, $perPage),
            'count' => count($labels),
            'layout' => $layout,
            'padX' => $padX,
            'dx' => $dx,
            'dy' => $dy,
            'rotate' => $layout['sheet'] || $layout['roll'] ? 0 : $rotate,
            'showPrice' => (bool) ($data['price'] ?? true),
            'showStore' => (bool) ($data['store'] ?? true),
            'store' => tenant()->company()->name,
            'generated' => $missing->count(),
            'tooDense' => $tooDense,
        ]);
    }

    /** Maior largura de barra que cabe na etiqueta; se nenhuma couber, espreme no espaço disponível. */
    private function moduleWidth(int $modules, float $available, bool $sheet): float
    {
        foreach ($sheet ? self::MODULE_SHEET : self::MODULE_THERMAL as $width) {
            if ($modules * $width <= $available) {
                return $width;
            }
        }

        return $available / $modules;
    }

    private function savedLayout(): string
    {
        $layout = Setting::get('label_layout', 'termica-50x30');

        return isset(self::LAYOUTS[$layout]) ? $layout : 'termica-50x30';
    }
}
