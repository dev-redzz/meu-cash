<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\DailySummaryMail;
use App\Models\FinancialTransaction;
use App\Models\Installment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Support\Period;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Fechamento do dia: por e-mail às 18h e pronto para mandar no WhatsApp da dona. */
class DailySummaryService
{
    public const HOUR = 18;

    public function __construct(private readonly FinanceService $finance)
    {
    }

    public function build(?Carbon $day = null): array
    {
        $day ??= Carbon::today();
        $date = $day->toDateString();
        $period = new Period($day->copy()->startOfDay(), $day->copy()->endOfDay(), 'personalizado');
        $money = $this->finance->summary($period);
        $tomorrow = $day->copy()->addDay()->toDateString();

        return [
            'company' => tenant()->company()->name,
            'day' => $day,
            'sales_count' => Sale::completed()->whereDate('sale_date', $date)->count(),
            'revenue' => round((float) Sale::completed()->whereDate('sale_date', $date)->sum('total'), 2),
            'received' => $money['received'],
            'pix' => round((float) FinancialTransaction::where('type', 'entrada')->whereDate('date', $date)->where('payment_method', 'pix')->sum('amount'), 2),
            'installments_paid' => Installment::where('status', 'pago')->whereDate('paid_at', $date)->count(),
            'due_tomorrow' => Installment::open()->whereDate('due_date', $tomorrow)->count(),
            'overdue' => Installment::open()->whereDate('due_date', '<=', $date)->count(),
            'restock' => Product::lowStock()->count(),
        ];
    }

    /** Texto para o WhatsApp (negrito com *). */
    public function text(array $s): string
    {
        $pending = array_filter([
            $s['due_tomorrow'] ? $s['due_tomorrow'].' '.($s['due_tomorrow'] === 1 ? 'parcela vence' : 'parcelas vencem').' amanhã' : null,
            $s['overdue'] ? $s['overdue'].' '.($s['overdue'] === 1 ? 'cobrança atrasada' : 'cobranças atrasadas') : null,
            $s['restock'] ? $s['restock'].' '.($s['restock'] === 1 ? 'produto para repor' : 'produtos para repor') : null,
        ]);

        return implode("\n", array_filter([
            '*'.$s['company'].', '.$s['day']->locale('pt_BR')->translatedFormat('l').', '.$s['day']->format('d/m').'*',
            '',
            'Vendas: '.$s['sales_count'].', total '.$this->plain(money($s['revenue'])),
            'Entrou no caixa: '.$this->plain(money($s['received'])).($s['pix'] > 0 ? ' (Pix: '.$this->plain(money($s['pix'])).')' : ''),
            'Parcelas pagas hoje: '.$s['installments_paid'],
            '',
            $pending ? 'Para amanhã: '.$this->join($pending) : 'Para amanhã: nada pendente.',
        ], fn ($l) => $l !== null));
    }

    public function whatsappLink(array $s): ?string
    {
        $phone = preg_replace('/\D/', '', (string) tenant()->company()->phone);
        if (strlen($phone) < 10) {
            return null;
        }
        if (strlen($phone) <= 11) {
            $phone = '55'.$phone;
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($this->text($s));
    }

    public function isDue(): bool
    {
        return now()->hour >= self::HOUR
            && Setting::get('daily_summary', '1') === '1'
            && Setting::get('daily_summary_last') !== Carbon::today()->toDateString();
    }

    /** Envia o resumo de hoje aos administradores (uma vez por dia, só se houve movimento). */
    public function sendForCurrentCompany(): int
    {
        if (! $this->isDue()) {
            return 0;
        }

        $lock = Cache::lock('daily-summary:'.tenant_id().':'.Carbon::today()->toDateString(), 300);
        if (! $lock->get()) {
            return 0;
        }

        try {
            if (! $this->isDue()) {
                return 0;
            }
            Setting::put('daily_summary_last', Carbon::today()->toDateString());

            $summary = $this->build();
            if ($summary['sales_count'] === 0 && $summary['received'] <= 0 && $summary['installments_paid'] === 0) {
                return 0;
            }

            $sent = 0;
            User::where('company_id', tenant_id())->where('role', UserRole::Admin->value)->where('active', true)->get()
                ->each(function (User $user) use ($summary, &$sent) {
                    try {
                        Mail::to($user->email, $user->name)->send(new DailySummaryMail($summary, $this->text($summary), $user));
                        $sent++;
                    } catch (\Throwable $e) {
                        Log::warning("Resumo do dia não enviado para {$user->email}: ".$e->getMessage());
                    }
                });

            return $sent;
        } finally {
            $lock->release();
        }
    }

    private function plain(string $money): string
    {
        return str_replace("\u{00A0}", ' ', $money);
    }

    private function join(array $parts): string
    {
        $last = array_pop($parts);

        return $parts ? implode(', ', $parts).' e '.$last : $last;
    }
}
