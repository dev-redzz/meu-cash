<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductEvent;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MelhoriasProdutosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
    }

    private function in(callable $fn): mixed
    {
        return tenant()->run($this->admin->company, $fn);
    }

    private function cadastrar(): Product
    {
        $this->actingAs($this->admin)->post('/products', [
            'name' => 'Fone TWS', 'purchase_price' => '50,00', 'sale_price' => '89,90', 'quantity' => 10, 'status' => 'disponivel', 'barcode' => '7891234567895',
        ])->assertSessionHasNoErrors();

        return $this->in(fn () => Product::latest('id')->first());
    }

    public function test_historico_perda_preco_e_lucro_liquido(): void
    {
        $p = $this->cadastrar();
        $this->post("/products/{$p->id}/repor", ['quantity' => 5, 'unit_cost' => '52,00', 'register_cash' => 0])->assertRedirect();
        $this->post("/products/{$p->id}/perda", ['loss_quantity' => 2, 'loss_reason' => 'danificado', 'loss_note' => 'caixa amassada'])->assertRedirect();
        $this->assertSame(13, $p->fresh()->quantity);

        $this->put("/products/{$p->id}", [
            'name' => 'Fone TWS', 'purchase_price' => '50,67', 'sale_price' => '94,90', 'quantity' => 13, 'status' => 'disponivel',
        ])->assertSessionHasNoErrors();

        $types = $this->in(fn () => ProductEvent::where('product_id', $p->id)->pluck('type')->all());
        $this->assertSame(['cadastro', 'entrada', 'perda', 'preco'], $types);

        $this->post('/sales', ['sale_date' => now()->toDateString(), 'items' => [['product_id' => $p->id, 'quantity' => 2, 'unit_price' => '94,90']], 'payment_method' => 'credito'])->assertSessionHasNoErrors();

        $r = $this->get("/products/{$p->id}")->assertOk();
        $r->assertSee('Histórico do produto')->assertSee('Perda · Danificado / quebrou')->assertSee('Entrada de mercadoria')->assertSee('Vendido')
          ->assertSee('Preço alterado')->assertSee('Lucro líquido por unidade')->assertSee('O estoque dura')->assertSee('Histórico de preço');
    }

    public function test_perda_nao_passa_do_estoque(): void
    {
        $p = $this->cadastrar();
        $this->post("/products/{$p->id}/perda", ['loss_quantity' => 50, 'loss_reason' => 'sumiu'])->assertRedirect();
        $this->assertSame(0, $p->fresh()->quantity);
        $this->assertSame('vendido', $p->fresh()->status->value);
    }

    public function test_inventario_ajusta_so_o_contado(): void
    {
        $p = $this->cadastrar();
        $outro = $this->in(fn () => Product::create(['name' => 'Cabo', 'purchase_price' => 5, 'sale_price' => 15, 'initial_quantity' => 4, 'quantity' => 4, 'status' => 'disponivel']));

        $this->get('/estoque/inventario')->assertOk()->assertSee('Contar pelo leitor')->assertSee('7891234567895');
        $this->post('/estoque/inventario', ['counts' => [$p->id => 8]])->assertRedirect('/estoque');

        $this->assertSame(8, $p->fresh()->quantity);
        $this->assertSame(4, $outro->fresh()->quantity);
        $this->assertSame(-2, $this->in(fn () => ProductEvent::where('product_id', $p->id)->where('type', 'ajuste')->value('quantity')));
        $this->get('/estoque')->assertOk()->assertSee('Fazer inventário');
    }

    public function test_taxas_da_maquininha_nas_configuracoes(): void
    {
        $this->actingAs($this->admin)->get('/configuracoes')->assertOk()->assertDontSee('Taxas da maquininha');
        $this->get('/ferramentas/maquininha')->assertOk()->assertSee('Quanto a maquininha cobra')->assertSee('Ferramentas de vendas');
        $this->put('/ferramentas/maquininha', ['card_fee_debit' => '1,50', 'card_fee_credit' => '3,00', 'card_fee_installment' => '1,00'])->assertRedirect();
        $this->assertEquals(1.5, tenant()->run($this->admin->company, fn () => \App\Support\CardFees::debit()));
        $this->get('/ferramentas/regras-de-venda')->assertOk()->assertSee('Desconto com aprovação');
        $this->put('/ferramentas/regras-de-venda', ['max_discount' => 15, 'followup_days' => 5, 'whatsapp_template_posvenda' => 'Oi {cliente}!'])->assertRedirect();
        $this->assertSame('15', tenant()->run($this->admin->company, fn () => \App\Models\Setting::get('max_discount')));
    }
}
