<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeTest extends TestCase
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

    private function cadastrarGrade(): \Illuminate\Support\Collection
    {
        $this->actingAs($this->admin)->post('/products', [
            'name' => 'Blusa Linho',
            'purchase_price' => '40,00',
            'sale_price' => '89,90',
            'status' => 'disponivel',
            'register_purchase' => '1',
            'has_grade' => '1',
            'quantity' => '999', // ignorado: vale a soma da grade
            'barcode' => '123',  // ignorado: cada tamanho ganha o seu
            'grade' => [
                ['size' => 'G', 'color' => 'Azul', 'quantity' => '1'],
                ['size' => 'P', 'color' => 'Azul', 'quantity' => '2'],
                ['size' => 'M', 'color' => 'Azul', 'quantity' => '0'],
                ['size' => 'M', 'color' => 'Preto', 'quantity' => '3'],
                ['size' => 'm', 'color' => 'preto', 'quantity' => '9'], // repetido: descartado
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        return $this->in(fn () => Product::orderBy('id')->get());
    }

    public function test_cadastro_em_grade_cria_um_produto_por_tamanho_e_cor(): void
    {
        $all = $this->cadastrarGrade();

        $this->assertCount(4, $all);
        $this->assertCount(1, $all->pluck('variant_group')->unique());
        $this->assertSame(6, (int) $all->sum('quantity'));
        // Cada tamanho/cor ganha o seu código da loja (o '123' digitado é ignorado).
        $this->assertCount(4, $all->pluck('barcode')->filter(fn ($c) => preg_match('/^2\d{12}$/', (string) $c))->unique());
        $this->assertSame('Blusa Linho · P · Azul', $all->firstWhere('size', 'P')->fullName());
        $this->assertSame('Blusa Linho', $all->first()->baseName());
        // Compra lançada uma vez, pelo total de peças.
        $this->assertSame(240.0, (float) $this->in(fn () => FinancialTransaction::sum('amount')));

        // Ordem natural: cor, depois P < M < G.
        $sorted = $this->in(fn () => $all->first()->gradeProducts()->map->variantLabel()->all());
        $this->assertSame(['P · Azul', 'M · Azul', 'G · Azul', 'M · Preto'], $sorted);

        $p = $all->firstWhere('size', 'P');
        $this->get("/products/{$p->id}")->assertOk()->assertSee('Tamanhos e cores')->assertSee('4 combinações')->assertSee('aria-current="page"', false);
        $this->get('/products')->assertOk()->assertSee('variant-tag', false);
        $this->get("/products/{$p->id}/edit")->assertOk()->assertSee('Aplicar nome, preços');
    }

    public function test_grade_vazia_e_recusada(): void
    {
        $this->actingAs($this->admin)->post('/products', [
            'name' => 'Saia', 'purchase_price' => '10', 'sale_price' => '20', 'status' => 'disponivel', 'has_grade' => '1', 'grade' => [],
        ])->assertSessionHasErrors('grade');
    }

    public function test_editar_aplica_preco_na_grade_toda_e_adicionar_tamanho(): void
    {
        $all = $this->cadastrarGrade();
        $p = $all->firstWhere('size', 'P');

        $this->put("/products/{$p->id}", [
            'name' => 'Blusa de Linho', 'purchase_price' => '40,00', 'sale_price' => '99,90', 'status' => 'disponivel',
            'quantity' => '2', 'size' => 'P', 'color' => 'Azul', 'apply_to_grade' => '1',
        ])->assertSessionHasNoErrors();

        $fresh = $this->in(fn () => Product::all());
        $this->assertSame([99.9], $fresh->pluck('sale_price')->map(fn ($v) => (float) $v)->unique()->values()->all());
        $this->assertSame(['Blusa de Linho'], $fresh->pluck('name')->unique()->values()->all());
        // Estoque de cada um não muda.
        $this->assertSame(3, (int) $fresh->firstWhere('color', 'Preto')->quantity);

        // Mesma combinação de outro item: recusado.
        $this->put("/products/{$p->id}", [
            'name' => 'Blusa de Linho', 'purchase_price' => '40', 'sale_price' => '99,90', 'status' => 'disponivel', 'quantity' => '2', 'size' => 'G', 'color' => 'Azul',
        ])->assertSessionHasErrors('size');

        $this->post("/products/{$p->id}/grade", ['size' => 'GG', 'color' => 'Azul', 'quantity' => '4'])->assertRedirect();
        $gg = $this->in(fn () => Product::where('size', 'GG')->first());
        $this->assertSame($p->variant_group, $gg->variant_group);
        $this->assertSame(99.9, (float) $gg->sale_price);
        $this->assertSame(4, (int) $gg->quantity);

        $this->post("/products/{$p->id}/grade", ['size' => 'gg', 'color' => 'azul', 'quantity' => '1'])->assertSessionHasErrors('size', null, 'variant');
    }

    public function test_produto_comum_vira_grade(): void
    {
        $p = $this->in(fn () => Product::create(['name' => 'Calça Jeans', 'purchase_price' => 50, 'sale_price' => 120, 'initial_quantity' => 3, 'quantity' => 3, 'status' => 'disponivel']));

        $this->actingAs($this->admin)->post("/products/{$p->id}/grade", ['size' => '40', 'quantity' => '2'])->assertSessionHasErrors('current_size', null, 'variant');
        $this->post("/products/{$p->id}/grade", ['current_size' => '38', 'size' => '40', 'quantity' => '2'])->assertRedirect();

        $all = $this->in(fn () => Product::orderBy('id')->get());
        $this->assertCount(2, $all);
        $this->assertSame(['38', '40'], $all->pluck('size')->all());
        $this->assertNotNull($all->first()->variant_group);
        $this->assertSame($all[0]->variant_group, $all[1]->variant_group);
    }

    public function test_venda_baixa_o_tamanho_certo_e_etiqueta_mostra_tamanho(): void
    {
        $all = $this->cadastrarGrade();
        $m = $all->first(fn ($p) => $p->size === 'M' && $p->color === 'Preto');

        $this->get('/sales/create')->assertOk()->assertSee('Blusa Linho \\u00b7 M \\u00b7 Preto', false);
        $this->post('/sales', [
            'sale_date' => now()->toDateString(), 'payment_method' => 'pix',
            'items' => [['product_id' => $m->id, 'quantity' => 2, 'unit_price' => '89,90']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, (int) $this->in(fn () => $m->fresh()->quantity));
        $this->assertSame('Blusa Linho · M · Preto', $this->in(fn () => Sale::first()->items->first()->description));

        $this->get('/etiquetas/imprimir?layout=termica-50x30&qty['.$m->id.']=1')->assertOk()->assertSee('<span class="vt">M · Preto</span>Blusa Linho', false);
    }

    public function test_catalogo_junta_a_grade_num_produto_so(): void
    {
        $all = $this->cadastrarGrade();
        $this->in(function () {
            Setting::put('catalog_enabled', '1');
            $this->admin->company->update(['catalog_slug' => 'boutique-da-ana']);
        });

        $html = $this->get('/loja/boutique-da-ana')->assertOk()->getContent();
        preg_match('#<script type="application/json" id="shop-data">(.*?)</script>#s', $html, $m);
        $data = json_decode(html_entity_decode($m[1]), true);

        $this->assertCount(1, $data['products']);
        $item = $data['products'][0];
        $this->assertSame('Blusa Linho', $item['name']);
        $this->assertSame(['P', 'M', 'G'], $item['sizes']);
        $this->assertSame(['Azul', 'Preto'], $item['colors']);
        $this->assertSame(6, $item['stock']);
        $this->assertCount(4, $item['variants']);
        // M azul está zerado: aparece, mas com estoque 0 (riscado na loja).
        $this->assertSame(0, collect($item['variants'])->first(fn ($v) => $v['size'] === 'M' && $v['color'] === 'Azul')['stock']);
        $this->assertStringContainsString('Escolher tamanho de Blusa Linho', $html);

        // Link direto para um tamanho abre o item da grade.
        $g = $all->firstWhere('size', 'G');
        $this->get('/loja/boutique-da-ana?p='.$g->id)->assertOk()->assertSee('<title>Blusa Linho · Boutique da Ana</title>', false);
    }

    public function test_mesmo_produto_em_duas_linhas_nao_passa_do_estoque(): void
    {
        $p = $this->in(fn () => Product::create(['name' => 'Bolsa', 'purchase_price' => 50, 'sale_price' => 100, 'initial_quantity' => 1, 'quantity' => 1, 'status' => 'disponivel']));

        $this->actingAs($this->admin)->post('/sales', [
            'sale_date' => now()->toDateString(), 'payment_method' => 'pix',
            'items' => [
                ['product_id' => $p->id, 'quantity' => 1, 'unit_price' => '100'],
                ['product_id' => $p->id, 'quantity' => 1, 'unit_price' => '100'],
            ],
        ])->assertSessionHasErrors('items.1.product_id');

        $this->assertSame(1, (int) $this->in(fn () => $p->fresh()->quantity));
        $this->assertSame(0, $this->in(fn () => Sale::count()));
    }

    public function test_parcelado_sem_cliente_e_recusado(): void
    {
        $p = $this->in(fn () => Product::create(['name' => 'Bolsa', 'purchase_price' => 50, 'sale_price' => 100, 'initial_quantity' => 1, 'quantity' => 1, 'status' => 'disponivel']));

        $this->actingAs($this->admin)->post('/sales', [
            'sale_date' => now()->toDateString(), 'payment_method' => 'parcelado', 'down_payment' => '0', 'down_payment_method' => 'pix',
            'installments_count' => 2, 'first_due_date' => now()->addMonth()->toDateString(),
            'items' => [['product_id' => $p->id, 'quantity' => 1, 'unit_price' => '100']],
        ])->assertSessionHasErrors('customer_id');
    }

    public function test_esgotado_que_recebe_estoque_pela_edicao_volta_a_venda(): void
    {
        $p = $this->in(fn () => Product::create(['name' => 'Bolsa', 'purchase_price' => 50, 'sale_price' => 100, 'initial_quantity' => 1, 'quantity' => 0, 'status' => 'vendido']));

        $this->actingAs($this->admin)->put("/products/{$p->id}", [
            'name' => 'Bolsa', 'purchase_price' => '50', 'sale_price' => '100', 'status' => 'vendido', 'quantity' => '3',
        ])->assertSessionHasNoErrors();

        $this->assertSame('disponivel', $this->in(fn () => $p->fresh()->status->value));
    }

    public function test_excluir_o_item_com_as_fotos_passa_as_fotos_para_outro_tamanho(): void
    {
        $all = $this->cadastrarGrade();
        $first = $all->first();
        $this->in(fn () => $first->update(['photos' => ['products/1/a.jpg']]));
        $other = $all->firstWhere('color', 'Preto');
        $this->assertNotEmpty($this->in(fn () => $other->fresh()->displayPhotoUrls()));

        $this->delete("/products/{$first->id}")->assertRedirect();

        $this->assertSame(1, $this->in(fn () => Product::whereJsonLength('photos', 1)->count()));
        $this->assertNotEmpty($this->in(fn () => $other->fresh()->displayPhotoUrls()));
    }

    public function test_bobina_de_cupom_junta_as_etiquetas_numa_tira_so(): void
    {
        $all = $this->cadastrarGrade();
        $id = $all->firstWhere('size', 'P')->id;

        $this->get('/etiquetas/imprimir?layout=cupom-80&qty['.$id.']=3')
            ->assertOk()
            ->assertSee('size: 72mm 120mm', false)
            ->assertSee('page roll', false)
            ->assertSee('Cabeçalhos e rodapés');

        $this->get('/etiquetas/imprimir?layout=termica-60x40&qty['.$id.']=2')
            ->assertOk()
            ->assertSee('size: 60mm 40mm', false)
            ->assertSee('Etiqueta com espaço (gap)')
            ->assertSee('Saiu de lado?');

        // Uma etiqueta só na bobina: a tira fica em pé (mais alta que larga), senão sai de lado.
        $this->get('/etiquetas/imprimir?layout=cupom-80&qty['.$id.']=1')->assertSee('size: 72mm 76mm', false)->assertDontSee('Saiu de lado?');

        // Térmica girada: a página troca largura por altura e o desenho gira; a escolha fica salva.
        $this->get('/etiquetas/imprimir?layout=termica-60x40&rotate=90&qty['.$id.']=1')
            ->assertSee('size: 40mm 60mm', false)->assertSee('translateX(40mm) rotate(90deg)', false);
        $this->get('/etiquetas/imprimir?layout=termica-60x40&qty['.$id.']=1')->assertSee('size: 40mm 60mm', false);
        $this->get('/etiquetas/imprimir?layout=termica-60x40&rotate=0&qty['.$id.']=1')->assertSee('size: 60mm 40mm', false);
        $this->get('/etiquetas/imprimir?layout=a4-21&rotate=90&qty['.$id.']=1')->assertSee('size: 210mm 297mm', false);
    }

    public function test_produto_em_destaque_aparece_primeiro_com_selo(): void
    {
        $this->in(function () {
            Setting::put('catalog_enabled', '1');
            $this->admin->company->update(['catalog_slug' => 'boutique-da-ana']);
        });
        $comum = $this->in(fn () => Product::create(['name' => 'Bolsa', 'purchase_price' => 50, 'sale_price' => 100, 'initial_quantity' => 3, 'quantity' => 3, 'status' => 'disponivel']));

        $this->actingAs($this->admin)->post('/products', [
            'name' => 'Óculos', 'purchase_price' => '20', 'sale_price' => '60', 'status' => 'disponivel', 'quantity' => '5', 'featured' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertTrue((bool) $this->in(fn () => Product::where('name', 'Óculos')->value('featured')));
        $this->assertFalse((bool) $comum->featured);

        $this->get('/loja/boutique-da-ana')->assertOk()
            ->assertSee('Destaques primeiro')
            ->assertSee('shop-badge is-featured', false)
            ->assertSee('data-featured="1"', false);
    }

    public function test_lista_de_produtos_mostra_a_foto_da_grade_em_todos_os_tamanhos(): void
    {
        $all = $this->cadastrarGrade();
        $this->in(fn () => $all->first()->update(['photos' => ['products/1/a.jpg']]));

        $html = $this->get('/products')->assertOk()->getContent();
        $this->assertSame(4, substr_count($html, 'products/1/a.jpg'));
    }
}
