<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Support\ProductFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Configurações › Produtos › Campos do produto: a loja cria os campos que precisa (IMEI, nº de série...). */
class ProductFieldController extends Controller
{
    public function edit(): View
    {
        return view('tools.fields', ['fields' => ProductFields::all()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'fields' => ['nullable', 'array', 'max:'.ProductFields::MAX],
            'fields.*.key' => ['nullable', 'string', 'max:10'],
            'fields.*.label' => ['nullable', 'string', 'max:30'],
        ], [], ['fields.*.label' => 'nome do campo']);

        $labels = collect($request->input('fields', []))->pluck('label')->map(fn ($l) => mb_strtolower(trim((string) $l)))->filter();
        if ($labels->count() !== $labels->unique()->count()) {
            return back()->withInput()->withErrors(['fields' => 'Tem dois campos com o mesmo nome.']);
        }

        ProductFields::save($request->input('fields', []));
        AuditService::log('configuracao', 'Campos do produto atualizados');

        return back()->with('success', 'Campos salvos. Eles já aparecem no cadastro de produtos e no termo de garantia.');
    }
}
