<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // O texto antigo apontava para "Ferramentas", que deixou de existir.
        DB::table('announcements')->where('url', '/ferramentas/campos')->update([
            'body' => 'Crie campos próprios em Configurações › Produtos. Eles saem no cadastro, no termo e no comprovante.',
        ]);

        $now = now();
        DB::table('announcements')->insert([
            ['title' => 'Menu novo, mais fácil de achar', 'body' => 'O menu agora segue o dia da loja: Vender, Clientes, Produtos, Divulgar e Dinheiro. Ferramentas foi dividida: cada coisa foi para onde você procuraria.', 'url' => '/dashboard', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['title' => 'Fiado a receber', 'body' => 'Uma tela só com todas as parcelas em aberto: vencidas, de hoje e da semana, e quem mais deve.', 'url' => '/fiado', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['title' => 'Login em duas etapas e aviso de acesso novo', 'body' => 'Avisamos por e-mail quando sua conta é aberta num aparelho novo. Em Minha conta, ligue o código por e-mail para entrar.', 'url' => '/minha-conta#duas-etapas', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        DB::table('announcements')->whereIn('url', ['/fiado', '/minha-conta#duas-etapas'])->delete();
        DB::table('announcements')->where('title', 'Menu novo, mais fácil de achar')->delete();
    }
};
