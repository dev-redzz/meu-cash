<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\DailySummaryService;
use Illuminate\Console\Command;

class DailySummaryCommand extends Command
{
    protected $signature = 'meucash:resumo-diario';

    protected $description = 'Envia por e-mail o fechamento do dia (18h) para os administradores de cada empresa com movimento';

    public function handle(DailySummaryService $service): int
    {
        $sent = 0;
        Company::where('active', true)->each(function (Company $company) use ($service, &$sent) {
            $sent += tenant()->run($company, fn () => $service->sendForCurrentCompany());
        });
        $this->info("Resumos enviados: {$sent}.");

        return self::SUCCESS;
    }
}
