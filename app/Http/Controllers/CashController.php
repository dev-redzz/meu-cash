<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Models\CashMovement;
use App\Models\CashSession;
use App\Models\FinancialTransaction;
use App\Services\AuditService;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Caixa do dia: abertura com troco, retiradas, reforços e fechamento com conferência por forma de pagamento. */
class CashController extends Controller
{
    public function index(): View
    {
        $session = CashSession::with('movements.user', 'opener')->whereNull('closed_at')->latest('id')->first();

        return view('cash.index', [
            'session' => $session,
            'totals' => $session ? $this->totals($session) : null,
            'methods' => PaymentMethod::receiving(),
            'history' => CashSession::with('opener', 'closer')->whereNotNull('closed_at')->latest('closed_at')->limit(10)->get(),
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        $data = $this->money($request, ['opening_amount']);
        $request->merge($data)->validate(['opening_amount' => ['required', 'numeric', 'min:0', 'max:9999999']]);
        if (CashSession::current()) {
            return back()->with('error', 'O caixa já está aberto.');
        }

        CashSession::create(['opened_by' => $request->user()->id, 'opened_at' => now(), 'opening_amount' => $data['opening_amount']]);
        AuditService::log('caixa_aberto', 'Caixa aberto com '.money((float) $data['opening_amount']).' de troco');

        return back()->with('success', 'Caixa aberto.');
    }

    public function move(Request $request): RedirectResponse
    {
        $data = $this->money($request, ['amount']);
        $request->merge($data)->validate([
            'type' => ['required', 'in:sangria,suprimento'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $session = CashSession::current() ?? abort(404);

        CashMovement::create(['cash_session_id' => $session->id, 'user_id' => $request->user()->id, 'type' => $request->input('type'), 'amount' => $data['amount'], 'note' => $request->input('note')]);
        AuditService::log('caixa_movimento', CashMovement::TYPES[$request->input('type')].' de '.money((float) $data['amount']));

        return back()->with('success', CashMovement::TYPES[$request->input('type')].' registrada.');
    }

    public function close(Request $request, FinanceService $finance): RedirectResponse
    {
        $session = CashSession::current() ?? abort(404);
        $counts = collect($request->input('counts', []))->map(fn ($v) => filled($v) ? to_decimal($v) : null)->filter(fn ($v) => $v !== null);
        $request->merge(['counts' => $counts->all()])->validate([
            'counts.dinheiro' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'counts.*' => ['numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], ['counts.dinheiro.required' => 'Conte o dinheiro da gaveta para fechar.']);

        DB::transaction(function () use ($session, $counts, $request, $finance) {
            $totals = $this->totals($session);
            $session->update([
                'closed_by' => $request->user()->id,
                'closed_at' => now(),
                'expected_amount' => $totals['expected'],
                'counted_amount' => $counts['dinheiro'],
                'counts' => ['system' => $totals['byMethod'], 'counted' => $counts->all()],
                'notes' => $request->input('notes'),
            ]);

            // A diferença da gaveta entra no caixa para o saldo bater com o dinheiro de verdade.
            $diff = $session->difference();
            if (abs($diff) >= 0.01) {
                $finance->record($diff > 0 ? TransactionType::Entrada : TransactionType::Saida, 'manual', 'Diferença no fechamento do caixa', abs($diff), now(), 'dinheiro', $diff > 0 ? 'outros_recebimentos' : 'outros_pagamentos', $session);
            }
            AuditService::log('caixa_fechado', 'Caixa fechado: esperado '.money($totals['expected']).', contado '.money((float) $counts['dinheiro']).(abs($diff) >= 0.01 ? ' (diferença '.money($diff).')' : ''));
        });

        return back()->with('success', 'Caixa fechado.');
    }

    /** O que o sistema espera na gaveta e o que entrou por forma de pagamento desde a abertura. */
    private function totals(CashSession $session): array
    {
        $since = FinancialTransaction::where('created_at', '>=', $session->opened_at)->when($session->closed_at, fn ($q) => $q->where('created_at', '<=', $session->closed_at));
        $byMethod = (clone $since)->where('type', TransactionType::Entrada->value)->whereNotNull('payment_method')
            ->selectRaw('payment_method, SUM(amount) as total')->groupBy('payment_method')->pluck('total', 'payment_method')->map(fn ($v) => round((float) $v, 2))->all();
        $cashOut = round((float) (clone $since)->where('type', TransactionType::Saida->value)->where('payment_method', 'dinheiro')->sum('amount'), 2);
        $moves = $session->movements()->get();
        $sangria = round((float) $moves->where('type', 'sangria')->sum('amount'), 2);
        $suprimento = round((float) $moves->where('type', 'suprimento')->sum('amount'), 2);
        $cashIn = $byMethod['dinheiro'] ?? 0.0;

        return [
            'opening' => (float) $session->opening_amount,
            'cashIn' => $cashIn,
            'cashOut' => $cashOut,
            'sangria' => $sangria,
            'suprimento' => $suprimento,
            'expected' => round((float) $session->opening_amount + $cashIn - $cashOut - $sangria + $suprimento, 2),
            'byMethod' => $byMethod,
        ];
    }

    private function money(Request $request, array $keys): array
    {
        return collect($keys)->mapWithKeys(fn ($k) => [$k => to_decimal($request->input($k))])->all();
    }
}
