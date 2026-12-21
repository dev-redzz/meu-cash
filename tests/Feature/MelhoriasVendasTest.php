<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MelhoriasVendasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $seller;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
        tenant()->set($this->admin->company);
        $this->seller = User::create(['company_id' => $this->admin->company_id, 'name' => 'Bruna', 'email' => 'bruna@loja.com', 'password' => 'senhaBoa123', 'role' => 'funcionario', 'active' => true, 'commission_rate' => 3]);
        $this->product = Product::create(['name' => 'Fone', 'purchase_price' => 50, 'sale_price' => 100, 'initial_quantity' => 10, 'quantity' => 10, 'status' => 'disponivel']);
        Setting::put('max_discount', '10');
        tenant()->set(null);
    }

    private function in(callable $fn): mixed
    {
        return tenant()->run($this->admin->company, $fn);
    }

    private function sale(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/sales', $extra + [
            'sale_date' => now()->toDateString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => '100,00']],
            'payment_method' => 'pix',
        ]);
    }

    public function test_varias_formas_de_pagamento(): void
    {
        $this->actingAs($this->admin)->sale(['splits' => [
            ['method' => 'dinheiro', 'amount' => '50,00'], ['method' => 'pix', 'amount' => '30,00'], ['method' => 'credito', 'amount' => '120,00'],
        ], 'card_installments' => 3])->assertSessionHasNoErrors();

        $sale = $this->in(fn () => Sale::latest('id')->first());
        $this->assertSame('credito', $sale->payment_method->value);
        $this->assertSame(3, $sale->card_installments);
        $this->assertCount(3, $sale->payment_split);
        $this->assertEqualsCanonicalizing(['dinheiro', 'pix', 'credito'], $this->in(fn () => Payment::where('sale_id', $sale->id)->get()->map(fn ($p) => $p->payment_method->value)->all()));
        $this->assertEquals(200, $this->in(fn () => Payment::where('sale_id', $sale->id)->sum('amount')));
        $this->get("/sales/{$sale->id}")->assertOk()->assertSee('Cartão em 3x')->assertSee('Alterações desta venda');
    }

    public function test_desconto_acima_do_limite_precisa_de_aprovacao(): void
    {
        $this->actingAs($this->seller)->sale(['discount' => '30,00'])->assertSessionHasErrors('discount');

        $id = $this->postJson('/aprovacoes/desconto', ['percent' => 15, 'amount' => 30, 'total' => 170, 'customer' => 'Carla'])->assertOk()->json('id');
        $this->getJson("/aprovacoes/{$id}/status")->assertJson(['status' => 'pendente']);

        $this->actingAs($this->admin)->get('/aprovacoes')->assertOk()->assertSee('Desconto de 15,0%');
        $this->post("/aprovacoes/{$id}/aprovar")->assertRedirect();

        $this->actingAs($this->seller)->getJson("/aprovacoes/{$id}/status")->assertJson(['status' => 'aprovado', 'by' => 'Ana']);
        $this->sale(['discount' => '30,00', 'approval_id' => $id])->assertSessionHasNoErrors();
        $sale = $this->in(fn () => Sale::latest('id')->first());
        $this->assertEquals(30, $sale->discount);
        // A mesma aprovação não serve duas vezes.
        $this->sale(['discount' => '30,00', 'approval_id' => $id])->assertSessionHasErrors('discount');
        $this->get("/sales/{$sale->id}")->assertSee('aprovado por Ana');
    }

    public function test_funcionario_pede_cancelamento_e_dono_aprova(): void
    {
        $this->actingAs($this->seller)->sale()->assertSessionHasNoErrors();
        $sale = $this->in(fn () => Sale::latest('id')->first());

        $this->post("/sales/{$sale->id}/pedir-cancelamento", ['reason' => 'cliente desistiu'])->assertRedirect();
        $approval = $this->in(fn () => Approval::first());
        $this->assertSame('cancelamento', $approval->type);

        $this->actingAs($this->admin)->post("/aprovacoes/{$approval->id}/aprovar")->assertRedirect();
        $this->assertSame('cancelada', $sale->fresh()->status->value);
        $this->assertSame(10, $this->product->fresh()->quantity);
    }

    public function test_pos_venda_aparece_no_hoje(): void
    {
        $c = $this->in(fn () => Customer::create(['name' => 'Carla Souza', 'whatsapp' => '99981234567']));
        $this->actingAs($this->admin)->post('/sales', [
            'customer_id' => $c->id, 'sale_date' => now()->subDays(3)->toDateString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => '100,00']],
            'payment_method' => 'pix', 'followup' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame(now()->toDateString(), $this->in(fn () => Sale::latest('id')->first()->followup_at->toDateString()));
        $this->get('/dashboard')->assertSee('Pós-venda: Carla Souza')->assertSee('wa.me', false);
    }

    public function test_tela_de_venda_mostra_simulador_e_sobra(): void
    {
        $this->actingAs($this->seller)->get('/sales/create')->assertOk()
            ->assertSee('Simular cartão')->assertSee('Quanto sobra desta venda')->assertSee('Pagar em mais de uma forma')->assertSee('Deixar em espera');
    }
}
