<?php

namespace App\Services;

use App\Mail\NewLoginMail;
use App\Models\User;
use App\Models\UserDevice;
use App\Support\DeviceName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Reconhece o aparelho a cada login. Aparelho que a pessoa nunca usou gera o e-mail
 * "Novo acesso à sua conta", com um link para sair de tudo caso não tenha sido ela.
 */
class LoginDeviceService
{
    public const COOKIE = 'mc_aparelho';

    public function register(Request $request, User $user): ?UserDevice
    {
        $token = (string) $request->cookie(self::COOKIE);
        if (! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            $token = Str::random(40);
        }
        // 5 anos: o aparelho continua conhecido mesmo depois de sair da conta.
        Cookie::queue(Cookie::make(self::COOKIE, $token, 60 * 24 * 365 * 5, null, null, null, true, false, 'lax'));

        $hash = hash('sha256', $token);
        $name = DeviceName::from($request->userAgent())[0];
        $known = UserDevice::where('user_id', $user->id)->where('token_hash', $hash)->first();

        if ($known) {
            $known->update(['ip' => $request->ip(), 'last_used_at' => now(), 'name' => $name]);

            return null;
        }

        $firstEver = ! UserDevice::where('user_id', $user->id)->exists();
        $device = UserDevice::create(['user_id' => $user->id, 'token_hash' => $hash, 'name' => $name, 'ip' => $request->ip(), 'last_used_at' => now()]);

        // O primeiro aparelho (cadastro, ou primeiro login depois desta função existir) não gera aviso.
        if (! $firstEver) {
            try {
                Mail::to($user->email, $user->name)->send(new NewLoginMail($user, $device, $this->protectUrl($user)));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $device;
    }

    public function protectUrl(User $user): string
    {
        return URL::temporarySignedRoute('account.protect', now()->addDays(3), ['user' => $user->id]);
    }

    /** "Não fui eu": sai de todos os aparelhos e esquece os aparelhos conhecidos. */
    public function protect(User $user): int
    {
        $ended = config('session.driver') === 'database'
            ? DB::table('sessions')->where('user_id', $user->id)->delete()
            : 0;
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        UserDevice::where('user_id', $user->id)->delete();

        return $ended;
    }
}
