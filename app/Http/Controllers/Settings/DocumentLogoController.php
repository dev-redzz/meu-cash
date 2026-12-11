<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Support\DocumentLogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Logo da loja no termo de garantia e no comprovante. */
class DocumentLogoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => [DocumentLogo::path() ? 'nullable' : 'required', 'string', 'max:1200000'],
            'bg' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], ['logo.required' => 'Escolha a imagem da logo.'], ['bg' => 'cor do fundo']);

        if ($request->filled('logo') && ($error = DocumentLogo::store($request->input('logo')))) {
            return back()->withErrors(['logo' => $error]);
        }
        DocumentLogo::setBackground($request->input('bg'));
        AuditService::log('configuracao', 'Logo dos documentos atualizada');

        return back()->with('success', 'Logo salva.');
    }

    public function destroy(): RedirectResponse
    {
        DocumentLogo::remove();

        return back()->with('success', 'Logo removida. Os documentos voltam a usar a logo do Meu Cash.');
    }

    /** Mostra a logo atual na tela de configurações. */
    public function show(): Response
    {
        $path = DocumentLogo::path();
        abort_unless($path, 404);

        return response(\Illuminate\Support\Facades\Storage::disk('local')->get($path), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=60']);
    }
}
