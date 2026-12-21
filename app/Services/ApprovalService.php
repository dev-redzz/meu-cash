<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pedidos de aprovação ao dono. O funcionário pede; o administrador aprova (pelo celular, no aviso)
 * e o sistema faz o que foi pedido: cancela a venda, ajusta o estoque ou libera o desconto.
 */
class ApprovalService
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly ProductService $products,
        private readonly SaleService $sales,
    ) {
    }

    public function request(User $user, string $type, string $summary, array $data = []): Approval
    {
        $approval = Approval::create(['status' => 'pendente', 'user_id' => $user->id, 'type' => $type, 'summary' => $summary, 'data' => $data]);

        $this->notifications->notify(
            'aprovacao',
            $user->firstName().' pede aprovação',
            $summary,
            route('approvals.index'),
            'aprovacao-'.$approval->id,
        );
        AuditService::log('aprovacao_pedida', $approval->typeLabel().': '.$summary, $approval);

        return $approval;
    }

    public function decide(Approval $approval, User $admin, bool $approve): Approval
    {
        return DB::transaction(function () use ($approval, $admin, $approve) {
            $approval = Approval::whereKey($approval->id)->lockForUpdate()->firstOrFail();
            if ($approval->status !== 'pendente') {
                throw new RuntimeException('Este pedido já foi respondido.');
            }

            if ($approve) {
                $this->execute($approval);
            }

            $approval->update(['status' => $approve ? 'aprovado' : 'recusado', 'decided_by' => $admin->id, 'decided_at' => now()]);
            AuditService::log($approve ? 'aprovacao_aprovada' : 'aprovacao_recusada', $approval->typeLabel().': '.$approval->summary, $approval);

            return $approval;
        });
    }

    /** O que acontece ao aprovar. O desconto é usado depois, quando a venda é confirmada. */
    private function execute(Approval $approval): void
    {
        $data = $approval->data ?? [];

        match ($approval->type) {
            'cancelamento' => ($sale = Sale::find($data['sale_id'] ?? 0)) ? $this->sales->cancel($sale) : throw new RuntimeException('A venda não existe mais.'),
            'estoque' => $this->applyStock($data),
            default => null,
        };
    }

    private function applyStock(array $data): void
    {
        if (($data['kind'] ?? '') === 'perda') {
            if ($product = Product::find($data['product_id'] ?? 0)) {
                $this->products->loss($product, (int) $data['quantity'], (string) $data['reason'], $data['note'] ?? null);
            }

            return;
        }

        foreach ($data['counts'] ?? [] as $id => $counted) {
            if ($product = Product::find((int) $id)) {
                $this->products->adjustStock($product, (int) $counted);
            }
        }
    }

    /** Desconto liberado e ainda não usado, do próprio vendedor, que cobre o desconto pedido. */
    public function useDiscount(?int $id, User $user, float $percent): ?Approval
    {
        if (! $id) {
            return null;
        }

        $approval = Approval::whereKey($id)->where('type', 'desconto')->where('status', 'aprovado')
            ->where('user_id', $user->id)->whereNull('used_at')->lockForUpdate()->first();
        if (! $approval || $percent > (float) ($approval->data['percent'] ?? 0) + 0.01) {
            return null;
        }

        $approval->update(['used_at' => now()]);

        return $approval;
    }
}
