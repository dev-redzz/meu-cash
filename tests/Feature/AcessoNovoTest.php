<?php

namespace Tests\Feature;

use App\Mail\NewLoginMail;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\CompanyProvisioner;
use App\Services\LoginDeviceService;
use App\Support\DeviceName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AcessoNovoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private const ANDROID = 'Mozilla/5.0 (Linux; Android 14; SM-A155M) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36';

    private const WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->user = app(CompanyProvisioner::class)->create(['name' => 'Loja Teste'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
        $this->user->forceFill(['password' => Hash::make('senhaBoa123')])->save();
    }

    private function login(string $ua, ?string $deviceCookie = null)
    {
        auth()->logout();
        $this->defaultCookies = [];
        $req = $this->withHeader('User-Agent', $ua);
        if ($deviceCookie) {
            $req = $req->withCookie(LoginDeviceService::COOKIE, $deviceCookie);
        }

        return $req->post('/login', ['email' => 'ana@loja.com', 'password' => 'senhaBoa123']);
    }

    public function test_primeiro_aparelho_nao_avisa_e_aparelho_novo_avisa(): void
    {
        Mail::fake();

        $first = $this->login(self::WINDOWS)->assertRedirect();
        $cookie = $first->getCookie(LoginDeviceService::COOKIE);
        $this->assertNotNull($cookie);
        Mail::assertNothingSent();
        $this->assertSame(1, UserDevice::count());
        $this->assertSame('Chrome no Windows', UserDevice::first()->name);

        // Mesmo aparelho de novo: nada de e-mail.
        $this->login(self::WINDOWS, $cookie->getValue())->assertRedirect();
        Mail::assertNothingSent();
        $this->assertSame(1, UserDevice::count());

        // Aparelho novo: e-mail com o nome do aparelho e o link "Não foi você".
        $this->login(self::ANDROID)->assertRedirect();
        Mail::assertSent(NewLoginMail::class, function (NewLoginMail $mail) {
            $html = $mail->render();

            return $mail->hasTo('ana@loja.com') && str_contains($html, 'Chrome no Android') && str_contains($html, '/conta/proteger/');
        });
        $this->assertSame(2, UserDevice::count());
    }

    public function test_nao_fui_eu_tira_de_todos_os_aparelhos(): void
    {
        UserDevice::create(['user_id' => $this->user->id, 'token_hash' => str_repeat('a', 64), 'name' => 'Chrome no Android']);
        DB::table('sessions')->insert(['id' => 'sessao-do-invasor', 'user_id' => $this->user->id, 'ip_address' => '10.0.0.9', 'user_agent' => self::ANDROID, 'payload' => '', 'last_activity' => time()]);
        $token = $this->user->remember_token;
        $url = app(LoginDeviceService::class)->protectUrl($this->user);

        // Só abrir o link não faz nada (leitor de e-mail pode abrir sozinho).
        $this->get($url)->assertOk()->assertSee('Sair de todos os aparelhos');
        $this->assertSame(1, DB::table('sessions')->where('user_id', $this->user->id)->count());

        config(['session.driver' => 'database']);
        $this->post($url)->assertRedirect('/esqueci-minha-senha');
        $this->assertSame(0, DB::table('sessions')->where('user_id', $this->user->id)->count());
        $this->assertSame(0, UserDevice::count());
        $this->assertNotSame($token, $this->user->fresh()->remember_token);

        // Link adulterado não funciona.
        $this->post(preg_replace('/signature=([a-f0-9])/', 'signature=0$1', $url))->assertForbidden();
    }

    public function test_tira_a_conta_de_um_aparelho_so(): void
    {
        config(['session.driver' => 'database']);
        $other = app(CompanyProvisioner::class)->create(['name' => 'Outra'], ['name' => 'Bia', 'email' => 'bia@outra.com']);
        DB::table('sessions')->insert([
            ['id' => 'celular-da-ana', 'user_id' => $this->user->id, 'ip_address' => '10.0.0.2', 'user_agent' => self::ANDROID, 'payload' => '', 'last_activity' => time() - 3600],
            ['id' => 'sessao-da-bia', 'user_id' => $other->id, 'ip_address' => '10.0.0.3', 'user_agent' => self::ANDROID, 'payload' => '', 'last_activity' => time()],
        ]);

        $this->actingAs($this->user)->get('/minha-conta')->assertOk()
            ->assertSee('Chrome no Android')->assertSee('IP 10.0.0.2')
            ->assertSee(route('account.logout-device', DeviceName::sessionKey('celular-da-ana')), false)
            ->assertDontSee('celular-da-ana');

        // Chave de sessão de outra pessoa não serve.
        $this->delete(route('account.logout-device', DeviceName::sessionKey('sessao-da-bia')))->assertSessionHas('error');
        $this->assertTrue(DB::table('sessions')->where('id', 'sessao-da-bia')->exists());

        $this->delete(route('account.logout-device', DeviceName::sessionKey('celular-da-ana')))->assertSessionHas('success');
        $this->assertFalse(DB::table('sessions')->where('id', 'celular-da-ana')->exists());
    }
}
