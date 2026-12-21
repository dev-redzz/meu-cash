<?php

namespace Tests\Feature;

use App\Mail\NewLoginMail;
use App\Mail\TwoFactorCodeMail;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\CompanyProvisioner;
use App\Services\LoginDeviceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DuasEtapasTest extends TestCase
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
        $this->put('/minha-conta/duas-etapas', ['enabled' => '0', 'two_factor_password' => 'errada'])->assertSessionHasErrors('two_factor_password');
        $this->put('/minha-conta/duas-etapas', ['enabled' => '0', 'two_factor_password' => 'senhaBoa123'])->assertSessionHas('success');
        $this->assertFalse($this->admin->fresh()->two_factor);

        $this->get('/equipe')->assertOk()->assertSee('Exigir de toda a equipe');
        $this->put('/equipe/duas-etapas', ['require_two_factor' => '1'])->assertSessionHas('success');
        $this->assertSame('1', $this->in(fn () => Setting::get('require_two_factor')));
        $this->get('/minha-conta')->assertSee('Sua empresa exige')->assertSee('data-tf-switch', false);
        $this->put('/minha-conta/duas-etapas', ['enabled' => '0', 'two_factor_password' => 'senhaBoa123'])->assertSessionHas('error');

        // Vendedor também passa a precisar do código.
        Mail::fake();
        $seller = User::create(['company_id' => $this->admin->company_id, 'name' => 'Bruna', 'email' => 'bruna@loja.com', 'password' => Hash::make('senhaBoa123'), 'role' => 'funcionario', 'active' => true]);
        auth()->logout();
        $this->post('/login', ['email' => 'bruna@loja.com', 'password' => 'senhaBoa123'])->assertRedirect('/login/codigo');
        Mail::assertSent(TwoFactorCodeMail::class);
    }
}
