<?php

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Models\Approval;
use App\Models\Category;
use App\Models\Sale;
use App\Services\AuditService;
use App\Services\SellerPerformanceService;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerController extends Controller
{
    public function __invoke(Request $request, SellerPerformanceService $performance): View
    {
        $period = Period::fromRequest($request, 'mes');
        $rows = $performance->forPeriod($period);
        $sold = $rows->where('sales', '>', 0);

        return view('sellers.index', [
            'period' => $period,
            'rows' => $rows,
            'companyGoal' => $performance->companyGoal(),
            'categoryGoals' => $performance->categoryGoals(),
            'categories' => Category::ofType(CategoryType::Produto)->get(),
            'approvals' => Approval::with('user')->pending()->latest('id')->limit(8)->get(),
            'team' => (object) [
                'ticket' => $sold->sum('sales') > 0 ? round($sold->sum('revenue') / $sold->sum('sales'), 2) : 0,
                'discount_pct' => round($sold->avg('discount_pct') ?? 0, 1),
                'items_per_sale' => round($sold->avg('items_per_sale') ?? 0, 1),
            ],
            'totals' => [
                'sales' => $rows->sum('sales'),
                'revenue' => $rows->sum('revenue'),
                'commission' => $rows->sum('commission'),
            ],
        ]);
    }

    /** Comissão própria e meta do mês de cada categoria. */
    public function categories(Request $request): RedirectResponse
    {
        foreach (Category::ofType(CategoryType::Produto)->get() as $category) {
            $rate = $request->input("rate.{$category->id}");
            $goal = $request->input("goal.{$category->id}");
            $rate = filled($rate) ? min(100, max(0, (float) to_decimal($rate))) : null;
            $goal = filled($goal) ? max(0, (float) to_decimal($goal)) : null;
            $category->update(['commission_rate' => $rate, 'monthly_goal' => $goal ?: null]);
        }
        AuditService::log('configuracoes', 'Comissões e metas por categoria atualizadas');

        return back()->with('success', 'Regras por categoria salvas.');
    }

    /** Painel do vendedor: as próprias vendas, comissão e meta do mês. */
    public function mine(Request $request, SellerPerformanceService $performance): View
    {
        $user = $request->user();
        $period = Period::fromRequest($request, 'mes');
        $rows = $performance->forPeriod($period);
        $me = $rows->firstWhere(fn ($r) => $r->user->id === $user->id);
        $position = $rows->search(fn ($r) => $r->user->id === $user->id);

        return view('sellers.mine', [
            'period' => $period,
            'me' => $me,
            'position' => $position === false ? null : $position + 1,
            'teamSize' => $rows->count(),
            'goal' => $performance->userGoal($user),
            'sales' => Sale::with('customer')->where('user_id', $user->id)->whereBetween('sale_date', [$period->startDate(), $period->endDate()])
                ->latest('sale_date')->latest('id')->limit(30)->get(),
        ]);
    }
}
