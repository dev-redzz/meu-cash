<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NovidadesCatalogoPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null, 'meucash.platform_admins' => ['dono@meucash.test']]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja Teste'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
    }

    private function in(callable $fn): mixed
    {
        return tenant()->run($this->admin->company, $fn);
    }

    public function test_novidades_aparecem_e_somem_depois_de_vistas(): void
    {
        $this->assertGreaterThan(0, Announcement::count());
        $this->travelTo(now()->addDay());
        $nova = Announcement::create(['title' => 'Catálogo em PDF', 'body' => 'Mande seus produtos no WhatsApp.', 'url' => '/ferramentas/catalogo-pdf', 'published_at' => now()]);

        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSee('Novidade: Catálogo em PDF')
            ->assertSee('dot-news', false);

        $this->get('/novidades')->assertOk()->assertSee('Catálogo em PDF')->assertSee('news-badge', false);
        $this->assertNotNull($this->admin->fresh()->news_seen_at);

        $this->get('/dashboard')->assertOk()->assertDontSee('Novidade: Catálogo em PDF')->assertDontSee('dot-news', false);
        $this->get('/novidades')->assertOk()->assertSee('Catálogo em PDF')->assertDontSee('news-badge', false);

        // Novidade agendada para o futuro não aparece.
        Announcement::create(['title' => 'Ainda não', 'body' => 'x', 'published_at' => now()->addDays(3)]);
        $this->get('/novidades')->assertDontSee('Ainda não');
        $this->assertSame(0, Announcement::unseenFor($this->admin->fresh())->count());
    }

    public function test_fechar_cartao_marca_como_visto(): void
    {
        $this->travelTo(now()->addDay());
        Announcement::create(['title' => 'Nova tela', 'body' => 'Algo novo.', 'published_at' => now()]);
        $this->actingAs($this->admin)->post('/novidades/visto')->assertRedirect();
        $this->get('/dashboard')->assertDontSee('Novidade: Nova tela');
    }

    public function test_so_o_dono_da_plataforma_publica_novidade(): void
    {
        $this->actingAs($this->admin)->get('/plataforma/novidades')->assertNotFound();
        $this->post('/plataforma/novidades', ['title' => 'X', 'body' => 'Y'])->assertNotFound();

        $dono = app(CompanyProvisioner::class)->create(['name' => 'Meu Cash'], ['name' => 'Marcs', 'email' => 'dono@meucash.test']);
        $this->actingAs($dono)->get('/plataforma/novidades')->assertOk()->assertSee('Publicar novidade');
        $this->post('/plataforma/novidades', ['title' => 'Vale-presente', 'body' => 'Venda vale-presente.', 'url' => 'https://golpe.com'])->assertSessionHasErrors('url');
        $this->post('/plataforma/novidades', ['title' => 'Vale-presente', 'body' => 'Venda vale-presente.', 'url' => '/sales'])->assertRedirect();
        $item = Announcement::where('title', 'Vale-presente')->firstOrFail();
        $this->delete("/plataforma/novidades/{$item->id}")->assertRedirect();
        $this->assertNull(Announcement::find($item->id));
    }

    public function test_catalogo_pdf_traz_produtos_com_estoque_e_tamanhos(): void
    {
        [$vestidos, $bolsas] = $this->in(fn () => [Category::create(['name' => 'Vestidos', 'type' => 'produto']), Category::create(['name' => 'Bolsas', 'type' => 'produto'])]);
        $this->in(function () use ($vestidos, $bolsas) {
            foreach (['P' => 2, 'M' => 0, 'G' => 1] as $size => $qty) {
                Product::create(['name' => 'Vestido floral', 'size' => $size, 'variant_group' => 'vf1', 'category_id' => $vestidos->id, 'purchase_price' => 50, 'sale_price' => 129.9, 'initial_quantity' => 2, 'quantity' => $qty, 'status' => $qty ? 'disponivel' : 'vendido']);
            }
            Product::create(['name' => 'Bolsa de palha', 'category_id' => $bolsas->id, 'purchase_price' => 40, 'sale_price' => 89.9, 'initial_quantity' => 1, 'quantity' => 1, 'status' => 'disponivel']);
            Product::create(['name' => 'Bolsa esgotada', 'category_id' => $bolsas->id, 'purchase_price' => 40, 'sale_price' => 99, 'initial_quantity' => 1, 'quantity' => 0, 'status' => 'vendido']);
        });

        $this->actingAs($this->admin)->get('/ferramentas/catalogo-pdf')->assertOk()
            ->assertSee('Catálogo em PDF')->assertSee('Vestidos')->assertSee('jspdf-4.2.1.umd.min.js', false);

        $all = $this->getJson('/ferramentas/catalogo-pdf/dados')->assertOk()->json();
        $names = collect($all['items'])->pluck('name')->all();
        $this->assertSame(['Bolsa de palha', 'Vestido floral'], $names);
        $vestido = collect($all['items'])->firstWhere('name', 'Vestido floral');
        $this->assertSame(['P', 'G'], $vestido['sizes']);
        $this->assertEquals(129.9, $vestido['price']);
        $this->assertSame('Loja Teste', $all['store']['name']);

        $so = $this->getJson('/ferramentas/catalogo-pdf/dados?categories[]='.$bolsas->id)->json('items');
        $this->assertSame(['Bolsa de palha'], collect($so)->pluck('name')->all());
        $this->assertSame([], $this->getJson('/ferramentas/catalogo-pdf/dados?photo_only=1')->json('items'));
    }
}
