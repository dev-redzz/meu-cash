<?php

namespace App\Support;

/**
 * Ferramentas organizadas por categoria. A página Ferramentas mostra todas; dentro de cada
 * ferramenta, as abas mostram só as da mesma categoria, para ninguém se perder.
 * Item: [rótulo, rota, padrão da rota ativa, ícone, descrição, só administrador].
 */
class ToolMenu
{
    public static function groups(): array
    {
        return [
            'produtos' => ['Ferramentas de produtos', 'box', [
                ['Código de barras', 'tools.barcodes', 'tools.barcodes*', 'barcode', 'Gera códigos para o que não vem com etiqueta.', false],
                ['Etiquetas', 'labels.index', 'labels.*', 'printer', 'Imprime etiquetas com preço e código.', false],
                ['Catálogo em PDF', 'tools.catalog-pdf', 'tools.catalog-pdf*', 'whatsapp', 'Monta um catálogo para mandar no WhatsApp.', false],
                ['Categorias', 'categories.index', 'categories.*', 'tag', 'Organiza produtos, despesas e serviços.', false],
                ['Importar planilha', 'products.import.create', 'products.import.*', 'upload', 'Cadastra muitos produtos de uma vez.', false],
                ['Campos do produto', 'tools.fields', 'tools.fields*', 'pencil', 'Campos extras do cadastro, como IMEI.', true],
                ['Termo de garantia', 'tools.warranty', 'tools.warranty*', 'lock', 'Texto e prazo do termo de garantia.', true],
            ]],
            'vendas' => ['Ferramentas de vendas', 'cart', [
                ['Caixa do dia', 'cash.index', 'cash.*', 'wallet', 'Abre, retira e fecha conferindo cada forma.', false],
                ['Taxas da maquininha', 'tools.fees', 'tools.fees*', 'dollar', 'Débito, crédito e parcelas: base do lucro líquido.', true],
                ['Regras de venda', 'tools.sale-rules', 'tools.sale-rules*', 'receipt', 'Desconto máximo sem aprovação e pós-venda.', true],
                ['Aprovações', 'approvals.index', 'approvals.*', 'check', 'Pedidos da equipe esperando você.', true],
            ]],
        ];
    }

    /** A página Ferramentas: os cartões de todas as categorias, com títulos curtos. */
    public static function hub(bool $admin): array
    {
        $groups = self::groups();
        $groups['produtos'][0] = 'Produtos e estoque';
        array_splice($groups['produtos'][2], 5, 0, [['Inventário', 'stock.inventory', 'stock.inventory*', 'layers', 'Conta o estoque pelo leitor ou pela câmera.', false]]);
        $groups['vendas'][0] = 'Vendas e caixa';
        $groups['equipe'] = ['Equipe e metas', 'team', [
            ['Metas e comissões', 'sellers.index', 'sellers.index', 'chart', 'Meta e comissão por vendedor e por categoria.', true],
            ['Minhas vendas', 'sellers.mine', 'sellers.mine', 'trend-up', 'Suas vendas, comissão e meta do mês.', false],
        ]];
        $groups['ajuda'] = ['Ajuda e aplicativo', 'note', [
            ['Ajuda e suporte', 'help.index', 'help.*', 'note', 'Passo a passo das telas e seus chamados.', false],
        ]];

        return self::filter($groups, $admin);
    }

    private static function filter(array $groups, bool $admin): array
    {
        $out = [];
        foreach ($groups as $key => [$title, $icon, $items]) {
            $items = array_values(array_filter($items, fn ($i) => $admin || ! $i[5]));
            if ($items) {
                $out[$key] = [$title, $icon, $items];
            }
        }

        return $out;
    }

    /** Categorias com os itens que esta pessoa pode ver. */
    public static function visible(bool $admin): array
    {
        return self::filter(self::groups(), $admin);
    }

    /** Categoria da página aberta agora (para as abas). */
    public static function current(bool $admin): ?array
    {
        foreach (self::visible($admin) as $key => [$title, $icon, $items]) {
            foreach ($items as $item) {
                if (request()->routeIs($item[2])) {
                    return [$title, $icon, $items, $key];
                }
            }
        }

        return null;
    }
}
