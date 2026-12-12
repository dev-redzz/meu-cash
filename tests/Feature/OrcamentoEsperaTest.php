<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductWait;
use App\Models\Quote;
use App\Models\Sale;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrcamentoEsperaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja Teste'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
    }

    private function in(callable $fn): mixed
    {
        return tenant()->run($this->admin->company, $fn);
    }

    private function produto(string $name, int $qty, float $price = 100): Product
    {
        return $this->in(fn () => Product::create(['name' => $name, 'purchase_price' => $price / 2, 'sale_price' => $price, 'initial_quantity' => max(1, $qty), 'quantity' => $qty, 'status' => $qty > 0 ? 'disponivel' : 'vendido']));
    }

    public function test_orcamento_vira_venda(): void
    {
        $vestido = $this->produto('Vestido midi', 3, 159.90);
        $cliente = $this->in(fn () => Customer::create(['name' => 'Carla Souza', 'whatsapp' => '99988887777']));

        $this->actingAs($this->admin)->get('/orcamentos/create')->assertOk()->assertSee('Vestido midi');
        $this->post('/orcamentos', ['customer_id' => $cliente->id, 'valid_until' => today()->addDays(7)->toDateString(), 'discount' => '9,90',
            'items' => [['product_id' => $vestido->id, 'quantity' => 2, 'unit_price' => '159,90'], ['description' => 'Ajuste de barra', 'quantity' => 1, 'unit_price' => '20,00']]])
            ->assertRedirect();

        $quote = $this->in(fn () => Quote::with('items')->first());
        $this->assertSame('O00001', $quote->code);
        $this->assertEquals(329.90, (float) $quote->total);
        $this->assertCount(2, $quote->items);

        $this->get("/orcamentos/{$quote->id}")->assertOk()->assertSee('Virar venda')->assertSee('Total: R$ 329,90');
        $wa = $this->get("/orcamentos/{$quote->id}/whatsapp");
        $this->assertStringStartsWith('https://wa.me/5599988887777?text=', $wa->headers->get('Location'));
        $this->assertStringContainsString(rawurlencode('2x Vestido midi'), $wa->headers->get('Location'));
        $this->assertNotNull($quote->fresh()->sent_at);

        // Virar venda: abre a venda preenchida.
        $this->get("/sales/create?orcamento={$quote->id}")->assertOk()->assertSee('Venda do orçamento')->assertSee('name="quote_id" value="'.$quote->id.'"', false)->assertSee('Ajuste de barra');

        $this->post('/sales', ['quote_id' => $quote->id, 'customer_id' => $cliente->id, 'sale_date' => today()->toDateString(), 'payment_method' => 'pix', 'discount' => '9,90',
            'items' => [['product_id' => $vestido->id, 'quantity' => 2, 'unit_price' => '159,90'], ['description' => 'Ajuste de barra', 'quantity' => 1, 'unit_price' => '20,00']]])
            ->assertRedirect();

        $quote->refresh();
        $this->assertSame('convertido', $quote->status);
        $this->assertNotNull($quote->sale_id);
        $this->assertSame(1, $vestido->fresh()->quantity);
        $this->get('/orcamentos?status=convertidos')->assertSee('O00001');
        $this->get("/orcamentos/{$quote->id}")->assertDontSee('Virar venda')->assertSee('Ver venda');
    }

    public function test_orcamento_sem_cadastro_recusar_vencer_e_reabrir(): void
    {
        $this->actingAs($this->admin)->post('/orcamentos', ['valid_until' => today()->addDays(3)->toDateString(), 'items' => [['description' => 'Película', 'quantity' => 1, 'unit_price' => '30']]])
            ->assertSessionHasErrors('customer_name');
        $this->post('/orcamentos', ['customer_name' => 'Pedro', 'customer_phone' => '(99) 99111-2222', 'valid_until' => today()->addDays(3)->toDateString(),
            'items' => [['description' => 'Película', 'quantity' => 1, 'unit_price' => '30']]])->assertRedirect();
        $quote = $this->in(fn () => Quote::first());
        $this->assertSame('99991112222', $quote->customer_phone);

        $this->post("/orcamentos/{$quote->id}/recusar")->assertRedirect();
        $this->assertSame('recusado', $quote->fresh()->status);
        $this->post("/orcamentos/{$quote->id}/reabrir");
        $this->assertSame('aberto', $quote->fresh()->status);

        $quote->update(['valid_until' => today()->subDay()]);
        $this->get('/orcamentos')->assertDontSee('O00001');
        $this->get('/orcamentos?status=vencidos')->assertSee('O00001')->assertSee('Vencido');
        $this->delete("/orcamentos/{$quote->id}")->assertRedirect('/orcamentos');
        $this->assertSame(0, $this->in(fn () => Quote::count()));
    }

    public function test_me_avisa_quando_chegar(): void
    {
        $tenis = $this->produto('Tênis branco 38', 0, 199);
        $ana = $this->in(fn () => Customer::create(['name' => 'Ana Lima', 'whatsapp' => '99988880000']));

        $this->actingAs($this->admin)->get("/products/{$tenis->id}")->assertSee('Me avisa quando chegar');
        $this->post("/products/{$tenis->id}/espera", ['customer_id' => $ana->id, 'note' => 'quer preto'])->assertRedirect();
        $this->post("/products/{$tenis->id}/espera", ['customer_id' => $ana->id])->assertSessionHas('error');
        $this->post("/products/{$tenis->id}/espera", ['name' => 'Bruna Alves', 'phone' => '(99) 98111-0000'])->assertRedirect();
        $this->assertSame(2, $this->in(fn () => ProductWait::count()));

        // Sem estoque, não aparece em "Hoje"; quando repõe, aparece.
        $this->get('/dashboard')->assertDontSee('Chegou Tênis branco 38');
        $tenis->update(['quantity' => 6, 'status' => 'disponivel']);
        $this->get('/dashboard')->assertSee('Chegou Tênis branco 38')->assertSee('Ana e Bruna estão esperando');

        $wait = $this->in(fn () => ProductWait::where('name', 'Ana Lima')->first());
        $res = $this->get("/espera/{$wait->id}/avisar");
        $this->assertStringStartsWith('https://wa.me/5599988880000?text=', $res->headers->get('Location'));
        $this->assertStringContainsString(rawurlencode('Chegou o Tênis branco 38'), $res->headers->get('Location'));
        $this->assertNotNull($wait->fresh()->notified_at);
        $this->get('/dashboard')->assertSee('Bruna está esperando');

        $bruna = $this->in(fn () => ProductWait::where('name', 'Bruna Alves')->first());
        $this->delete("/espera/{$bruna->id}")->assertRedirect();
        $this->get('/dashboard')->assertDontSee('Chegou Tênis branco 38');
    }

    public function test_outra_loja_nao_ve(): void
    {
        $p = $this->produto('Bolsa', 0);
        $this->actingAs($this->admin)->post("/products/{$p->id}/espera", ['name' => 'Joana', 'phone' => '99999990000']);
        $this->post('/orcamentos', ['customer_name' => 'Pedro', 'valid_until' => today()->addDay()->toDateString(), 'items' => [['description' => 'X', 'quantity' => 1, 'unit_price' => '10']]]);
        $quote = $this->in(fn () => Quote::first());
        $wait = $this->in(fn () => ProductWait::first());

        $outra = app(CompanyProvisioner::class)->create(['name' => 'Outra'], ['name' => 'Beto', 'email' => 'beto@loja.com']);
        $this->actingAs($outra)->get("/orcamentos/{$quote->id}")->assertNotFound();
        $this->get("/espera/{$wait->id}/avisar")->assertNotFound();
        $this->get("/sales/create?orcamento={$quote->id}")->assertOk()->assertDontSee('Venda do orçamento');
        $this->post("/products/{$p->id}/espera", ['name' => 'X'])->assertNotFound();
    }
}
