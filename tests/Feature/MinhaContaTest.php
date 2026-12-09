<?php

namespace Tests\Feature;

use App\Mail\ConfirmEmailChangeMail;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MinhaContaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.enabled' => false, 'fiscal.client_id' => null]);
        $this->user = app(CompanyProvisioner::class)->create(['name' => 'Loja Teste'], ['name' => 'Ana', 'email' => 'ana@loja.com']);
        $this->user->forceFill(['password' => Hash::make('senhaAntiga1')])->save();
    }

    public function test_troca_nome_e_senha(): void
    {
        $this->actingAs($this->user)->get('/minha-conta')->assertOk()->assertSee('Trocar senha')->assertSee('ana@loja.com');

        $this->put('/minha-conta', ['name' => 'Ana Souza'])->assertRedirect();
        $this->assertSame('Ana Souza', $this->user->fresh()->name);

        $this->put('/minha-conta/senha', ['current_password' => 'errada', 'password' => 'novaSenha2', 'password_confirmation' => 'novaSenha2'])
            ->assertSessionHasErrors('current_password');
        $this->put('/minha-conta/senha', ['current_password' => 'senhaAntiga1', 'password' => 'curta', 'password_confirmation' => 'curta'])
            ->assertSessionHasErrors('password');
        $this->put('/minha-conta/senha', ['current_password' => 'senhaAntiga1', 'password' => 'novaSenha2', 'password_confirmation' => 'novaSenha2'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertTrue(Hash::check('novaSenha2', $this->user->fresh()->password));
    }

    public function test_conta_so_com_google_cria_senha_sem_pedir_a_atual(): void
    {
        $this->user->forceFill(['password' => null, 'google_id' => 'g-123'])->save();
        $this->actingAs($this->user)->get('/minha-conta')->assertSee('Criar senha')->assertSee('Entra com Google');
        $this->put('/minha-conta/senha', ['password' => 'novaSenha2', 'password_confirmation' => 'novaSenha2'])->assertSessionHasNoErrors();
        $this->assertTrue($this->user->fresh()->hasPassword());
    }

    public function test_troca_de_email_so_vale_depois_de_confirmar(): void
    {
        Mail::fake();
        app(CompanyProvisioner::class)->create(['name' => 'Outra'], ['name' => 'Beto', 'email' => 'beto@loja.com']);

        $this->actingAs($this->user)->post('/minha-conta/email', ['email' => 'beto@loja.com', 'email_password' => 'senhaAntiga1'])->assertSessionHasErrors('email');
        $this->post('/minha-conta/email', ['email' => 'nova@loja.com', 'email_password' => 'errada'])->assertSessionHasErrors('email_password');
        $this->post('/minha-conta/email', ['email' => 'Nova@Loja.com', 'email_password' => 'senhaAntiga1'])->assertSessionHasNoErrors();

        $this->assertSame('ana@loja.com', $this->user->fresh()->email);
        $url = null;
        Mail::assertSent(ConfirmEmailChangeMail::class, function ($mail) use (&$url) {
            $url = $mail->url;

            return $mail->hasTo('nova@loja.com');
        });

        // Link alterado não vale.
        $this->get(str_replace('nova%40loja.com', 'hacker%40mal.com', $url))->assertForbidden();
        $this->get($url)->assertRedirect('/minha-conta');
        $this->assertSame('nova@loja.com', $this->user->fresh()->email);
    }

    public function test_link_de_outra_pessoa_nao_troca(): void
    {
        $outro = app(CompanyProvisioner::class)->create(['name' => 'Outra'], ['name' => 'Beto', 'email' => 'beto@loja.com']);
        $url = URL::temporarySignedRoute('account.email.confirm', now()->addHour(), ['user' => $this->user->id, 'email' => 'x@y.com']);
        $this->actingAs($outro)->get($url)->assertForbidden();
        $this->assertSame('ana@loja.com', $this->user->fresh()->email);
    }
}
