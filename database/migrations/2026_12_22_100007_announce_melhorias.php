<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('announcements')->insert([
            ['title' => 'Caixa do dia e venda em várias formas', 'body' => 'Abra e feche o caixa conferindo cada forma de pagamento. Na venda, receba em dinheiro + Pix + cartão, deixe vendas em espera e veja quanto sobra.', 'url' => '/caixa', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['title' => 'Produtos: histórico, perdas e inventário', 'body' => 'Cada produto mostra tudo o que aconteceu com ele, o lucro líquido e quanto o estoque dura. Registre perdas e faça inventário pelo leitor.', 'url' => '/estoque/inventario', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['title' => 'Painel do seu jeito e app no celular', 'body' => 'Escolha os quadros do painel, instale o Meu Cash no celular e continue vendendo mesmo se a internet cair.', 'url' => '/ajuda', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        DB::table('announcements')->whereIn('url', ['/caixa', '/estoque/inventario', '/ajuda'])->delete();
    }
};
