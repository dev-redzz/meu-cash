<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\CompanyProvisioner;
use App\Services\ExchangeService;
use App\Services\InstallmentService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Abre todas as telas do sistema com dados de verdade, como administrador, funcionário,
 * cliente e visitante. Nenhuma pode dar erro 500.
 */
class TodasAsTelasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $employee;

    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['meucash.platform_admins' => ['dona@loja.com'], 'billing.enabled' => true, 'billing.mercadopago_token' => 'APP_USR-x', 'fiscal.client_id' => 'x', 'fiscal.client_secret' => 'y']);

        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja Completa', 'phone' => '99988887777'], ['name' => 'Dona', 'email' => 'dona@loja.com']);
        $this->employee = User::create(['company_id' => $this->admin->company_id, 'name' => 'Funcionária', 'email' => 'func@loja.com', 'password' => bcrypt('segredo123'), 'role' => 'funcionario', 'active' => true]);

        $this->actingAs($this->admin);
        tenant()->run($this->admin->company, function () {
            $category = Category::firstOrCreate(['name' => 'Roupas', 'type' => 'produto']);
            $a = Product::create(['name' => 'Vestido', 'category_id' => $category->id, 'barcode' => '7891000100011', 'ncm' => '62044200', 'purchase_price' => 50, 'sale_price' => 120, 'initial_quantity' => 9, 'quantity' => 9, 'min_stock' => 20, 'status' => 'disponivel']);
            $b = Product::create(['name' => 'Saia', 'purchase_price' => 30, 'sale_price' => 80, 'initial_quantity' => 5, 'quantity' => 5, 'status' => 'disponivel']);
            $customer = Customer::create(['name' => 'Clara Cliente', 'whatsapp' => '99991112222', 'document' => '529.982.247-25']);

            $sales = app(SaleService::class);
            $credit = $sales->create([
                'customer_id' => $customer->id, 'sale_date' => now()->subMonths(2)->toDateString(),
                'items' => [['product_id' => $a->id, 'quantity' => 2, 'unit_price' => 120]],
                'payment_method' => 'parcelado', 'down_payment' => 40, 'down_payment_method' => 'pix',
                'installments_count' => 4, 'first_due_date' => now()->subMonth()->toDateString(),
            ]);
            $cash = $sales->create(['sale_date' => now()->toDateString(), 'items' => [['product_id' => $b->id, 'quantity' => 1, 'unit_price' => 80]], 'payment_method' => 'dinheiro', 'discount' => 5]);
            $cancelled = $sales->create(['customer_id' => $customer->id, 'sale_date' => now()->toDateString(), 'items' => [['product_id' => $b->id, 'quantity' => 1, 'unit_price' => 80]], 'payment_method' => 'pix']);
            $sales->cancel($cancelled);

            $installments = Installment::where('sale_id', $credit->id)->orderBy('number')->get();
            app(InstallmentService::class)->pay($installments[0], now(), 'pix');
            app(ExchangeService::class)->exchange($credit->fresh(), [$credit->items()->first()->id => 1], [['product_id' => $b->id, 'quantity' => 1, 'unit_price' => 80]], 'parcelas', null, 'Trocou');

            Setting::put('catalog_enabled', '1');
            $this->admin->company->update(['catalog_slug' => 'loja-completa']);

            $this->ids = [
                'sale' => $credit->id, 'cash' => $cash->id, 'cancelled' => $cancelled->id, 'product' => $a->id,
                'customer' => $customer->id, 'installment' => $installments[1]->id, 'category' => $category->id,
                'code' => $customer->fresh()->ensureAccessCode(),
            ];
        });
        auth()->logout();
    }

    private function paths(): array
    {
        $i = $this->ids;

        return [
            'todos' => [
                '/dashboard', '/dashboard?periodo=hoje', '/dashboard?periodo=7dias', '/dashboard?periodo=ano', '/dashboard?periodo=mes_anterior',
                '/sales', '/sales?periodo=ano&status=cancelada', '/sales?q=clara', '/sales/create', "/sales/{$i['sale']}", "/sales/{$i['cash']}", "/sales/{$i['cancelled']}",
                "/sales/{$i['sale']}/recibo", "/sales/{$i['sale']}/troca", "/sales/{$i['cash']}/troca",
                '/customers', '/customers?q=clara', '/customers/create', "/customers/{$i['customer']}", "/customers/{$i['customer']}/edit",
                '/products', '/products?q=vest', '/products?filtro=repor', '/products/create', "/products/{$i['product']}", "/products/{$i['product']}/edit",
                '/estoque', '/etiquetas', "/etiquetas?ids={$i['product']}", "/etiquetas/imprimir?qty[{$i['product']}]=3&layout=a4-21&skip=2",
                "/etiquetas/imprimir?qty[{$i['product']}]=1&layout=termica-33x22", '/notificacoes', '/buscar?q=ves', "/sales/{$i['sale']}/edit",
                '/categories', "/categories/{$i['category']}/edit", '/products/importar', '/products/importar/modelo',
            ],
            'admin' => [
                '/financeiro', '/financeiro?periodo=ano', '/relatorios', '/relatorios?periodo=ano', '/vendedores', '/configuracoes', '/configuracoes/recebimentos',
                '/configuracoes/nota-fiscal', '/configuracoes/catalogo', '/assinatura', '/equipe', '/auditoria', '/exportar', '/exportar/tudo', '/exportar/clientes',
                '/plataforma', '/plataforma/erros', '/plataforma/sugestoes',
            ],
            'publico' => ['/', '/termos', '/privacidade', '/login', '/criar-conta', '/esqueci-minha-senha', '/cliente', '/loja/loja-completa', '/loja/loja-completa?p='.$i['product'], '/up'],
            'cliente' => ['/cliente/minha-area', "/cliente/compras/{$i['sale']}/comprovante"],
        ];
    }

    private function open(string $path, array $allowed = [200, 302]): void
    {
        $response = $this->get($path);
        $status = $response->getStatusCode();

        $this->assertContains($status, $allowed, "{$path} respondeu {$status}".($status >= 500 ? ': '.($response->exception?->getMessage() ?? '') : ''));
    }

    public function test_administrador_abre_todas_as_telas(): void
    {
        $paths = $this->paths();
        $this->actingAs($this->admin);

        foreach ([...$paths['todos'], ...$paths['admin']] as $path) {
            $this->open($path);
        }
    }

    public function test_funcionario_abre_as_telas_dele_e_e_barrado_nas_outras(): void
    {
        $paths = $this->paths();
        $this->actingAs($this->employee);

        foreach ($paths['todos'] as $path) {
            $this->open($path);
        }
        foreach ($paths['admin'] as $path) {
            $this->open($path, [302, 403, 404]);
        }
    }

    public function test_visitante_e_cliente_abrem_as_paginas_publicas(): void
    {
        $paths = $this->paths();

        foreach ($paths['publico'] as $path) {
            $this->open($path);
        }
        foreach ([...$paths['todos'], ...$paths['admin']] as $path) {
            $this->open($path, [302]);
        }

        $this->post('/cliente', ['code' => $this->ids['code']])->assertRedirect(route('portal.home'));
        foreach ($paths['cliente'] as $path) {
            $this->open($path);
        }
    }
}
