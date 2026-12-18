<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Plataforma › Novidades: o que aparece em "O que há de novo" para todas as lojas. */
class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('platform.news', ['items' => Announcement::orderByDesc('published_at')->orderByDesc('id')->limit(100)->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Announcement::create($this->data($request) + ['published_at' => now()]);

        return back()->with('success', 'Novidade publicada. Ela aparece para todas as lojas.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Novidade removida.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:400'],
            // Só um caminho do próprio sistema (ex.: /orcamentos), para não virar link para fora.
            'url' => ['nullable', 'string', 'max:255', 'regex:#^/(?!/)[A-Za-z0-9/_\-\#?=&.]*$#'],
        ], ['url.regex' => 'Use um caminho do próprio Meu Cash, começando com / (ex.: /orcamentos).'], ['title' => 'título', 'body' => 'texto', 'url' => 'link']);

        return ['title' => trim($data['title']), 'body' => trim($data['body']), 'url' => $data['url'] ?? null];
    }
}
