<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Segunda etapa do login: o código de 6 números que chegou no e-mail. */
class TwoFactorController extends Controller
{
    public function create(Request $request, TwoFactorService $twoFactor): View|RedirectResponse
    {
        $pending = $twoFactor->pending($request);
        if (! $pending || ! ($user = User::find($pending['user_id']))) {
            return redirect()->route('login')->with('error', 'O código expirou. Entre de novo para receber outro.');
        }

        return view('auth.two-factor', ['email' => $twoFactor->maskedEmail($user)]);
    }

    public function store(Request $request, TwoFactorService $twoFactor, LoginController $login): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string']], [], ['code' => 'código']);
        $code = preg_replace('/\D/', '', $data['code']);

        if (! $twoFactor->pending($request)) {
            return redirect()->route('login')->with('error', 'O código expirou. Entre de novo para receber outro.');
        }

        $remember = (bool) ($request->session()->get(TwoFactorService::SESSION)['remember'] ?? false);
        $user = strlen($code) === 6 ? $twoFactor->verify($request, $code) : null;

        if (! $user) {
            if (! $twoFactor->pending($request)) {
                return redirect()->route('login')->with('error', 'Código errado muitas vezes. Entre de novo para receber outro.');
            }
            throw ValidationException::withMessages(['code' => 'Código errado. Confira o e-mail e tente de novo.']);
        }

        if (! $user->active) {
            return redirect()->route('login')->with('error', 'Seu acesso foi desativado. Fale com o administrador da sua empresa.');
        }

        return $login->loginAndRedirect($request, $user, $remember, 'com e-mail, senha e código', $request->boolean('trust'));
    }

    public function resend(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $pending = $twoFactor->pending($request);
        if (! $pending || ! ($user = User::find($pending['user_id']))) {
            return redirect()->route('login');
        }

        $key = 'two-factor-resend:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->with('error', 'Espere '.RateLimiter::availableIn($key).' segundos para pedir outro código.');
        }
        RateLimiter::hit($key, 300);

        $twoFactor->start($request, $user, (bool) $pending['remember']);

        return back()->with('success', 'Mandamos um código novo. O anterior não vale mais.');
    }
}
