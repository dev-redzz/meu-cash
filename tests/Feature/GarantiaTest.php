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
            $roupa = Product::create(['name' => 'Camiseta', 'size' => 'M', 'purchase_price' => 10, 'sale_price' => 30, 'initial_quantity' => 1, 'quantity' => 0, 'status' => 'vendido']);
            SaleItem::create(['sale_id' => $sale->id, 'product_id' => $roupa->id, 'description' => 'Camiseta', 'quantity' => 1, 'unit_price' => 30, 'unit_cost' => 10, 'total' => 30]);
            SaleItem::create(['sale_id' => $sale->id, 'product_id' => $p->id, 'description' => 'Celular X', 'quantity' => 1, 'unit_price' => 900, 'unit_cost' => 500, 'total' => 900]);

            return $sale;
        });
    }

    public function test_liga_e_gera_o_termo_direto(): void
    {
        $sale = $this->venda();

        $this->actingAs($this->admin)->get("/sales/{$sale->id}")->assertOk()->assertDontSee('Termo de garantia');

        $html = fn () => $this->in(fn () => view('warranty.term', app(\App\Services\WarrantyService::class)->termData(Sale::find($sale->id)))->render());
        $this->put('/ferramentas/garantia', ['enabled' => '1', 'days' => 120, 'city' => 'Codó – MA'])->assertRedirect();
        $this->get('/ferramentas/garantia')->assertOk()->assertSee('Textos do termo');
        $this->get("/sales/{$sale->id}")->assertSee('Termo de garantia');

        $html = $html();
        $this->assertStringContainsString('Observações:', $html);
        $this->assertStringContainsString('Tam. M', $html);
        $this->assertStringContainsString('120 dias', $html);
        // Sem PNG no termo: em produção não há a extensão GD.
        $this->assertStringNotContainsString('image/png', $html);
        $this->assertStringContainsString('data:image/jpeg', $html);
        $this->assertStringContainsString('X-100', $html);
        $this->assertStringContainsString('Preto', $html);
        $this->assertStringContainsString('Codó – MA', $html);
        $this->assertStringContainsString('avaliado pela Loja Teste', $html);

        $this->get("/sales/{$sale->id}/garantia")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_texto_editado_e_voltar_ao_padrao(): void
    {
        $this->actingAs($this->admin)->put('/ferramentas/garantia', ['enabled' => '1', 'days' => 30, 'covers' => "Costura soltando\n\n  Zíper com defeito ", 'excludes' => '', 'conditions' => '', 'declaration' => ''])->assertRedirect();
        $s = $this->in(fn () => app(\App\Services\WarrantyService::class)->settings());
        $this->assertSame(['Costura soltando', 'Zíper com defeito'], $s['covers']);
        $this->assertStringContainsString('Quedas', $s['excludes'][0]);

        $this->put('/ferramentas/garantia', ['enabled' => '1', 'days' => 30, 'covers' => 'X', 'reset' => '1']);
        $s = $this->in(fn () => app(\App\Services\WarrantyService::class)->settings());
        $this->assertSame(30, $s['days']);
        $this->assertStringContainsString('fabricação', $s['covers'][0]);
        $this->assertTrue($s['enabled']);
    }

    public function test_venda_de_outra_loja_nao_abre(): void
    {
        $sale = $this->venda();
        $other = app(CompanyProvisioner::class)->create(['name' => 'Outra'], ['name' => 'Beto', 'email' => 'beto@loja.com']);
        $this->actingAs($other)->get("/sales/{$sale->id}/garantia")->assertNotFound();
    }
}
