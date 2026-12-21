<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\Sale;
use App\Services\ApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(private readonly ApprovalService $approvals)
    {
    }

    /** Lista para o dono aprovar ou recusar (o aviso do sino abre aqui). */
    public function index(): View
    {
        return view('approvals.index', [
            'pending' => Approval::with('user')->pending()->latest('id')->get(),
            'recent' => Approval::with('user', 'decider')->where('status', '!=', 'pendente')->latest('decided_at')->limit(20)->get(),
        ]);
    }

    /** Pedido de desconto feito da tela de venda (JSON). */
    public function discount(Request $request): JsonResponse
    {
        $data = $request->validate([
            'percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],
            'customer' => ['nullable', 'string', 'max:120'],
        ]);

        $summary = 'Desconto de '.number_format((float) $data['percent'], 1, ',', '.').'% ('.money((float) $data['amount']).') numa venda de '.money((float) $data['total'])
            .(! empty($data['customer']) ? ' para '.$data['customer'] : '');
        $approval = $this->approvals->request($request->user(), 'desconto', $summary, ['percent' => (float) $data['percent'], 'amount' => (float) $data['amount']]);

        return response()->json(['id' => $approval->id, 'status' => $approval->status]);
    }

    /** A tela de venda pergunta se já respondeu. */
    public function status(Request $request, Approval $approval): JsonResponse
    {
        abort_unless($approval->user_id === $request->user()->id || $request->user()->isAdmin(), 404);

        return response()->json(['id' => $approval->id, 'status' => $approval->status, 'by' => $approval->decider?->firstName()]);
    }

    /** Funcionário pede para cancelar uma venda. */
    public function cancelSale(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        if (Approval::pending()->where('type', 'cancelamento')->where('data->sale_id', $sale->id)->exists()) {
            return back()->with('success', 'O pedido de cancelamento já está esperando o dono.');
        }

        $this->approvals->request($request->user(), 'cancelamento', "Cancelar {$sale->code} de ".money($sale->total).' · '.$sale->customerName()
            .(! empty($data['reason']) ? ' · motivo: '.$data['reason'] : ''), ['sale_id' => $sale->id]);

        return back()->with('success', 'Pedido de cancelamento enviado ao dono.');
    }

    public function approve(Request $request, Approval $approval): RedirectResponse
    {
        return $this->decide($request, $approval, true);
    }

    public function refuse(Request $request, Approval $approval): RedirectResponse
    {
        return $this->decide($request, $approval, false);
    }

    private function decide(Request $request, Approval $approval, bool $approve): RedirectResponse
    {
        try {
            $this->approvals->decide($approval, $request->user(), $approve);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $approve ? 'Aprovado.' : 'Recusado.');
    }
}
