<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('announcements')->insert([
            'title' => 'Login em duas etapas e aviso de acesso novo',
            'body' => 'Avisamos por e-mail quando sua conta é aberta num aparelho novo. Em Minha conta, ligue o código por e-mail para entrar e veja os aparelhos conectados.',
            'url' => '/minha-conta#duas-etapas',
            'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('announcements')->where('url', '/minha-conta#duas-etapas')->delete();
    }
};
