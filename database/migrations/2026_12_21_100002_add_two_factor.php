<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Login em duas etapas: código no e-mail quando entra com senha num aparelho não confirmado.
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('two_factor')->default(false);
        });
        Schema::table('user_devices', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('user_devices', function (Blueprint $table) {
            $table->dropColumn('verified_at');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('two_factor');
        });
    }
};
