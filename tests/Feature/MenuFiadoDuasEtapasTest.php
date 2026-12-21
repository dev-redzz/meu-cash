<?php

namespace Tests\Feature;

use App\Mail\NewLoginMail;
use App\Mail\TwoFactorCodeMail;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\CompanyProvisioner;
use App\Services\LoginDeviceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MenuFiadoDuasEtapasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->admin = app(CompanyProvisioner::class)->create(['name' => 'Loja Teste'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
        $this->admin->forceFill(['password' => Hash::make('senhaBoa123')])->save();
    }

    private function in(callable $fn): mixed
    {
        return tenant()->run($this->admin->company, $fn);
    }

    public function test_menu_novo(): void
    {
        $page = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();
        $html = substr($page, $start = strpos($page, 'class="side-nav"'), strpos($page, '</nav>', $start) - $start);
        foreach (['Início', 'Vender', 'Fiado a receber', 'Etiquetas e códigos', 'Divulgar', 'Loja online', 'Catálogo em PDF', 'Dinheiro'] as $text) {
            $this->assertStringContainsString($text, $html, $text);
        }
        $this->assertStringNotContainsString('>Ferramentas<', $html);
        $this->assertStringNotContainsString('Notificações', $html);

        $this->get('/configuracoes/catalogo')->assertOk()->assertSee('Loja online')->assertDontSee('back-link', false);
        $this->get('/configuracoes/integracoes')->assertOk()->assertDontSee('Catálogo com link próprio');
    }

    public function test_fiado_a_receber(): void
    {
        $this->in(function () {
            $carla = Customer::create(['name' => 'Carla Souza']);
            $joao = Customer::create(['name' => 'João Lima']);
            $mk = fn ($c, $days, $amount, $n) => Installment::create(['customer_id' => $c->id, 'number' => $n, 'total_count' => 4, 'amount' => $amount, 'due_date' => today()->addDays($days), 'status' => $days < 0 ? 'vencido' : 'pendente']);
            $mk($carla, -10, 120, 1);
            $mk($carla, 0, 120, 2);
            $mk($joao, 3, 80, 1);
            $mk($joao, 30, 80, 2);
            Installment::create(['customer_id' => $joao->id, 'number' => 3, 'total_count' => 4, 'amount' => 999, 'due_date' => today()->subDays(40), 'status' => 'pago', 'paid_at' => today()]);
        });

        $this->actingAs($this->admin)->get('/fiado')->assertOk()
            ->assertSee('Fiado a receber')->assertSee('R$ 400,00')->assertSee('Quem mais deve')
            ->assertSee('Carla Souza')->assertDontSee('R$ 999,00')
            ->assertSee('nav-count-warn', false);
        $this->get('/fiado?ver=vencidas')->assertOk()->assertSee('1/4')->assertDontSee('João Lima</a></td>', false);
        $this->get('/fiado?ver=semana')->assertOk()->assertSee('João Lima');
        $this->get('/fiado?q=joão')->assertOk()->assertDontSee('Carla Souza</a></td>', false);
    }

    public function test_login_em_duas_etapas(): void
    {
        Mail::fake();
        // Primeiro aparelho já conhecido (Windows).
        $this->post('/login', ['email' => 'ana@loja.com', 'password' => 'senhaBoa123'])->assertRedirect();
        auth()->logout();
        $this->defaultCookies = [];

        $this->admin->forceFill(['two_factor' => true])->save();

        // Aparelho novo: pede código e não entra.
        $this->post('/login', ['email' => 'ana@loja.com', 'password' => 'senhaBoa123'])->assertRedirect('/login/codigo');
        $this->assertGuest();
        $code = null;
        Mail::assertSent(TwoFactorCodeMail::class, function (TwoFactorCodeMail $m) use (&$code) {
            $code = $m->code;

            return $m->hasTo('ana@loja.com');
        });
        $this->get('/login/codigo')->assertOk()->assertSee('a••@loja.com');

        $wrong = $code === '111111' ? '222222' : '111111';
        $this->post('/login/codigo', ['code' => $wrong])->assertSessionHasErrors('code');
        $this->assertGuest();

        $response = $this->post('/login/codigo', ['code' => substr($code, 0, 3).' '.substr($code, 3), 'trust' => '1'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->admin);
        Mail::assertNotSent(NewLoginMail::class);
        $this->assertSame(1, UserDevice::whereNotNull('verified_at')->count());

        // Mesmo aparelho confirmado: entra direto.
        $cookie = $response->getCookie(LoginDeviceService::COOKIE)->getValue();
        auth()->logout();
        $this->defaultCookies = [];
        $this->withCookie(LoginDeviceService::COOKIE, $cookie)->post('/login', ['email' => 'ana@loja.com', 'password' => 'senhaBoa123'])->assertRedirect('/dashboard');

        // Depois de 30 dias pede de novo.
        UserDevice::query()->update(['verified_at' => now()->subDays(31)]);
        auth()->logout();
        $this->withCookie(LoginDeviceService::COOKIE, $cookie)->post('/login', ['email' => 'ana@loja.com', 'password' => 'senhaBoa123'])->assertRedirect('/login/codigo');
    }

    public function test_codigo_errado_cinco_vezes_volta_para_o_login(): void
    {
        Mail::fake();
        $this->admin->forceFill(['two_factor' => true])->save();
        $this->post('/login', ['email' => 'ana@loja.com', 'password' => 'senhaBoa123'])->assertRedirect('/login/codigo');
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login/codigo', ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $this->post('/login/codigo', ['code' => '000000'])->assertRedirect('/login');
        $this->get('/login/codigo')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_ligar_desligar_e_exigir_da_equipe(): void
    {
        $this->actingAs($this->admin)->put('/minha-conta/duas-etapas', ['enabled' => '1'])->assertSessionHas('success');
        $this->assertTrue($this->admin->fresh()->two_factor);
        $this->put('/minha-conta/duas-etapas', ['enabled' => '0', 'current_password' => 'errada'])->assertSessionHasErrors('current_password');
        $this->put('/minha-conta/duas-etapas', ['enabled' => '0', 'current_password' => 'senhaBoa123'])->assertSessionHas('success');
        $this->assertFalse($this->admin->fresh()->two_factor);

        $this->get('/configuracoes/seguranca')->assertOk()->assertSee('Exigir de toda a equipe')->assertSee('Histórico de ações');
        $this->put('/configuracoes/seguranca', ['require_two_factor' => '1'])->assertSessionHas('success');
        $this->assertSame('1', $this->in(fn () => Setting::get('require_two_factor')));
        $this->get('/minha-conta')->assertSee('sua empresa exige');
        $this->put('/minha-conta/duas-etapas', ['enabled' => '0', 'current_password' => 'senhaBoa123'])->assertSessionHas('error');

        // Vendedor também passa a precisar do código.
        Mail::fake();
        $seller = User::create(['company_id' => $this->admin->company_id, 'name' => 'Bruna', 'email' => 'bruna@loja.com', 'password' => Hash::make('senhaBoa123'), 'role' => 'funcionario', 'active' => true]);
        auth()->logout();
        $this->post('/login', ['email' => 'bruna@loja.com', 'password' => 'senhaBoa123'])->assertRedirect('/login/codigo');
        Mail::assertSent(TwoFactorCodeMail::class);
    }

    public function test_tirar_pessoa_da_equipe_de_todos_os_aparelhos(): void
    {
        $seller = User::create(['company_id' => $this->admin->company_id, 'name' => 'Bruna', 'email' => 'bruna@loja.com', 'role' => 'funcionario', 'active' => true]);
        $outra = app(CompanyProvisioner::class)->create(['name' => 'Outra'], ['name' => 'Zé', 'email' => 'ze@outra.com']);
        DB::table('sessions')->insert([
            ['id' => 's1', 'user_id' => $seller->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()],
            ['id' => 's2', 'user_id' => $outra->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()],
        ]);
        config(['session.driver' => 'database']);

        $this->actingAs($this->admin)->post("/configuracoes/seguranca/{$outra->id}/sair")->assertNotFound();
        $this->post("/configuracoes/seguranca/{$seller->id}/sair")->assertSessionHas('success');
        $this->assertFalse(DB::table('sessions')->where('id', 's1')->exists());
        $this->assertTrue(DB::table('sessions')->where('id', 's2')->exists());

        $this->actingAs($seller)->get('/configuracoes/seguranca')->assertForbidden();
    }
}
