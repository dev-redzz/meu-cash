<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogSettingController extends Controller
{
    public function edit(CatalogService $catalog): View
    {
        $company = tenant()->company();
        $settings = $catalog->settings();
        $products = $catalog->products();

        return view('settings.catalog', [
            's' => $settings,
            'slug' => $settings['slug'] ?: $catalog->suggestSlug($company),
            'count' => $products->count(),
            'hidden' => Product::sellable()->where('in_catalog', false)->count(),
            'withoutPhoto' => $products->filter(fn ($p) => empty($p->photos))->count(),
            'withoutDescription' => $products->filter(fn ($p) => ! $p->description)->count(),
            'colors' => CatalogService::COLORS,
            'paymentOptions' => CatalogService::PAYMENTS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $company = tenant()->company();
        $request->merge(['slug' => Str::slug((string) $request->input('slug'))]);

        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'slug' => ['required', 'string', 'min:3', 'max:60', Rule::unique('companies', 'catalog_slug')->ignore($company->id), Rule::notIn(['admin', 'plataforma', 'login', 'api'])],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'intro' => ['nullable', 'string', 'max:160'],
            'show_stock' => ['nullable', 'boolean'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'instagram' => ['nullable', 'string', 'max:40', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'address' => ['nullable', 'string', 'max:160'],
            'hours' => ['nullable', 'string', 'max:120'],
            'highlights' => ['nullable', 'string', 'max:240'],
            'delivery' => ['nullable', 'boolean'],
            'payments' => ['nullable', 'array'],
            'payments.*' => [Rule::in(array_keys(CatalogService::PAYMENTS))],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_cover' => ['nullable', 'boolean'],
        ], [
            'slug.unique' => 'Esse endereço já é de outra loja. Escolha outro.',
            'instagram.regex' => 'Informe só o usuário do Instagram, sem o endereço completo. Ex.: @boutiquedaana',
            'logo.max' => 'A logo pode ter no máximo 2 MB.',
            'cover.max' => 'A capa pode ter no máximo 4 MB.',
        ]);

        $company->update(['catalog_slug' => $data['slug']]);

        Setting::put('catalog_enabled', ! empty($data['enabled']) ? '1' : '0');
        Setting::put('catalog_whatsapp', $data['whatsapp'] ?? '');
        Setting::put('catalog_intro', $data['intro'] ?? '');
        Setting::put('catalog_show_stock', ! empty($data['show_stock']) ? '1' : '0');
        Setting::put('catalog_color', strtolower($data['color'] ?? '#111827'));
        Setting::put('catalog_instagram', ltrim((string) ($data['instagram'] ?? ''), '@'));
        Setting::put('catalog_address', $data['address'] ?? '');
        Setting::put('catalog_hours', $data['hours'] ?? '');
        Setting::put('catalog_highlights', $data['highlights'] ?? '');
        Setting::put('catalog_delivery', ! empty($data['delivery']) ? '1' : '0');
        Setting::put('catalog_payments', implode(',', $data['payments'] ?? []));

        foreach (['logo', 'cover'] as $image) {
            $current = Setting::get("catalog_{$image}");

            if ($request->hasFile($image) || ! empty($data["remove_{$image}"])) {
                if ($current) {
                    Storage::disk('public')->delete($current);
                }
                Setting::put("catalog_{$image}", $request->hasFile($image) ? $request->file($image)->store('catalog/'.$company->id, 'public') : '');
            }
        }

        AuditService::log('configuracoes', 'Catálogo online '.(! empty($data['enabled']) ? 'ligado' : 'desligado'));

        return back()->with('success', ! empty($data['enabled']) ? 'Catálogo publicado. Copie o link e divulgue.' : 'Catálogo salvo (desligado).');
    }
}
