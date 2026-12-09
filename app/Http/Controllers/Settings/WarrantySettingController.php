<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\WarrantyService;
use App\Support\WarrantyTemplates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarrantySettingController extends Controller
{
    public function __construct(private readonly WarrantyService $warranty)
    {
    }

    public function edit(): View
    {
        return view('settings.warranty', ['s' => $this->warranty->settings(), 'niches' => WarrantyTemplates::options()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'niche' => ['required', Rule::in(array_keys(WarrantyTemplates::NICHES))],
            'days' => ['required', 'integer', 'min:1', 'max:3650'],
            'city' => ['nullable', 'string', 'max:80'],
            'covers' => ['nullable', 'string', 'max:3000'],
            'excludes' => ['nullable', 'string', 'max:3000'],
            'conditions' => ['nullable', 'string', 'max:5000'],
            'declaration' => ['nullable', 'string', 'max:800'],
            'reset' => ['nullable', 'boolean'],
        ], [], ['days' => 'prazo', 'niche' => 'tipo de loja']);

        if ($request->boolean('reset')) {
            $this->warranty->reset($data['niche'], $data['city'] ?? null);
            \App\Models\Setting::put('warranty_enabled', $request->boolean('enabled') ? '1' : '0');

            return back()->with('success', 'Textos trocados pelo modelo de "'.WarrantyTemplates::get($data['niche'])['label'].'".');
        }

        $this->warranty->save($data + ['enabled' => $request->boolean('enabled')]);
        AuditService::log('configuracao', 'Termo de garantia atualizado');

        return back()->with('success', 'Termo de garantia salvo.');
    }
}
