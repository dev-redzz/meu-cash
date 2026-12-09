<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GarantiaTest extends TestCase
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

    private function venda(): Sale
    {
        return $this->in(function () {
            $c = Customer::create(['name' => 'Cliente Exemplo', 'document' => '000.000.000-00', 'whatsapp' => '99990000000']);
            $p = Product::create(['name' => 'Celular X', 'model' => 'X-100', 'color' => 'Preto', 'purchase_price' => 500, 'sale_price' => 900, 'initial_quantity' => 1, 'quantity' => 0, 'status' => 'vendido']);
            $sale = Sale::create(['code' => 'V00001', 'customer_id' => $c->id, 'sale_date' => today(), 'payment_method' => 'pix', 'subtotal' => 900, 'total' => 900, 'status' => 'concluida']);
            SaleItem::create(['sale_id' => $sale->id, 'product_id' => $p->id, 'description' => 'Celular X', 'quantity' => 1, 'unit_price' => 900, 'unit_cost' => 500, 'total' => 900]);

            return $sale;
        });
    }

    public function test_configura_por_tipo_de_loja_e_gera_o_termo(): void
    {
        $sale = $this->venda();

        $this->actingAs($this->admin)->get("/sales/{$sale->id}")->assertOk()->assertDontSee('Termo de garantia');

        $this->put('/configuracoes/garantia', ['enabled' => '1', 'niche' => 'eletronicos', 'days' => 90, 'city' => 'Codó – MA', 'reset' => '1'])->assertRedirect();
        $this->get('/configuracoes/garantia')->assertOk()->assertSee('IMEI')->assertSee('Tela quebrada, trincada ou riscada');

        $this->get("/sales/{$sale->id}")->assertSee('Fazer termo de garantia');
        $this->get("/sales/{$sale->id}/garantia")->assertOk()->assertSee('IMEI')->assertSee('X-100', false)->assertSee('Preto');

        $item = $sale->items()->withoutGlobalScopes()->first();
        $this->put("/sales/{$sale->id}/garantia", ['days' => 120, 'items' => [$item->id => ['imei' => '350000000000001', 'capacity' => '128 GB', 'hack' => 'x']]])
            ->assertRedirect();

        $w = Sale::withoutGlobalScopes()->find($sale->id)->warranty;
        $this->assertSame(120, $w['days']);
        $this->assertSame('350000000000001', $w['items'][$item->id]['imei']);
        $this->assertArrayNotHasKey('hack', $w['items'][$item->id]);

        $html = $this->in(fn () => view('warranty.term', app(\App\Services\WarrantyService::class)->termData(Sale::find($sale->id)))->render());
        $this->assertStringContainsString('120 dias', $html);
        $this->assertStringContainsString('350000000000001', $html);
        $this->assertStringContainsString('Codó – MA', $html);
        $this->assertStringContainsString('autorizada pela Loja Teste', $html);

        $this->get("/sales/{$sale->id}/garantia/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_texto_editado_e_restaurar_modelo(): void
    {
        $this->actingAs($this->admin)->put('/configuracoes/garantia', ['enabled' => '1', 'niche' => 'roupas', 'days' => 30, 'covers' => "Costura soltando\n\n  Zíper com defeito ", 'excludes' => '', 'conditions' => '', 'declaration' => ''])->assertRedirect();
        $s = $this->in(fn () => app(\App\Services\WarrantyService::class)->settings());
        $this->assertSame(['Costura soltando', 'Zíper com defeito'], $s['covers']);
        $this->assertSame(['size' => 'Tamanho', 'color' => 'Cor'], $s['fields']);
        $this->assertStringContainsString('Lavagem', $s['excludes'][1]);

        $this->put('/configuracoes/garantia', ['enabled' => '1', 'niche' => 'joias', 'days' => 30, 'reset' => '1']);
        $s = $this->in(fn () => app(\App\Services\WarrantyService::class)->settings());
        $this->assertSame(180, $s['days']);
        $this->assertStringContainsString('fecho', $s['covers'][0]);
        $this->assertTrue($s['enabled']);
    }

    public function test_venda_de_outra_loja_nao_abre(): void
    {
        $sale = $this->venda();
        $other = app(CompanyProvisioner::class)->create(['name' => 'Outra'], ['name' => 'Beto', 'email' => 'beto@loja.com']);
        $this->actingAs($other)->get("/sales/{$sale->id}/garantia")->assertNotFound();
        $this->actingAs($other)->get("/sales/{$sale->id}/garantia/pdf")->assertNotFound();
    }
}
