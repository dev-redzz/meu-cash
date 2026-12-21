<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Feedback;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MelhoriasExperienciaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
    }

    public function test_app_instalavel_e_sem_internet(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('standalone', $manifest['display']);

        $r = $this->actingAs($this->admin)->get('/sales/create')->assertOk();
        $r->assertSee('manifest.webmanifest', false)->assertSee('data-offline-queue', false)->assertSee('data-install-app', false)->assertSee('Seus atalhos');
    }

    public function test_ajuda_e_chamado_respondido(): void
    {
        $this->actingAs($this->admin)->get('/ajuda')->assertOk()->assertSee('Abrir e fechar o caixa')->assertSee('Meus chamados');
        $this->post('/sugestoes', ['type' => 'problema', 'message' => 'A etiqueta saiu torta'])->assertSessionHas('success');
        $ticket = Feedback::first();
        $this->assertSame('aberto', $ticket->fresh()->status);

        $ticket->update(['reply' => 'Ajuste a margem em Etiquetas.', 'status' => 'resolvido', 'replied_at' => now()]);
        $this->get('/ajuda')->assertSee('Ajuste a margem em Etiquetas.')->assertSee('Resolvido');
    }

    public function test_plataforma_responde_chamado_e_avisa_no_sino(): void
    {
        config(['meucash.platform_admins' => ['ana@loja.com']]);
        $ticket = Feedback::create(['company_id' => $this->admin->company_id, 'user_id' => $this->admin->id, 'type' => 'sugestao', 'message' => 'Quero relatório X']);
        $this->actingAs($this->admin->fresh())->post("/plataforma/sugestoes/{$ticket->id}/responder", ['reply' => 'Anotado!', 'status' => 'respondido'])->assertRedirect();
        $this->assertSame('respondido', $ticket->fresh()->status);
        $this->assertTrue(tenant()->run($this->admin->company, fn () => AppNotification::where('type', 'chamado')->exists()));
    }
}
