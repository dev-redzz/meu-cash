<?php

namespace Tests\Feature;

use App\Mail\DailySummaryMail;
use App\Models\AppNotification;
use App\Models\CatalogOrder;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\CompanyProvisioner;
use App\Services\DailySummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class HojeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Boutique da Ana'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
    }

    private function in(callable $fn): mixed
    {
        return tenant()->run($this->admin->company, $fn);
    }

    private function parcelaHoje(): Installment
    {
        return $this->in(function () {
            $c = Customer::create(['name' => 'Mariana Costa', 'whatsapp' => '99991112222']);
            $sale = Sale::create(['code' => 'V00001', 'customer_id' => $c->id, 'sale_date' => today(), 'payment_method' => 'parcelado', 'subtotal' => 100, 'total' => 100, 'status' => 'concluida']);

            return Installment::create(['sale_id' => $sale->id, 'customer_id' => $c->id, 'number' => 1, 'total_count' => 1, 'amount' => 66.58, 'due_date' => today(), 'status' => 'pendente']);
        });
    }

    public function test_marcar_como_feito_e_lembrete_aparece_como_lembrado(): void
    {
        $installment = $this->parcelaHoje();
        $this->in(fn () => Product::create(['name' => 'Fone', 'purchase_price' => 10, 'sale_price' => 20, 'initial_quantity' => 5, 'quantity' => 1, 'min_stock' => 2, 'status' => 'disponivel']));

        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSee('Lembrar Mariana Costa')
            ->assertSee('0 de 2 feitas');

        $this->postJson('/hoje/feito', ['key' => 'low', 'done' => true])->assertOk();
        $this->get('/dashboard')->assertSee('1 de 2 feitas')->assertSee('Feito '.now()->format('H:'), false);

        // Mandou o lembrete pelo WhatsApp: marcado sozinho, com a hora.
        $this->get("/installments/{$installment->id}/whatsapp?tipo=vence_hoje")->assertRedirect();
        $this->get('/dashboard')->assertSee('Tudo feito por hoje.')->assertSee('Lembrado '.now()->format('H:'), false);

        $this->postJson('/hoje/feito', ['key' => 'low', 'done' => false])->assertOk();
        $this->get('/dashboard')->assertSee('1 de 2 feitas');
        $this->postJson('/hoje/feito', ['key' => 'bad key!', 'done' => true])->assertStatus(422);
    }

    public function test_meta_do_mes_na_folhinha(): void
    {
        $this->in(fn () => Setting::put('monthly_goal', '12000'));
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSee('na meta do mês')
            ->assertSee('today-goal-pace', false)
            ->assertSee('Atrás do ritmo.');

        $this->in(fn () => Setting::put('monthly_goal', '0'));
        $this->get('/dashboard')->assertSee('Definir a meta de vendas do mês');
    }

    public function test_pedido_da_loja_online_vira_venda(): void
    {
        [$vestido, $bolsa] = $this->in(function () {
            Setting::put('catalog_enabled', '1');
            $this->admin->company->update(['catalog_slug' => 'boutique-da-ana']);

            return [
                Product::create(['name' => 'Vestido', 'purchase_price' => 50, 'sale_price' => 139.9, 'initial_quantity' => 3, 'quantity' => 3, 'status' => 'disponivel']),
                Product::create(['name' => 'Bolsa', 'purchase_price' => 50, 'sale_price' => 99.9, 'initial_quantity' => 1, 'quantity' => 1, 'status' => 'disponivel', 'in_catalog' => false]),
            ];
        });

        $payload = [
            'ref' => 'K7Q2M', 'name' => 'Joana Lima', 'phone' => '(99) 98888-7777', 'delivery' => 'Retirar na loja', 'payment' => 'Pix',
            'items' => [['id' => $vestido->id, 'qty' => 2], ['id' => $bolsa->id, 'qty' => 1], ['id' => 999, 'qty' => 1]],
        ];
        $this->postJson('/loja/boutique-da-ana/pedido', $payload)->assertOk();
        $this->postJson('/loja/boutique-da-ana/pedido', $payload)->assertOk(); // repetido: guarda uma vez só

        $order = $this->in(fn () => CatalogOrder::sole());
        $this->assertCount(1, $order->items); // a bolsa fora do catálogo e o id inexistente são ignorados
        $this->assertSame(279.8, (float) $order->total); // preço do sistema, não o do navegador
        $this->assertSame('99988887777', $order->customer_phone);
        $this->assertSame(1, $this->in(fn () => AppNotification::where('type', 'pedido_loja')->count()));

        $this->actingAs($this->admin)->get('/dashboard')->assertSee('1 pedido da loja online esperando');
        $this->get('/pedidos')->assertOk()->assertSee('Pedido de Joana Lima')->assertSee('#K7Q2M')->assertSee('Confirmar e virar venda');

        $this->post("/pedidos/{$order->id}/confirmar", ['payment_method' => 'pix'])->assertRedirect();
        $sale = $this->in(fn () => Sale::latest('id')->first());
        $this->assertSame(279.8, (float) $sale->total);
        $this->assertSame('Joana Lima', $sale->customer->name);
        $this->assertSame(1, (int) $this->in(fn () => $vestido->fresh()->quantity));
        $this->assertSame('confirmado', $order->fresh()->status);
        $this->assertStringContainsString('K7Q2M', $sale->notes);

        // Confirmar de novo não cria outra venda.
        $this->post("/pedidos/{$order->id}/confirmar", ['payment_method' => 'pix'])->assertSessionHas('error');
        $this->assertSame(1, $this->in(fn () => Sale::count()));
    }

    public function test_pedido_sem_estoque_nao_vira_venda_e_pode_ser_recusado(): void
    {
        $p = $this->in(function () {
            Setting::put('catalog_enabled', '1');
            $this->admin->company->update(['catalog_slug' => 'boutique-da-ana']);

            return Product::create(['name' => 'Vestido', 'purchase_price' => 50, 'sale_price' => 100, 'initial_quantity' => 1, 'quantity' => 1, 'status' => 'disponivel']);
        });
        $this->postJson('/loja/boutique-da-ana/pedido', ['ref' => 'AAAA1', 'items' => [['id' => $p->id, 'qty' => 1]]])->assertOk();
        $order = $this->in(fn () => CatalogOrder::sole());
        $this->in(fn () => $p->update(['quantity' => 0, 'status' => 'vendido']));

        $this->actingAs($this->admin)->post("/pedidos/{$order->id}/confirmar", ['payment_method' => 'pix'])->assertSessionHas('error');
        $this->assertSame('pendente', $order->fresh()->status);

        $this->post("/pedidos/{$order->id}/recusar")->assertSessionHas('success');
        $this->assertSame('recusado', $order->fresh()->status);
        $this->get('/pedidos?status=recusado')->assertSee('Cliente da loja online');
    }

    public function test_resumo_do_dia_por_email_e_whatsapp(): void
    {
        Mail::fake();
        $this->in(function () {
            $this->admin->company->update(['phone' => '(99) 99111-2222']);
            Sale::create(['code' => 'V00009', 'sale_date' => today()->toDateString(), 'payment_method' => 'pix', 'subtotal' => 150, 'total' => 150, 'status' => 'concluida']);
        });

        $this->travelTo(today()->setTime(18, 30));
        $this->assertSame(1, $this->in(fn () => app(DailySummaryService::class)->build()['sales_count']), 'venda do dia');
        $this->assertSame(1, $this->in(fn () => app(DailySummaryService::class)->sendForCurrentCompany()));
        $this->assertSame(0, $this->in(fn () => app(DailySummaryService::class)->sendForCurrentCompany())); // uma vez por dia
        Mail::assertSent(DailySummaryMail::class, fn ($m) => $m->hasTo('ana@loja.com'));

        $text = $this->in(fn () => app(DailySummaryService::class)->text(app(DailySummaryService::class)->build()));
        $this->assertStringContainsString('Vendas: 1, total R$ 150,00', $text);

        $this->actingAs($this->admin)->get('/hoje/resumo')->assertRedirectContains('https://wa.me/5599991112222?text=');
    }

    public function test_resumo_do_dia_nao_sai_antes_das_18h_nem_desligado(): void
    {
        Mail::fake();
        $this->travelTo(today()->setTime(10, 0));
        $this->assertSame(0, $this->in(fn () => app(DailySummaryService::class)->sendForCurrentCompany()));
        $this->travelTo(today()->setTime(19, 0));
        $this->in(fn () => Setting::put('daily_summary', '0'));
        $this->assertSame(0, $this->in(fn () => app(DailySummaryService::class)->sendForCurrentCompany()));
        Mail::assertNothingSent();
    }
}
