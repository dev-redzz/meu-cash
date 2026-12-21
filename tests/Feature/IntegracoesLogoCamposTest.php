<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\CompanyProvisioner;
use App\Services\WarrantyService;
use App\Support\DocumentLogo;
use App\Support\ProductFields;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IntegracoesLogoCamposTest extends TestCase
{
    use RefreshDatabase;

    private const JPEG = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNzAK/9sAQwAKBwcIBwYKCAgICwoKCw4YEA4NDQ4dFRYRGCMfJSQiHyIhJis3LyYpNCkhIjBBMTQ5Oz4+PiUuRElDPEg3PT47/9sAQwEKCwsODQ4cEBAcOygiKDs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7/8AAEQgAPAA8AwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A5qiiivtj5wKKKKACiiigAooooAKKKKACiiigAooooAKKKKACiiigAooooAKKKKACiiigAooooAKKKKACiiigAooooA//2Q==';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja Teste'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
    }

    private function in(callable $fn): mixed
    {
        return tenant()->run($this->admin->company, $fn);
    }

    private function base(): array
    {
        return ['purchase_price' => '500,00', 'sale_price' => '900,00', 'quantity' => 1, 'status' => 'disponivel', 'purchase_date' => today()->toDateString()];
    }

    public function test_aba_integracoes_junta_tudo(): void
    {
        $this->actingAs($this->admin)->get('/configuracoes/integracoes')->assertOk()
            ->assertSee('Mercado Pago')->assertSee('Nota fiscal (NFC-e)')->assertSee('Loja online')->assertSee('WhatsApp')->assertSee('Em breve')
            ->assertSee(route('settings.payments'), false);
        $this->get('/configuracoes')->assertSee('Integrações')->assertDontSee('>Recebimentos<', false);
        $this->get('/configuracoes/recebimentos')->assertOk()->assertSee(route('settings.integrations'), false);
    }

    public function test_logo_da_loja_no_termo_e_no_comprovante(): void
    {
        $this->actingAs($this->admin)->post('/configuracoes/logo', ['logo' => 'data:image/png;base64,AAAA'])->assertSessionHasErrors('logo');
        $this->post('/configuracoes/logo', ['logo' => 'data:image/jpeg;base64,'.base64_encode('nao e imagem')])->assertSessionHasErrors('logo');
        $this->post('/configuracoes/logo', ['logo' => self::JPEG])->assertSessionHasNoErrors();
        $this->get('/configuracoes/logo')->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->get('/configuracoes/documentos')->assertSee('Usar a logo do Meu Cash');

        $sale = $this->in(function () {
            $p = Product::create(['name' => 'Celular X', 'purchase_price' => 500, 'sale_price' => 900, 'initial_quantity' => 1, 'quantity' => 0, 'status' => 'vendido']);
            $sale = Sale::create(['code' => 'V00001', 'customer_id' => Customer::create(['name' => 'Cliente'])->id, 'sale_date' => today(), 'payment_method' => 'pix', 'subtotal' => 900, 'total' => 900, 'status' => 'concluida']);
            SaleItem::create(['sale_id' => $sale->id, 'product_id' => $p->id, 'description' => 'Celular X', 'quantity' => 1, 'unit_price' => 900, 'unit_cost' => 500, 'total' => 900]);

            return $sale;
        });
        $html = $this->in(fn () => view('warranty.term', app(WarrantyService::class)->termData(Sale::find($sale->id)))->render());
        $this->assertStringContainsString('style="background: #ffffff;"', $html);
        $this->assertStringContainsString('class="head is-store-light"', $html);
        $this->post('/configuracoes/logo', ['bg' => '#000000'])->assertSessionHasNoErrors();
        $html = $this->in(fn () => view('warranty.term', app(WarrantyService::class)->termData(Sale::find($sale->id)))->render());
        $this->assertStringContainsString('style="background: #000000;"', $html);
        $this->assertStringNotContainsString('class="head is-store-light"', $html);
        $this->post('/configuracoes/logo', ['bg' => 'preto'])->assertSessionHasErrors('bg');
        $this->assertStringNotContainsString('image/png', $html);
        $this->get("/sales/{$sale->id}/garantia")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/sales/{$sale->id}/recibo")->assertOk();

        $this->delete('/configuracoes/logo')->assertRedirect();
        $this->assertNull($this->in(fn () => DocumentLogo::path()));
        $html = $this->in(fn () => view('warranty.term', app(WarrantyService::class)->termData(Sale::find($sale->id)))->render());
        $this->assertStringNotContainsString('style="background: #', $html);
    }

    public function test_campos_do_produto_imei(): void
    {
        $this->actingAs($this->admin)->get('/products/create')->assertDontSee('name="extra[', false);
        $this->put('/ferramentas/campos', ['fields' => [['label' => 'IMEI'], ['label' => 'imei']]])->assertSessionHasErrors('fields');
        $this->put('/ferramentas/campos', ['fields' => [['label' => 'IMEI'], ['label' => ''], ['label' => 'Saúde da bateria']]])->assertSessionHasNoErrors();

        $fields = $this->in(fn () => ProductFields::all());
        $this->assertSame(['IMEI', 'Saúde da bateria'], array_values($fields));
        [$imei, $bateria] = array_keys($fields);

        $this->get('/products/create')->assertSee('IMEI')->assertSee('Saúde da bateria');
        $this->post('/products', ['name' => 'iPhone 13', 'extra' => [$imei => ' 356789123456789 ', $bateria => '', 'hack' => 'x']] + $this->base())->assertRedirect();
        $p = $this->in(fn () => Product::where('name', 'iPhone 13')->first());
        $this->assertSame([$imei => '356789123456789'], $p->extra);

        $this->get("/products/{$p->id}")->assertSee('356789123456789');
        $this->get('/products?q=3567891234')->assertSee('iPhone 13');
        $this->get('/sales/create')->assertSee('356789123456789');

        // Trocar o nome do campo não perde o valor; apagar o campo guarda o valor caso ele volte.
        $this->put('/ferramentas/campos', ['fields' => [['key' => $imei, 'label' => 'IMEI do aparelho']]]);
        $this->get("/products/{$p->id}")->assertSee('IMEI do aparelho')->assertSee('356789123456789');
        $this->put('/ferramentas/campos', ['fields' => []]);
        $this->put("/products/{$p->id}", ['name' => 'iPhone 13'] + $this->base())->assertRedirect();
        $this->assertSame('356789123456789', $p->fresh()->extra[$imei]);

        // Sai no termo de garantia.
        $this->put('/ferramentas/campos', ['fields' => [['key' => $imei, 'label' => 'IMEI']]]);
        $html = $this->in(function () use ($p) {
            $sale = Sale::create(['code' => 'V00002', 'customer_id' => Customer::create(['name' => 'Cliente'])->id, 'sale_date' => today(), 'payment_method' => 'pix', 'subtotal' => 900, 'total' => 900, 'status' => 'concluida']);
            SaleItem::create(['sale_id' => $sale->id, 'product_id' => $p->id, 'description' => 'iPhone 13', 'quantity' => 1, 'unit_price' => 900, 'unit_cost' => 500, 'total' => 900]);

            return view('warranty.term', app(WarrantyService::class)->termData($sale))->render();
        });
        $this->assertStringContainsString('IMEI: 356789123456789', $html);
    }

    public function test_texto_colado_com_marcadores_e_titulos(): void
    {
        $this->actingAs($this->admin)->put('/ferramentas/garantia', ['enabled' => '1', 'days' => 90, 'covers' => "A garantia cobre:\n• • Defeitos de funcionamento;\n- Problemas técnicos\n1. Peças com defeito (caso tenha)", 'conditions' => "Importante:\n1) Análise técnica em 72 horas."])->assertRedirect();
        $s = $this->in(fn () => app(WarrantyService::class)->settings());
        $this->assertSame(['Defeitos de funcionamento;', 'Problemas técnicos', 'Peças com defeito (caso tenha)'], $s['covers']);
        $this->assertSame(['Análise técnica em 72 horas.'], $s['conditions']);
    }

    public function test_funcionario_nao_mexe_nos_campos_nem_na_logo(): void
    {
        $func = User::factory()->create(['company_id' => $this->admin->company_id, 'role' => 'funcionario']);
        $this->actingAs($func)->get('/ferramentas/campos')->assertForbidden();
        $this->post('/configuracoes/logo', ['logo' => self::JPEG])->assertForbidden();
        $this->get('/configuracoes/integracoes')->assertForbidden();
    }
}
