<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\ErrorReport;
use App\Models\Feedback;
use App\Services\BackupService;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PlatformController extends Controller
{
    public function index(Request $request): View
    {
        $monthStart = Carbon::today()->startOfMonth()->toDateString();

        $companies = Company::query()
            ->when($request->input('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('document', 'like', "%{$term}%")
                ->orWhereIn('id', DB::table('users')->where('email', 'like', "%{$term}%")->select('company_id'))))
            ->when($request->input('situacao') === 'ativas', fn ($q) => $q->where('active', true))
            ->when($request->input('situacao') === 'suspensas', fn ($q) => $q->where('active', false))
            ->addSelect([
                'users_count' => DB::table('users')->selectRaw('COUNT(*)')->whereColumn('users.company_id', 'companies.id'),
                'owner_email' => DB::table('users')->select('email')->whereColumn('users.company_id', 'companies.id')->where('role', 'admin')->orderBy('id')->limit(1),
                'products_count' => DB::table('products')->selectRaw('COUNT(*)')->whereColumn('products.company_id', 'companies.id'),
                'sales_count' => DB::table('sales')->selectRaw('COUNT(*)')->whereColumn('sales.company_id', 'companies.id')->where('status', 'concluida'),
                'month_revenue' => DB::table('sales')->selectRaw('COALESCE(SUM(total), 0)')->whereColumn('sales.company_id', 'companies.id')->where('status', 'concluida')->where('sale_date', '>=', $monthStart),
                'last_activity' => DB::table('audit_logs')->selectRaw('MAX(created_at)')->whereColumn('audit_logs.company_id', 'companies.id'),
            ])
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $since = Carbon::now()->subDays(7);

        $billing = app(\App\Services\Payments\SubscriptionService::class);
        $companies->getCollection()->each(fn ($c) => $c->setAttribute('plan', $billing->status($c)));

        return view('platform.index', [
            'companies' => $companies,
            'billingEnabled' => $billing->enabled(),
            'subscriptionsMonth' => (float) \App\Models\SubscriptionPayment::where('status', 'pago')->where('paid_at', '>=', $monthStart)->sum('amount'),
            'backup' => app(BackupService::class)->lastStatus(),
            'backupRecipients' => app(BackupService::class)->recipients(),
            'openErrors' => ErrorReport::whereNull('resolved_at')->count(),
            'unreadFeedback' => Feedback::whereNull('read_at')->count(),
            'totalFeedback' => Feedback::count(),
            'errorsToday' => ErrorReport::where('last_seen_at', '>=', today())->sum('count'),
            'stats' => [
                'companies' => Company::count(),
                'active' => Company::where('active', true)->count(),
                'new_month' => Company::where('created_at', '>=', $monthStart)->count(),
                'users' => DB::table('users')->count(),
                'active_week' => DB::table('audit_logs')->where('created_at', '>=', $since)->distinct()->count('company_id'),
                'sales_month' => (int) DB::table('sales')->where('status', 'concluida')->where('sale_date', '>=', $monthStart)->count(),
            ],
        ]);
    }

    public function toggle(Request $request, Company $company): RedirectResponse
    {
        if ($company->id === $request->user()->company_id) {
            return back()->with('error', 'Você não pode suspender a própria empresa.');
        }

        $company->update(['active' => ! $company->active]);
        AuditService::log('configuracoes', ($company->active ? 'Reativou' : 'Suspendeu')." a empresa {$company->name} (#{$company->id}) pela plataforma");

        return back()->with('success', "Empresa {$company->name} ".($company->active ? 'reativada.' : 'suspensa.'));
    }

    /* ---------- Assinatura ---------- */

    public function courtesy(Request $request, Company $company, \App\Services\Payments\SubscriptionService $billing): RedirectResponse
    {
        $days = (int) $request->validate(['days' => ['required', 'integer', 'min:1', 'max:366']])['days'];
        $billing->courtesy($company, $days);

        return back()->with('success', "{$company->name} ganhou {$days} dias. Assinatura até ".$company->fresh()->paid_until->format('d/m/Y').'.');
    }

    public function exempt(Company $company): RedirectResponse
    {
        $company->update(['billing_exempt' => ! $company->billing_exempt]);
        AuditService::log('configuracoes', ($company->billing_exempt ? 'Isentou' : 'Voltou a cobrar')." a empresa {$company->name} (#{$company->id}) pela plataforma");

        return back()->with('success', $company->billing_exempt ? "{$company->name} não paga assinatura." : "{$company->name} volta a pagar a assinatura.");
    }

    /* ---------- Backup ---------- */

    public function backupNow(BackupService $backup): RedirectResponse
    {
        $status = $backup->run();
        AuditService::log('configuracoes', 'Backup manual pela plataforma: '.$status['message']);

        return back()->with($status['ok'] ? 'success' : 'error', $status['message']);
    }

    public function backupDownload(BackupService $backup): BinaryFileResponse
    {
        AuditService::log('configuracoes', 'Baixou o backup completo do banco pela plataforma');

        return response()->download($backup->dump())->deleteFileAfterSend();
    }

    /* ---------- Erros ---------- */

    public function errors(Request $request): View
    {
        $resolved = $request->input('ver') === 'resolvidos';

        return view('platform.errors', [
            'reports' => ErrorReport::with(['company', 'user'])
                ->when($resolved, fn ($q) => $q->whereNotNull('resolved_at'), fn ($q) => $q->whereNull('resolved_at'))
                ->latest('last_seen_at')->paginate(30)->withQueryString(),
            'resolved' => $resolved,
            'openCount' => ErrorReport::whereNull('resolved_at')->count(),
            'resolvedCount' => ErrorReport::whereNotNull('resolved_at')->count(),
        ]);
    }

    public function resolveError(ErrorReport $report): RedirectResponse
    {
        $report->update(['resolved_at' => now()]);

        return back()->with('success', 'Erro marcado como resolvido. Se acontecer de novo, ele volta para a lista.');
    }

    public function clearResolved(): RedirectResponse
    {
        $count = ErrorReport::whereNotNull('resolved_at')->delete();

        return back()->with('success', $count.' erros resolvidos apagados.');
    }

    /* ---------- Sugestões (versão beta) ---------- */

    public function feedback(): View
    {
        return view('platform.feedback', [
            'items' => Feedback::with(['company', 'user'])->latest()->paginate(30),
            'unread' => Feedback::whereNull('read_at')->count(),
        ]);
    }

    public function feedbackRead(): RedirectResponse
    {
        Feedback::whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Tudo marcado como lido.');
    }

    /** Responde um chamado: a resposta aparece em Ajuda e suporte e chega no sino da empresa. */
    public function feedbackReply(Request $request, Feedback $feedback): RedirectResponse
    {
        $data = $request->validate(['reply' => ['required', 'string', 'min:2', 'max:3000'], 'status' => ['required', 'in:respondido,resolvido']]);
        $feedback->update(['reply' => $data['reply'], 'status' => $data['status'], 'replied_at' => now(), 'read_at' => $feedback->read_at ?? now()]);

        if ($feedback->company) {
            tenant()->run($feedback->company, fn () => app(\App\Services\NotificationService::class)->notify(
                'chamado', 'O suporte respondeu seu chamado #'.$feedback->id, \Illuminate\Support\Str::limit($data['reply'], 140), route('help.index').'#chamados',
            ));
        }

        return back()->with('success', 'Resposta enviada.');
    }
}
