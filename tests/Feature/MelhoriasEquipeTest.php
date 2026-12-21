<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MelhoriasEquipeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
        $this->seller = tenant()->run($this->admin->company, fn () => User::create(['company_id' => $this->admin->company_id, 'name' => 'Bruna Lima', 'email' => 'bruna@loja.com', 'password' => 'senhaBoa123', 'role' => 'funcionario', 'active' => true, 'commission_rate' => 2, 'monthly_goal' => 1000]));
    }

    public function test_comissao_por_categoria_meta_e_painel_do_vendedor(): void
    {
        [$acc, $cel] = tenant()->run($this->admin->company, function () {
            $a = Category::firstOrCreate(['name' => 'Acessórios', 'type' => CategoryType::Produto]);
            $c = Category::firstOrCreate(['name' => 'Celulares', 'type' => CategoryType::Produto]);

            return [
                Product::create(['name' => 'Capinha', 'category_id' => $a->id, 'purchase_price' => 10, 'sale_price' => 100, 'initial_quantity' => 5, 'quantity' => 5, 'status' => 'disponivel']),
                Product::create(['name' => 'Celular', 'category_id' => $c->id, 'purchase_price' => 500, 'sale_price' => 1000, 'initial_quantity' => 5, 'quantity' => 5, 'status' => 'disponivel']),
            ];
        });

        $this->actingAs($this->admin)->put('/vendedores/categorias', [
            'rate' => [$acc->category_id => '8', $cel->category_id => ''],
            'goal' => [$acc->category_id => '500,00', $cel->category_id => ''],
        ])->assertRedirect();

        $this->actingAs($this->seller)->post('/sales', [
            'sale_date' => now()->toDateString(),
            'items' => [['product_id' => $acc->id, 'quantity' => 1, 'unit_price' => '100,00'], ['product_id' => $cel->id, 'quantity' => 1, 'unit_price' => '1.000,00']],
            'payment_method' => 'pix',
        ])->assertSessionHasNoErrors();

        // 8% de 100 (acessório) + 2% de 1000 (celular, comissão da vendedora) = 28.
        $this->assertEquals(28, tenant()->run($this->admin->company, fn () => Sale::latest('id')->first()->commission));

        $this->get('/minhas-vendas')->assertOk()->assertSee('Minha comissão')->assertSee('R$ 28,00')->assertSee('Meta batida');
        $this->actingAs($this->admin)->get('/vendedores')->assertOk()
            ->assertSee('Metas e comissão por categoria')->assertSee('Esperando aprovação')->assertSee('Ranking e produtividade')->assertSee('20%');
    }
}
