<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Itens do "Hoje na sua loja" que a dona marcou como feitos (valem só para aquele dia).
        Schema::create('today_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->string('key', 80);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'day', 'key']);
        });

        // Pedidos feitos pela loja online: ficam no sistema para a loja confirmar e virar venda.
        Schema::create('catalog_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('ref', 12);
            $table->string('customer_name', 80)->nullable();
            $table->string('customer_phone', 20)->nullable();
            $table->string('delivery', 20)->default('retirada');
            $table->string('address', 200)->nullable();
            $table->string('payment', 40)->nullable();
            $table->string('note', 200)->nullable();
            $table->json('items');
            $table->decimal('total', 12, 2);
            $table->string('status', 12)->default('pendente');
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_orders');
        Schema::dropIfExists('today_checks');
    }
};
