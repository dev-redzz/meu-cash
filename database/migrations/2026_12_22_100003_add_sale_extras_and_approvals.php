<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Venda: pagamento em várias formas, parcelas no cartão (para a taxa) e pós-venda agendado.
        Schema::table('sales', function (Blueprint $table) {
            $table->json('payment_split')->nullable();
            $table->unsignedTinyInteger('card_installments')->default(1);
            $table->date('followup_at')->nullable()->index();
        });

        // Pedidos de aprovação ao dono: desconto acima do limite, cancelamento de venda, ajuste de estoque.
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('status', 12)->default('pendente')->index();
            $table->json('data')->nullable();
            $table->string('summary', 255);
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approvals');
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['payment_split', 'card_installments', 'followup_at']);
        });
    }
};
