<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "O que há de novo": avisos do Meu Cash para todas as lojas (não pertencem a uma empresa).
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('body', 400);
            $table->string('url', 255)->nullable();
            $table->timestamp('published_at');
            $table->timestamps();
            $table->index('published_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('news_seen_at')->nullable();
        });

        $now = now();
        $rows = [
            ['Catálogo em PDF para o WhatsApp', 'Escolha as categorias e o Meu Cash monta um PDF com foto e preço dos produtos com estoque, pronto para mandar no WhatsApp.', '/ferramentas/catalogo-pdf', '2026-12-18 12:00:00'],
            ['Orçamentos que viram venda', 'Monte o orçamento, mande no WhatsApp e, quando o cliente aceitar, transforme em venda com um clique.', '/orcamentos', '2026-12-12 12:00:00'],
            ['"Me avisa quando chegar"', 'Anote quem pediu um produto esgotado. Quando ele voltar ao estoque, aparece em "Hoje na sua loja" para você avisar.', '/products', '2026-12-12 12:00:00'],
            ['Logo da sua loja no termo e no comprovante', 'Envie a logo em Configurações › Empresa. Ela sai no termo de garantia e no comprovante de venda.', '/configuracoes#logo', '2026-12-11 12:00:00'],
            ['Campos do produto (IMEI, nº de série...)', 'Crie campos próprios em Ferramentas › Campos do produto. Eles saem no cadastro, no termo e no comprovante.', '/ferramentas/campos', '2026-12-11 12:00:00'],
            ['Código de barras da loja', 'O Meu Cash gera o código dos produtos sem código, e a etiqueta já sai pronta para bipar.', '/ferramentas/codigos', '2026-12-09 12:00:00'],
        ];
        foreach ($rows as [$title, $body, $url, $at]) {
            DB::table('announcements')->insert(['title' => $title, 'body' => $body, 'url' => $url, 'published_at' => $at, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('news_seen_at');
        });
        Schema::dropIfExists('announcements');
    }
};
