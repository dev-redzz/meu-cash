<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Configurações › Segurança: login em duas etapas da equipe e onde cada pessoa está conectada. */
class SecurityController extends Controller
{
    public function index(): View
    {
        $users = User::where('company_id', tenant_id())->orderBy('name')->get();
        $sessions = config('session.driver') === 'database'
            ? DB::table('sessions')->whereIn('user_id', $users->pluck('id'))
                ->selectRaw('user_id, count(*) as total, max(last_activity) as last')->groupBy('user_id')->get()->keyBy('user_id')
            : collect();
        $lastDevice = UserDevice::whereIn('user_id', $users->pluck('id'))
            ->selectRaw('user_id, max(last_used_at) as last')->groupBy('user_id')->pluck('last', 'user_id');

        return view('settings.security', [
            'users' => $users,
            'sessions' => $sessions,
            'lastDevice' => $lastDevice,
            'required' => Setting::get('require_two_factor', '0') === '1',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $required = $request->boolean('require_two_factor');
        Setting::put('require_two_factor', $required ? '1' : '0');
        AuditService::log('seguranca', $required ? 'Passou a exigir login em duas etapas da equipe' : 'Deixou de exigir login em duas etapas da equipe');

        return back()->with('success', $required
            ? 'Pronto: quem entrar com e-mail e senha num aparelho novo vai precisar do código do e-mail.'
            : 'O login em duas etapas agora é escolha de cada pessoa.');
    }

    /** Tira uma pessoa da equipe de todos os aparelhos (ex.: celular perdido ou funcionário que saiu). */
    public function logoutUser(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->company_id === tenant_id(), 404);
        if ($user->is($request->user())) {
            return back()->with('error', 'Para a sua própria conta, use Minha conta › Aparelhos conectados.');
        }

        $ended = config('session.driver') === 'database' ? DB::table('sessions')->where('user_id', $user->id)->delete() : 0;
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        AuditService::log('seguranca', "Tirou {$user->name} de todos os aparelhos", $user);

        return back()->with('success', "{$user->firstName()} saiu de ".($ended === 1 ? '1 aparelho' : "{$ended} aparelhos").'. Na próxima vez vai precisar entrar de novo.');
    }
}
