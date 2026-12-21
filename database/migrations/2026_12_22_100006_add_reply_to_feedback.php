<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Enviar sugestão" vira chamado: o suporte responde e a pessoa acompanha a situação.
        Schema::table('feedback', function (Blueprint $table) {
            $table->string('status', 12)->default('aberto');
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('feedback', function (Blueprint $table) {
            $table->dropColumn(['status', 'reply', 'replied_at']);
        });
    }
};
