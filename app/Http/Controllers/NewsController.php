<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "O que há de novo": a lista de novidades do Meu Cash para quem usa o sistema. */
class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $unseen = Announcement::unseenFor($user)->pluck('id')->all();
        $items = Announcement::published()->limit(30)->get();
        $user->forceFill(['news_seen_at' => now()])->save();

        return view('news.index', ['items' => $items, 'unseen' => $unseen]);
    }

    /** "Fechar" no cartão do painel: marca como visto. */
    public function seen(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->forceFill(['news_seen_at' => now()])->save();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }
}
