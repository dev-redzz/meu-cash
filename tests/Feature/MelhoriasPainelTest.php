<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MelhoriasPainelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
    }

    private function produto(array $extra = []): Product
    {
        return tenant()->run($this->admin->company, fn () => Product::create($extra + ['name' => 'Capinha', 'purchase_price' => 10, 'sale_price' => 30, 'initial_quantity' => 5, 'quantity' => 5, 'status' => 'disponivel']));
    }

    private function vender(Product $p, string $date, string $price = '30,00'): void
    {
        $this->actingAs($this->admin)->post('/sales', [
            'sale_date' => $date,
            'items' => [['product_id' => $p->id, 'quantity' => 1, 'unit_price' => $price]],
            'payment_method' => 'pix',
        ])->assertSessionHasNoErrors();
    }

    public function test_resumo_em_uma_frase_e_grafico_com_link(): void
    {
        $p = $this->produto();
        $this->vender($p, now()->subMonthNoOverflow()->startOfMonth()->toDateString());
        $this->vender($p, now()->startOfMonth()->toDateString(), '60,00');

        $r = $this->actingAs($this->admin)->get('/dashboard')->assertOk();
        $r->assertSee('A loja está crescendo', false);
        $r->assertSee('periodo=personalizado', false);
    }

    public function test_precisa_de_atencao_e_parados(): void
    {
        $parado = $this->produto(['name' => 'Cabo antigo', 'min_stock' => 10]);
        $parado->forceFill(['created_at' => now()->subDays(90)])->save();
        $vendido = $this->produto(['name' => 'Fone novo']);
        $vendido->forceFill(['created_at' => now()->subDays(90)])->save();
        $this->vender($vendido, now()->toDateString());

        $r = $this->actingAs($this->admin)->get('/dashboard')->assertOk();
        $r->assertSee('Precisa de atenção')->assertSee('Estoque baixo')->assertSee('Parados há 60 dias ou mais');

        $this->get('/products?parados=60')->assertOk()->assertSee('Cabo antigo')->assertDontSee('Fone novo');
    }

    public function test_personalizar_esconde_quadros(): void
    {
        $this->produto(['min_stock' => 10]);
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('Mais vendidos')->assertSee('Precisa de atenção');

        $this->put('/dashboard/personalizar', ['blocks' => ['hoje', 'cobrancas']])->assertRedirect('/dashboard');
        $this->assertEqualsCanonicalizing(['resumo', 'atencao', 'vendidos', 'pagamentos', 'recentes', 'movimentacoes'], $this->admin->fresh()->dashboard_hidden);

        $r = $this->get('/dashboard')->assertOk();
        $r->assertDontSee('<h2 class="panel-title">Mais vendidos</h2>', false)->assertDontSee('id="attention-title"', false)->assertSee('Cobranças');
    }
}
