<?php

namespace App\Http\Controllers;

use App\Mail\ConfirmEmailChangeMail;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LoginDeviceService;
use App\Services\TwoFactorService;
use App\Support\DeviceName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Minha conta: cada pessoa cuida do próprio nome, e-mail, senha e aparelhos conectados. */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        $sessions = config('session.driver') === 'database'
            ? DB::table('sessions')->where('user_id', $request->user()->id)->orderByDesc('last_activity')->limit(10)->get()
            : collect();

        return view('account.edit', [
            'twoFactorRequired' => app(TwoFactorService::class)->requiredByCompany($request->user()->company_id),
            'user' => $request->user(),
            'sessions' => $sessions,
            'currentSession' => $request->session()->getId(),
        ]);
    }

    public function profile(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']], [], ['name' => 'nome']);
        $request->user()->update(['name' => trim($data['name'])]);

        return back()->with('success', 'Nome atualizado.');
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate([
            'current_password' => [Rule::requiredIf($user->hasPassword()), 'nullable', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['current_password.current_password' => 'A senha atual não confere.'], ['current_password' => 'senha atual', 'password' => 'nova senha']);

        $created = ! $user->hasPassword();
        $user->forceFill(['password' => Hash::make($request->input('password')), 'remember_token' => Str::random(60)])->save();
        $others = $this->endOtherSessions($request);
        AuditService::log('conta', $created ? 'Criou senha de acesso' : 'Trocou a senha', $user);

        return back()->with('success', ($created ? 'Senha criada. Agora você também entra com e-mail e senha.' : 'Senha trocada.')
            .($others ? " Saímos da sua conta em {$others} ".($others === 1 ? 'outro aparelho' : 'outros aparelhos').'.' : ''));
    }

    public function email(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'email_password' => [Rule::requiredIf($user->hasPassword()), 'nullable', 'current_password'],
        ], ['email_password.current_password' => 'A senha não confere.', 'email.unique' => 'Esse e-mail já é usado por outra conta.'], ['email' => 'novo e-mail', 'email_password' => 'senha']);

        $email = mb_strtolower(trim($data['email']));
        if ($email === mb_strtolower($user->email)) {
            return back()->withErrors(['email' => 'Esse já é o seu e-mail.']);
        }

        // Só troca depois que a pessoa confirmar que o novo e-mail é dela.
        $url = URL::temporarySignedRoute('account.email.confirm', now()->addMinutes(60), ['user' => $user->id, 'email' => $email]);
        Mail::to($email)->send(new ConfirmEmailChangeMail($user, $url));

        return back()->with('success', "Enviamos um link para {$email}. Abra o e-mail e confirme para concluir a troca.");
    }

    public function confirmEmail(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->id === $user->id, 403);
        $email = mb_strtolower((string) $request->query('email'));

        if (User::whereRaw('LOWER(email) = ?', [$email])->where('id', '!=', $user->id)->exists()) {
            return redirect()->route('account.edit')->with('error', 'Esse e-mail passou a ser usado por outra conta.');
        }

        $old = $user->email;
        $user->forceFill(['email' => $email, 'email_verified_at' => now()])->save();
        AuditService::log('conta', "Trocou o e-mail de {$old} para {$email}", $user);

        return redirect()->route('account.edit')->with('success', 'E-mail trocado. Use o novo e-mail para entrar.');
    }

    public function logoutOthers(Request $request): RedirectResponse
    {
        $others = $this->endOtherSessions($request);
        $request->user()->forceFill(['remember_token' => Str::random(60)])->save();

        return back()->with('success', $others ? "Pronto: saímos da sua conta em {$others} ".($others === 1 ? 'outro aparelho' : 'outros aparelhos').'.' : 'Nenhum outro aparelho estava conectado.');
    }

    /** Liga ou desliga o login em duas etapas da própria conta. */
    public function twoFactor(Request $request, TwoFactorService $twoFactor, LoginDeviceService $devices): RedirectResponse
    {
        $user = $request->user();
        $enable = $request->boolean('enabled');

        if (! $user->hasPassword()) {
            return back()->with('error', 'Você entra com o Google, que já pede a verificação dele. Crie uma senha primeiro se quiser entrar também com e-mail e senha.');
        }

        if (! $enable) {
            if ($twoFactor->requiredByCompany($user->company_id)) {
                return back()->with('error', 'Sua empresa exige o login em duas etapas. Só um administrador pode mudar isso em Configurações › Equipe.');
            }
            $request->validate(['two_factor_password' => ['required', 'current_password']], ['two_factor_password.current_password' => 'A senha não confere.', 'two_factor_password.required' => 'Digite sua senha para desligar.'], ['two_factor_password' => 'senha']);
        }

        $user->forceFill(['two_factor' => $enable])->save();
        if ($enable) {
            // Este aparelho já está com a pessoa: fica confirmado e não pede código agora.
            $devices->register($request, $user, true);
        }
        AuditService::log('conta', $enable ? 'Ligou o login em duas etapas' : 'Desligou o login em duas etapas', $user);

        return back()->with('success', $enable
            ? 'Login em duas etapas ligado. Em aparelho novo, vamos pedir um código enviado para '.$user->email.'.'
            : 'Login em duas etapas desligado.');
    }

    /** Tira a conta de um aparelho só. O aparelho é identificado por uma chave derivada da sessão. */
    public function logoutDevice(Request $request, string $key): RedirectResponse
    {
        if (config('session.driver') !== 'database') {
            return back();
        }

        $current = $request->session()->getId();
        $session = DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $current)->get(['id', 'user_agent'])
            ->first(fn ($s) => hash_equals(DeviceName::sessionKey($s->id), $key));

        if (! $session) {
            return back()->with('error', 'Esse aparelho já não está conectado.');
        }

        DB::table('sessions')->where('id', $session->id)->delete();
        // Sem isso, o "lembrar de mim" daquele aparelho entraria de novo sozinho.
        $request->user()->forceFill(['remember_token' => Str::random(60)])->save();
        $name = DeviceName::from($session->user_agent)[0];
        AuditService::log('conta', "Tirou a conta do aparelho {$name}", $request->user());

        return back()->with('success', "Pronto: sua conta saiu do {$name}.");
    }

    private function endOtherSessions(Request $request): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
    }
}
