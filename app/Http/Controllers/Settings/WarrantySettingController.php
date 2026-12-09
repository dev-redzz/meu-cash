<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\WarrantyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarrantySettingController extends Controller
{
    public function __construct(private readonly WarrantyService $warranty)
    {
    }

    public function edit(): View
    {
        return view('settings.warranty', ['s' => $this->warranty->settings()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:3650'],
            'city' => ['nullable', 'string', 'max:80'],
            'covers' => ['nullable', 'string', 'max:3000'],
            'excludes' => ['nullable', 'string', 'max:3000'],
            'conditions' => ['nullable', 'string', 'max:5000'],
            'declaration' => ['nullable', 'string', 'max:800'],
        ], [], ['days' => 'prazo']);
        $data['enabled'] = $request->boolean('enabled');
        $data['serial'] = $request->boolean('serial');

        if ($request->boolean('reset')) {
            foreach ([...WarrantyService::LISTS, 'declaration'] as $key) {
                $data[$key] = '';
            }
        }

        $this->warranty->save($data);
        AuditService::log('configuracao', 'Termo de garantia atualizado');

        return back()->with('success', $request->boolean('reset') ? 'Textos voltaram para o padrão.' : 'Termo de garantia salvo.');
    }
}
