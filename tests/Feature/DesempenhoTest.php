<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\CompanyProvisioner;
use App\Services\FinanceInsightService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesempenhoTest extends TestCase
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

    private function parcelas(): void
    {
        $this->in(function () {
            $ana = Customer::create(['name' => 'Ana Souza']);
            $bia = Customer::create(['name' => 'Bia Lima']);
            $sale = Sale::create(['code' => 'V00001', 'customer_id' => $ana->id, 'sale_date' => today()->subDays(40), 'payment_method' => 'parcelado', 'subtotal' => 600, 'total' => 600, 'status' => 'concluida']);
            foreach ([[$ana, 100, 30], [$ana, 200, 10], [$bia, 50, 20], [$bia, 70, -2]] as $i => [$c, $amount, $ago]) {
                Installment::create(['sale_id' => $sale->id, 'customer_id' => $c->id, 'number' => $i + 1, 'total_count' => 4, 'amount' => $amount, 'due_date' => today()->subDays($ago), 'status' => 'pendente']);
            }
        });
    }

    public function test_avisos_de_parcelas_sao_criados_uma_vez_so(): void
    {
        $this->parcelas();

        $this->in(fn () => app(NotificationService::class)->sync());
        $this->in(fn () => app(NotificationService::class)->sync());

        $this->in(function () {
            $this->assertSame(3, AppNotification::where('type', 'parcela_vencida')->count());
            $this->assertSame(1, AppNotification::where('type', 'parcela_proxima')->count());
            $this->assertSame(4, AppNotification::distinct()->count('key'));
            $this->assertStringContainsString('Ana Souza', AppNotification::where('type', 'parcela_vencida')->first()->title);
        });
    }

    public function test_atraso_do_financeiro_soma_no_banco(): void
    {
        $this->parcelas();

        $overdue = $this->in(fn () => app(FinanceInsightService::class)->overdue());

        $this->assertSame(350.0, $overdue['total']);
        $this->assertSame(3, $overdue['count']);
        $this->assertSame(20, $overdue['avgDays']);
        $this->assertSame(2, $overdue['customers']);
        $this->assertSame('Ana Souza', $overdue['top'][0]['name']);
        $this->assertSame(300.0, $overdue['top'][0]['total']);
    }

    public function test_estoque_mostra_50_por_pagina_e_totais_de_todos(): void
    {
        $this->in(function () {
            foreach (range(1, 55) as $n) {
                Product::create(['name' => sprintf('Produto %02d', $n), 'purchase_price' => 10, 'sale_price' => 20, 'initial_quantity' => 1, 'quantity' => 1, 'status' => 'disponivel']);
            }
        });

        $this->actingAs($this->admin)->get('/estoque')->assertOk()
            ->assertSee('Produto 50')->assertDontSee('Produto 51')
            ->assertSee('R$ 550,00');
        $this->get('/estoque?page=2')->assertOk()->assertSee('Produto 55')->assertDontSee('Produto 49');
    }
}
