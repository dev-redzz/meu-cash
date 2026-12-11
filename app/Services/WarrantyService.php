<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;

/** Termo de garantia entregue ao cliente depois da venda. Um texto só, que serve para qualquer produto. */
class WarrantyService
{
    public const LISTS = ['covers', 'excludes', 'conditions'];

    public const DEFAULTS = [
        'days' => 90,
        'covers' => [
            'Defeitos de fabricação ou de funcionamento que não foram causados pelo uso do cliente;',
            'Defeitos que o produto já tinha no momento da compra.',
        ],
        'excludes' => [
            'Quedas, impactos, pancadas, amassados, riscos ou quebra;',
            'Contato com água ou outros líquidos, quando o produto não for próprio para isso;',
            'Mau uso, uso fora das instruções do fabricante ou desgaste natural;',
            'Produto aberto, consertado ou alterado por terceiros;',
            'Danos causados por carregadores, acessórios ou produtos de terceiros.',
        ],
        'conditions' => [
            'O produto será avaliado pela {loja} antes da aprovação da garantia.',
            'Se for constatado mau uso ou situação não coberta por este termo, a garantia é cancelada, podendo ser apresentado orçamento para o conserto.',
            'Aprovada a garantia, a {loja} fará o conserto ou a troca por produto igual ou de mesmo valor.',
            'A garantia é válida somente com a apresentação deste termo ou do comprovante de compra.',
            'A garantia vale apenas para os produtos descritos neste documento.',
            'Em produtos que guardam dados (celular, computador, relógio inteligente...), a {loja} não se responsabiliza por fotos e arquivos. Faça backup antes de entregar para análise.',
        ],
        'declaration' => 'Declaro que recebi os produtos em perfeito estado, conferi no momento da compra e estou ciente de todas as condições descritas neste Termo de Garantia.',
    ];

    public function settings(): array
    {
        $s = [
            'enabled' => Setting::get('warranty_enabled', '0') === '1',
            'days' => (int) (Setting::get('warranty_days') ?: self::DEFAULTS['days']),
            'city' => Setting::get('warranty_city') ?: trim(Setting::get('fiscal_city', '').(Setting::get('fiscal_uf') ? ' – '.Setting::get('fiscal_uf') : '')),
            'declaration' => Setting::get('warranty_declaration') ?: self::DEFAULTS['declaration'],
        ];
        foreach (self::LISTS as $list) {
            $s[$list] = $this->lines((string) Setting::get('warranty_'.$list)) ?: self::DEFAULTS[$list];
        }

        return $s;
    }

    public function save(array $data): void
    {
        Setting::put('warranty_enabled', ! empty($data['enabled']) ? '1' : '0');
        Setting::put('warranty_days', (string) (int) $data['days']);
        Setting::put('warranty_city', trim((string) ($data['city'] ?? '')));
        Setting::put('warranty_declaration', trim((string) ($data['declaration'] ?? '')));
        foreach (self::LISTS as $list) {
            Setting::put('warranty_'.$list, implode("\n", $this->lines((string) ($data[$list] ?? ''))));
        }
    }

    /** Tudo o que o termo impresso precisa, com {loja} trocado pelo nome da loja. */
    public function termData(Sale $sale): array
    {
        $sale->loadMissing(['customer', 'items.product']);
        $s = $this->settings();
        $company = tenant()->company();
        $replace = fn (string $text) => str_replace('{loja}', $company->name, $text);
        foreach (self::LISTS as $list) {
            $s[$list] = array_map($replace, $s[$list]);
        }
        $s['declaration'] = $replace($s['declaration']);

        return ['sale' => $sale, 'company' => $company, 's' => $s, 'storeLogo' => \App\Support\DocumentLogo::forPdf(160, 92), 'brandLogo' => $this->dataUri(public_path('img/pdf/logo-full-navy.jpg')), 'brandIcon' => $this->dataUri(public_path('img/pdf/logo-icon-navy.jpg'))];
    }

    public function pdf(Sale $sale)
    {
        return Pdf::loadView('warranty.term', $this->termData($sale))->setPaper('a4');
    }

    /** Só JPG: o servidor não tem a extensão GD, que o gerador de PDF exige para PNG. */
    private function dataUri(string $file): ?string
    {
        if (! is_file($file) || filesize($file) > 2_000_000) {
            return null;
        }
        $mime = mime_content_type($file) ?: 'image/png';

        return $mime === 'image/jpeg'
            ? 'data:'.$mime.';base64,'.base64_encode(file_get_contents($file))
            : null;
    }

    private function lines(string $text): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            // Tira marcadores colados junto ("•", "-", "1.") — o termo já põe os seus.
            $line = trim(preg_replace('/^(?:\s*(?:[•●▪◦·*\-–—]+|\d{1,2}[.)\-]|[a-z]\))\s*)+/u', '', $line));
            // E títulos repetidos, que já existem no termo.
            if ($line === '' || preg_match('/^(a garantia (n[ãa]o )?cobre|importante|portanto|condi[çc][õo]es( da garantia)?)\s*:?$/iu', $line)) {
                continue;
            }
            $out[] = $line;
        }

        return $out;
    }
}
