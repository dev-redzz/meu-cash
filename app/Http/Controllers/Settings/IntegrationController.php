<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use App\Services\Fiscal\InvoiceService;
use App\Services\Payments\PixService;
use Illuminate\View\View;

/** Configurações › Integrações: tudo o que a loja conecta ao Meu Cash, num lugar só. */
class IntegrationController extends Controller
{
    public function index(PixService $pix, InvoiceService $invoices, CatalogService $catalog): View
    {
        $fiscalMissing = $invoices->missing();
        $company = tenant()->company();

        $items = [
            [
                'name' => 'Mercado Pago',
                'desc' => 'Pix na área do cliente, com baixa automática das parcelas.',
                'icon' => 'pix', 'accent' => 'blue',
                'on' => $pix->enabled(),
                'status' => $pix->enabled() ? ($pix->account()['name'] ?? 'Conectado') : 'Precisa do Access Token',
                'url' => route('settings.payments'),
            ],
            [
                'name' => 'Nota fiscal (NFC-e)',
                'desc' => 'Emite a nota da venda pela Nuvem Fiscal.',
                'icon' => 'receipt', 'accent' => 'violet',
                'on' => $fiscalMissing === [],
                'status' => $fiscalMissing === [] ? 'Pronta para emitir' : count($fiscalMissing).' '.(count($fiscalMissing) === 1 ? 'passo faltando' : 'passos faltando'),
                'url' => route('settings.fiscal'),
            ],
            [
                'name' => 'Loja online',
                'desc' => 'Catálogo com link próprio e pedidos pelo WhatsApp.',
                'icon' => 'store', 'accent' => 'amber',
                'on' => $catalog->settings()['enabled'],
                'status' => $catalog->settings()['enabled'] ? 'No ar' : 'Desligada',
                'url' => route('settings.catalog'),
            ],
            [
                'name' => 'WhatsApp',
                'desc' => 'Lembretes de parcela, comprovantes e pedidos pelo seu número.',
                'icon' => 'whatsapp', 'accent' => 'green',
                'on' => (bool) $company->phone,
                'status' => $company->phone ? phone_br($company->phone) : 'Falta o telefone da loja',
                'url' => route('settings.edit'),
            ],
        ];

        $soon = [
            ['name' => 'Asaas', 'desc' => 'Pix e boleto por outra conta.', 'icon' => 'bank'],
            ['name' => 'Backup no Google Drive', 'desc' => 'Cópia dos dados na sua conta.', 'icon' => 'cloud'],
        ];

        return view('settings.integrations', compact('items', 'soon'));
    }
}
