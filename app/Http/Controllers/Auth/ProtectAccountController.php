<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LoginDeviceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Link "Não foi você?" do e-mail de acesso novo. Abre uma tela de confirmação primeiro
 * (leitores de e-mail costumam abrir links sozinhos) e só age quando a pessoa confirma.
 */
class ProtectAccountController extends Controller
{
    public function show(User $user): View
    {
        return view('auth.protect', ['user' => $user]);
    }

    public function store(Request $request, User $user, LoginDeviceService $devices): RedirectResponse
    {
        $ended = $devices->protect($user);

        if ($user->company) {
            tenant()->run($user->company, fn () => AuditService::log('conta', "Usou \"Não fui eu\": saiu de {$ended} ".($ended === 1 ? 'aparelho' : 'aparelhos'), $user));
        }

        if (Auth::id() === $user->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('password.request')->with('success', 'Pronto: sua conta saiu de todos os aparelhos. Agora crie uma senha nova pelo e-mail abaixo.');
    }
}
