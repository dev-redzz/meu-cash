<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MelhoriasFinanceiroTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
        $this->product = tenant()->run($this->admin->company, fn () => Product::create(['name' => 'Fone', 'purchase_price' => 50, 'sale_price' => 100, 'initial_quantity' => 20, 'quantity' => 20, 'status' => 'disponivel']));
    }

    private function vender(string $method, int $qty = 1, array $extra = []): void
    {
        $this->actingAs($this->admin)->post('/sales', $extra + [
            'sale_date' => now()->toDateString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => $qty, 'unit_price' => '100,00']],
            'payment_method' => $method,
        ])->assertSessionHasNoErrors();
    }

    public function test_caixa_abre_retira_e_fecha_com_diferenca(): void
    {
        $this->actingAs($this->admin)->post('/caixa/abrir', ['opening_amount' => '100,00'])->assertRedirect();
        $this->vender('dinheiro', 2);
        $this->vender('pix');
        $this->post('/caixa/movimento', ['type' => 'sangria', 'amount' => '150,00', 'note' => 'banco'])->assertRedirect();

        $this->get('/caixa')->assertOk()->assertSee('Esperado na gaveta')->assertSee('R$ 150,00');
        $this->post('/caixa/fechar', ['counts' => ['dinheiro' => '140,00', 'pix' => '100,00']])->assertRedirect();

        $session = tenant()->run($this->admin->company, fn () => CashSession::first());
        $this->assertEquals(150, $session->expected_amount);
        $this->assertEquals(-10, $session->difference());
        $this->assertTrue(tenant()->run($this->admin->company, fn () => FinancialTransaction::where('description', 'Diferença no fechamento do caixa')->where('amount', 10)->exists()));
        $this->get('/caixa')->assertSee('Abrir o caixa')->assertSee('− R$ 10,00', false);
    }

    public function test_financeiro_mostra_taxas_lucro_liquido_previsao_e_atrasos(): void
    {
        \App\Models\Setting::query();
        $this->vender('credito', 1, ['card_installments' => 3]);
        $c = tenant()->run($this->admin->company, fn () => Customer::create(['name' => 'Carla']));
        $this->vender('parcelado', 1, ['customer_id' => $c->id, 'down_payment' => '0,00', 'installments_count' => 2, 'first_due_date' => now()->toDateString()]);

        $r = $this->get('/financeiro')->assertOk();
        // Crédito 3x: 3,49 + 2 × 1,5 = 6,49% de R$ 100.
        $r->assertSee('Taxas do cartão')->assertSee('− R$ 6,49', false)->assertSee('Lucro líquido')->assertSee('Caixa dos próximos 30 dias')->assertSee('Quem está atrasado');

        $this->get('/relatorios/pdf?tipo=resumo')->assertOk();
    }
}
