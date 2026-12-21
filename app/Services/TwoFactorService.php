<?php

namespace App\Services;

use App\Mail\TwoFactorCodeMail;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Login em duas etapas: quem entra com e-mail e senha num aparelho não confirmado
 * recebe um código de 6 números no e-mail. Quem entra com Google já tem a verificação do Google.
 */
class TwoFactorService
{
    public const SESSION = 'two_factor';

    public const MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function __construct(private LoginDeviceService $devices)
    {
    }

    /** A empresa exige de todo mundo? */
    public function requiredByCompany(?int $companyId): bool
    {
        if (! $companyId) {
            return false;
        }

        return tenant()->run(\App\Models\Company::find($companyId), fn () => Setting::get('require_two_factor', '0') === '1');
    }

    public function enabledFor(User $user): bool
    {
        return $user->two_factor || $this->requiredByCompany($user->company_id);
    }

    public function needsCode(Request $request, User $user): bool
    {
        return $this->enabledFor($user) && ! $this->devices->trusted($request, $user);
    }

    /** Gera o código, guarda na sessão (só o hash) e manda por e-mail. */
    public function start(Request $request, User $user, bool $remember): void
    {
        $code = (string) random_int(100000, 999999);
        $request->session()->put(self::SESSION, [
            'user_id' => $user->id,
            'hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::MINUTES)->timestamp,
            'attempts' => 0,
            'remember' => $remember,
            'sent_at' => now()->timestamp,
        ]);

        Mail::to($user->email, $user->name)->send(new TwoFactorCodeMail($user, $code, self::MINUTES));
    }

    /** @return array{user_id:int, hash:string, expires_at:int, attempts:int, remember:bool, sent_at:int}|null */
    public function pending(Request $request): ?array
    {
        $data = $request->session()->get(self::SESSION);

        return is_array($data) && ($data['expires_at'] ?? 0) >= now()->timestamp ? $data : null;
    }

    /** Confere o código. Devolve o usuário se estiver certo; null se errado (e conta a tentativa). */
    public function verify(Request $request, string $code): ?User
    {
        $data = $this->pending($request);
        if (! $data) {
            return null;
        }

        if (! Hash::check($code, $data['hash'])) {
            $data['attempts']++;
            $data['attempts'] >= self::MAX_ATTEMPTS
                ? $request->session()->forget(self::SESSION)
                : $request->session()->put(self::SESSION, $data);

            return null;
        }

        $request->session()->forget(self::SESSION);

        return User::find($data['user_id']);
    }

    public function maskedEmail(User $user): string
    {
        [$name, $domain] = explode('@', $user->email, 2) + [1 => ''];

        return mb_substr($name, 0, 1).str_repeat('•', max(1, min(6, mb_strlen($name) - 1))).'@'.$domain;
    }
}
