<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Grade de tamanho e cor: cada combinação é um produto com estoque e código próprios,
            // e os da mesma grade compartilham o mesmo variant_group.
            $table->string('variant_group', 36)->nullable()->index();
            $table->string('size', 20)->nullable();
            $table->string('color', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['variant_group']);
            $table->dropColumn(['variant_group', 'size', 'color']);
        });
    }
};
