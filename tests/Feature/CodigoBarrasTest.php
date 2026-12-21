<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CodigoBarrasTest extends TestCase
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

    private function produto(array $extra = []): Product
    {
        return $this->in(fn () => Product::create($extra + ['name' => 'Camiseta', 'purchase_price' => 10, 'sale_price' => 30, 'initial_quantity' => 1, 'quantity' => 1, 'status' => 'disponivel']));
    }

    public function test_produto_novo_ganha_codigo_da_loja_e_codigo_de_fabrica_e_mantido(): void
    {
        $p = $this->produto();
        $this->assertMatchesRegularExpression('/^2\d{12}$/', $p->fresh()->barcode);

        $fabrica = $this->produto(['barcode' => '7891000100103']);
        $this->assertSame('7891000100103', $fabrica->fresh()->barcode);
    }

    public function test_desligado_nao_gera_e_botao_gera_para_todos(): void
    {
        $this->actingAs($this->admin)->put('/ferramentas/codigos', ['auto' => '0'])->assertRedirect();
        $a = $this->produto();
        $b = $this->produto(['name' => 'Bermuda']);
        $this->assertNull($a->fresh()->barcode);

        $this->get('/ferramentas/codigos')->assertOk()->assertSee('Gerar para todos (2)');
        $this->post('/ferramentas/codigos/gerar')->assertRedirect()->assertSessionHas('success', '2 produtos ganharam código de barras.');
        $this->assertNotSame($a->fresh()->barcode, $b->fresh()->barcode);
        $this->assertMatchesRegularExpression('/^2\d{12}$/', $b->fresh()->barcode);
        $this->get('/ferramentas/codigos')->assertSee('Todos os produtos têm código');
    }

    public function test_botao_na_tela_do_produto(): void
    {
        $this->in(fn () => Setting::put('barcode_auto', '0'));
        $p = $this->produto();
        $this->actingAs($this->admin)->get("/products/{$p->id}")->assertSee('Gerar código');
        $this->post("/products/{$p->id}/codigo")->assertRedirect();
        $this->assertNotNull($p->fresh()->barcode);
    }

    public function test_ferramentas_foi_dividida_em_lugares_proprios(): void
    {
        $this->actingAs($this->admin);
        foreach (['/ferramentas/codigos', '/etiquetas'] as $url) {
            $this->get($url)->assertOk()->assertSee('Etiquetas e códigos')->assertSee('Código de barras')->assertDontSee('Ferramentas');
        }
        $this->get('/categories')->assertOk()->assertSee('Categorias')->assertDontSee('Ferramentas');
        $this->get('/products/importar')->assertOk()->assertSee('Importar planilha');
        $this->get('/ferramentas/garantia')->assertOk()->assertSee('Documentos')->assertSee('Termo de garantia');
        $this->get('/ferramentas/campos')->assertOk()->assertSee('Campos do produto');
        $this->get('/ferramentas')->assertRedirect('/etiquetas');
        $this->get('/configuracoes')->assertDontSee('Mensagens do WhatsApp');
        $this->get('/configuracoes/documentos')->assertOk()->assertSee('Mensagens do WhatsApp')->assertSee('Cláusulas do comprovante');
    }
}
