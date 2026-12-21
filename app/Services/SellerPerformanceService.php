<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Support\Period;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SellerPerformanceService
{
    public function forPeriod(Period $period): Collection
    {
        $stats = Sale::completed()
            ->whereBetween('sale_date', [$period->startDate(), $period->endDate()])
            ->selectRaw('user_id, COUNT(*) as sales, SUM(total) as revenue, SUM(profit) as profit, SUM(commission) as commission, SUM(discount) as discount, SUM(subtotal) as subtotal')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $month = $this->monthRevenueByUser();
        $items = \App\Models\SaleItem::query()->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'concluida')->whereBetween('sales.sale_date', [$period->startDate(), $period->endDate()])
            ->where('sales.company_id', tenant_id())
            ->groupBy('sales.user_id')->selectRaw('sales.user_id, SUM(sale_items.quantity) as units')->pluck('units', 'user_id');

        return User::where('company_id', tenant_id())
            ->orderBy('name')
            ->get()
            ->map(function (User $user) use ($stats, $month, $items) {
                $row = $stats->get($user->id);
                $goal = (float) $user->monthly_goal;
                $monthRevenue = (float) ($month[$user->id] ?? 0);

                return (object) [
                    'user' => $user,
                    'sales' => (int) ($row->sales ?? 0),
                    'revenue' => round((float) ($row->revenue ?? 0), 2),
                    'profit' => round((float) ($row->profit ?? 0), 2),
                    'commission' => round((float) ($row->commission ?? 0), 2),
                    'goal' => $goal,
                    'month_revenue' => $monthRevenue,
                    'progress' => $goal > 0 ? round($monthRevenue / $goal * 100, 1) : null,
                    'ticket' => ($row->sales ?? 0) > 0 ? round((float) $row->revenue / $row->sales, 2) : 0,
                    'discount_pct' => ($row->subtotal ?? 0) > 0 ? round((float) $row->discount / (float) $row->subtotal * 100, 1) : 0,
                    'items_per_sale' => ($row->sales ?? 0) > 0 ? round((int) ($items[$user->id] ?? 0) / $row->sales, 1) : 0,
                ];
            })
            ->filter(fn ($row) => $row->user->active || $row->sales > 0)
            ->sortByDesc('revenue')
            ->values();
    }

    /** Meta do mês de cada categoria que tem meta, com o vendido até hoje. */
    public function categoryGoals(): Collection
    {
        $cats = \App\Models\Category::where('monthly_goal', '>', 0)->orderBy('name')->get();
        if ($cats->isEmpty()) {
            return collect();
        }
        $sold = \App\Models\SaleItem::query()->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'concluida')->where('sales.company_id', tenant_id())
            ->whereBetween('sales.sale_date', [Carbon::today()->startOfMonth()->toDateString(), Carbon::today()->endOfMonth()->toDateString()])
            ->whereIn('products.category_id', $cats->pluck('id'))
            ->groupBy('products.category_id')->selectRaw('products.category_id, SUM(sale_items.total) as total')->pluck('total', 'category_id');

        return $cats->map(fn ($c) => (object) (['category' => $c] + (array) $this->goal((float) $c->monthly_goal, (float) ($sold[$c->id] ?? 0))));
    }

    public function companyGoal(): ?object
    {
        $goal = (float) Setting::get('monthly_goal', 0);

        if ($goal <= 0) {
            return null;
        }

        return $this->goal($goal, (float) array_sum($this->monthRevenueByUser()));
    }

    public function userGoal(User $user): ?object
    {
        $goal = (float) $user->monthly_goal;

        if ($goal <= 0) {
            return null;
        }

        return $this->goal($goal, (float) ($this->monthRevenueByUser()[$user->id] ?? 0));
    }

    private function goal(float $goal, float $done): object
    {
        $today = Carbon::today();
        $daysLeft = (int) $today->diffInDays($today->copy()->endOfMonth()) + 1;
        $missing = max(0, $goal - $done);

        return (object) [
            'goal' => $goal,
            'done' => round($done, 2),
            'progress' => round($done / $goal * 100, 1),
            'missing' => round($missing, 2),
            'per_day' => $missing > 0 ? round($missing / $daysLeft, 2) : 0,
            'days_left' => $daysLeft,
        ];
    }

    private function monthRevenueByUser(): array
    {
        return Sale::completed()
            ->whereBetween('sale_date', [Carbon::today()->startOfMonth()->toDateString(), Carbon::today()->endOfMonth()->toDateString()])
            ->selectRaw('user_id, SUM(total) as revenue')
            ->groupBy('user_id')
            ->pluck('revenue', 'user_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }
}
