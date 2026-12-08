<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\OnlinePayment;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\CompanyProvisioner;
use App\Services\InstallmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Erros encontrados na revisão do código: cada teste trava um deles. */
class RevisaoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'app.url' => 'https://meucash.test']);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja Revisão'], ['name' => 'Dona', 'email' => 'dona@loja.com']);
    }

    private function in(callable $fn): mixed
    {
        return tenant()->run($this->admin->company, $fn);
    }

    /** @return array{0: Customer, 1: Sale} */
    private function crediario(): array
    {
        [$customer, $product] = $this->in(fn () => [
            Customer::create(['name' => 'Carla', 'whatsapp' => '99999990000', 'email' => 'carla@gmail.com']),
            Product::create(['name' => 'Fone', 'purchase_price' => 50, 'sale_price' => 200, 'initial_quantity' => 5, 'quantity' => 5, 'status' => 'disponivel']),
        ]);

        $this->actingAs($this->admin)->post('/sales', [
            'customer_id' => $customer->id, 'sale_date' => now()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => '200']],
            'payment_method' => 'parcelado', 'down_payment' => '0', 'down_payment_method' => 'pix',
            'installments_count' => 2, 'first_due_date' => now()->addDays(10)->toDateString(),
        ])->assertSessionHasNoErrors();

        return [$customer->fresh(), $this->in(fn () => Sale::latest('id')->first())];
    }

    public function test_parcela_nao_e_paga_duas_vezes_por_dois_cliques_ao_mesmo_tempo(): void
    {
        [, $sale] = $this->crediario();

        $this->in(function () use ($sale) {
            // Duas requisições carregaram a mesma parcela ainda em aberto.
            $first = Installment::where('sale_id', $sale->id)->orderBy('number')->first();
            $second = Installment::find($first->id);
            $service = app(InstallmentService::class);

            $service->pay($first, now(), 'pix');

            try {
                $service->pay($second, now(), 'dinheiro');
                $this->fail('A segunda baixa deveria ser recusada.');
            } catch (\RuntimeException $e) {
                $this->assertSame('Esta parcela não está em aberto.', $e->getMessage());
            }

            $this->assertSame(1, Payment::where('installment_id', $first->id)->count());
            $this->assertEquals(100, (float) \App\Models\FinancialTransaction::where('origin', 'parcela')->sum('amount'));
        });
    }

    public function test_codigo_da_venda_continua_depois_de_99999(): void
    {
        [, $sale] = $this->crediario();
        $this->in(function () use ($sale) {
            $sale->update(['code' => 'V99999']);
            Sale::create(['sale_date' => now()->toDateString(), 'subtotal' => 1, 'total' => 1, 'payment_method' => 'pix', 'status' => 'concluida', 'code' => 'V100000']);
        });

        $product = $this->in(fn () => Product::first());
        $this->post('/sales', ['sale_date' => now()->toDateString(), 'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => '200']], 'payment_method' => 'pix'])->assertSessionHasNoErrors();

        $this->assertSame('V100001', $this->in(fn () => Sale::latest('id')->value('code')));
    }

    public function test_venda_com_parcela_em_aberto_nao_fica_sem_cliente(): void
    {
        [$customer, $sale] = $this->crediario();

        $this->put("/sales/{$sale->id}", ['customer_id' => '', 'sale_date' => now()->toDateString()])->assertSessionHasErrors('customer_id');
        $this->assertSame($customer->id, $this->in(fn () => Installment::where('sale_id', $sale->id)->first()->customer_id));

        $this->put("/sales/{$sale->id}", ['customer_id' => $customer->id, 'sale_date' => now()->toDateString(), 'notes' => 'ok'])->assertSessionHasNoErrors();
    }

    public function test_pix_antigo_com_valor_diferente_da_parcela_nao_da_baixa_sozinho(): void
    {
        [$customer, $sale] = $this->crediario();
        Http::fake(['api.mercadopago.com/users/me' => Http::response(['id' => 1, 'email' => 'mp@loja.com'])]);
        $this->put('/configuracoes/recebimentos', ['access_token' => 'APP_USR-123-abc'])->assertSessionHasNoErrors();

        $installment = $this->in(fn () => Installment::where('sale_id', $sale->id)->orderBy('number')->first());
        auth()->logout();
        $this->post('/cliente', ['code' => $customer->access_code]);

        Http::fake([
            'api.mercadopago.com/v1/payments' => Http::response(['id' => 900, 'status' => 'pending', 'point_of_interaction' => ['transaction_data' => ['qr_code' => 'PIX100']]], 201),
            'api.mercadopago.com/v1/payments/900' => Http::response(['id' => 900, 'status' => 'approved', 'external_reference' => 'parcela-1', 'transaction_amount' => 100.0]),
        ]);
        $this->post("/cliente/parcelas/{$installment->id}/pix")->assertRedirect();

        // Depois do Pix gerado, uma troca mudou o valor da parcela. O cliente paga o QR Code antigo.
        $this->in(fn () => $installment->update(['amount' => 60]));
        $this->postJson('/webhooks/mercadopago/loja/'.$this->admin->company_id, ['type' => 'payment', 'data' => ['id' => '900']])->assertOk();

        $this->in(function () use ($installment) {
            $this->assertTrue(Installment::find($installment->id)->isOpen());
            $this->assertSame('pago', OnlinePayment::first()->status);
            $this->assertSame(0, Payment::where('installment_id', $installment->id)->count());
            $this->assertTrue(AppNotification::where('title', 'Pix recebido com valor diferente da parcela')->exists());
        });
    }

    public function test_pagina_de_erro_fala_com_o_usuario_e_nao_com_o_programador(): void
    {
        $this->get('/pagina-que-nao-existe')
            ->assertNotFound()
            ->assertSee('Página não encontrada')
            ->assertSee('Ir para o início')
            ->assertDontSee('storage/logs');

        $html = view('errors.500')->render();
        $this->assertStringNotContainsString('storage/logs', $html);
        $this->assertStringNotContainsString('laravel.log', $html);
    }

    public function test_foto_de_outra_loja_nao_abre_nem_com_subpasta(): void
    {
        $admin = \App\Models\User::first() ?? app(\App\Services\CompanyProvisioner::class)->create(['name' => 'Loja X'], ['name' => 'X', 'email' => 'x@x.com']);
        \Illuminate\Support\Facades\Storage::fake('public');
        $other = $admin->company_id + 1;
        \Illuminate\Support\Facades\Storage::disk('public')->put("products/{$other}/sub/a.jpg", 'x');
        \Illuminate\Support\Facades\Storage::disk('public')->put("products/{$admin->company_id}/b.jpg", 'x');

        $this->actingAs($admin)->get("/fotos/products/{$other}/sub/a.jpg")->assertNotFound();
        $this->get("/fotos/products/{$admin->company_id}/b.jpg")->assertOk();
    }

    public function test_venda_com_data_no_futuro_ou_vencimento_antes_da_venda_e_recusada(): void
    {
        $admin = \App\Models\User::first() ?? app(\App\Services\CompanyProvisioner::class)->create(['name' => 'Loja X'], ['name' => 'X', 'email' => 'x@x.com']);
        $this->actingAs($admin)->post('/sales', [
            'sale_date' => now()->addYears(3)->toDateString(), 'payment_method' => 'pix',
            'items' => [['description' => 'Peça', 'quantity' => 1, 'unit_price' => '10']],
        ])->assertSessionHasErrors('sale_date');

        $this->post('/sales', [
            'sale_date' => now()->toDateString(), 'payment_method' => 'parcelado', 'installments_count' => 2,
            'first_due_date' => now()->subMonth()->toDateString(),
            'items' => [['description' => 'Peça', 'quantity' => 1, 'unit_price' => '10']],
        ])->assertSessionHasErrors('first_due_date');
    }

    public function test_painel_mostra_o_que_fazer_hoje(): void
    {
        $admin = \App\Models\User::first() ?? app(\App\Services\CompanyProvisioner::class)->create(['name' => 'Loja X'], ['name' => 'X', 'email' => 'x@x.com']);
        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertSee('Hoje na sua loja')
            ->assertSee('Cadastre o primeiro produto');

        tenant()->run($admin->company, function () {
            $c = \App\Models\Customer::create(['name' => 'Joana Lima', 'whatsapp' => '99991112222']);
            $p = \App\Models\Product::create(['name' => 'Vestido', 'purchase_price' => 50, 'sale_price' => 100, 'initial_quantity' => 1, 'quantity' => 1, 'status' => 'disponivel']);
            $sale = \App\Models\Sale::create(['code' => 'V00001', 'customer_id' => $c->id, 'sale_date' => today(), 'payment_method' => 'parcelado', 'subtotal' => 100, 'total' => 100, 'status' => 'concluida']);
            \App\Models\Installment::create(['sale_id' => $sale->id, 'customer_id' => $c->id, 'number' => 1, 'total_count' => 2, 'amount' => 50, 'due_date' => today(), 'status' => 'pendente']);
            \App\Models\Installment::create(['sale_id' => $sale->id, 'customer_id' => $c->id, 'number' => 2, 'total_count' => 2, 'amount' => 50, 'due_date' => today()->subDays(3), 'status' => 'pendente']);
        });

        $this->get('/dashboard')->assertOk()
            ->assertSee('1 parcela vence hoje')
            ->assertSee('Joana Lima')
            ->assertSee('tipo=vence_hoje', false)
            ->assertSee('1 parcela atrasada');
    }
}
