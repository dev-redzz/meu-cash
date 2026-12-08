<?php

namespace App\Http\Middleware;

use App\Services\NotificationService;
use App\Services\WeeklySummaryService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SyncAlerts
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly WeeklySummaryService $weeklySummary,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')) {
            try {
                $this->notifications->syncIfDue();
                app(\App\Services\BackupService::class)->runIfDue();

                // Fechamento do dia: quem abrir o sistema depois das 18h dispara o envio (se não houver Cron no Railway).
                $daily = app(\App\Services\DailySummaryService::class);
                if ($daily->isDue()) {
                    $company = tenant()->company();
                    dispatch(function () use ($company) {
                        tenant()->run($company, fn () => app(\App\Services\DailySummaryService::class)->sendForCurrentCompany());
                    })->afterResponse();
                }

                if ($this->weeklySummary->isDue()) {
                    $company = tenant()->company();
                    dispatch(function () use ($company) {
                        tenant()->run($company, fn () => app(WeeklySummaryService::class)->sendForCurrentCompany());
                    })->afterResponse();
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $next($request);
    }
}
