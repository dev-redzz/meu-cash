<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Meta de vendas do mês e comissão própria por categoria (a comissão da categoria vale no lugar da do vendedor).
        Schema::table('categories', function (Blueprint $table) {
            $table->decimal('monthly_goal', 12, 2)->nullable();
            $table->decimal('commission_rate', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['monthly_goal', 'commission_rate']);
        });
    }
};
