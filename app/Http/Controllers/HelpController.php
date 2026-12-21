<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Central de ajuda: passo a passo de cada tela, com busca, e os chamados da pessoa. */
class HelpController extends Controller
{
    public const ARTICLES = [
        ['Vendas', 'Como fazer uma venda', ['Abra Vendas › Nova venda (ou aperte F2).', 'Escolha o cliente ou deixe "Consumidor final".', 'Bipe o código de barras ou escolha o produto na lista.', 'Escolha a forma de pagamento e confira o Resumo à direita.', 'Toque em Confirmar venda. O estoque baixa e o dinheiro entra no caixa.']],
        ['Vendas', 'Receber em mais de uma forma (dinheiro + Pix + cartão)', ['Na Nova venda, ligue "Pagar em mais de uma forma".', 'Escolha cada forma e o valor. Use "Completar com o que falta" na última.', 'Se sobrar valor e houver cliente, o restante vira parcela.', 'Cada forma entra no caixa separada, certinha para a conferência.']],
        ['Vendas', 'Deixar uma venda em espera', ['Comece a venda normalmente.', 'Toque em Deixar em espera: a tela limpa para o próximo cliente.', 'A venda guardada aparece no topo, em "Em espera". Toque nela para continuar.', 'A espera fica guardada neste aparelho.']],
        ['Vendas', 'Desconto acima do limite', ['O dono define o limite em Ferramentas › Regras de venda.', 'Se o funcionário passar do limite, aparece "Pedir aprovação".', 'O dono recebe o pedido no sino e aprova em Aprovações (ou em Vendedores).', 'Aprovado, a tela da venda libera o botão Confirmar sozinha.']],
        ['Vendas', 'Pós-venda pelo WhatsApp', ['Na venda com cliente, deixe ligado "Pós-venda".', 'No dia marcado, aparece em Hoje na sua loja o botão Perguntar.', 'A mensagem pode ser mudada em Ferramentas › Regras de venda.']],
        ['Caixa', 'Abrir e fechar o caixa', ['Vá em Ferramentas › Caixa do dia (ou o botão Caixa em Vendas) e informe o troco inicial.', 'Durante o dia, registre retiradas (sangria) e reforços de troco.', 'No fim do dia, conte a gaveta e confira o Pix e a maquininha.', 'Se a gaveta não bater, a diferença entra no financeiro como ajuste.']],
        ['Produtos', 'Cadastrar produto e imprimir etiquetas', ['Produtos › Novo produto. O preço sugerido já conta a margem e a taxa média do cartão.', 'Sem código de barras? O Meu Cash gera um.', 'Em Etiquetas, escolha os produtos e imprima.']],
        ['Produtos', 'Registrar perda ou quebra', ['Abra o produto e toque em Registrar perda.', 'Informe a quantidade e o motivo.', 'Sai do estoque e fica no Histórico do produto. Funcionário precisa da aprovação do dono.']],
        ['Estoque', 'Fazer inventário com o leitor', ['Ferramentas › Inventário (ou Estoque › Fazer inventário).', 'Bipe cada unidade (leitor ou câmera do celular). Para o que não tem etiqueta, use "Contar sem código".', 'Confira as diferenças e toque em Aplicar no estoque.']],
        ['Financeiro', 'Taxas da maquininha e lucro líquido', ['Configure as taxas em Ferramentas › Taxas da maquininha.', 'O Financeiro mostra quanto foi de taxa e o lucro líquido (depois de taxas, comissões e despesas).', 'A venda mostra "Quanto sobra" antes de confirmar.']],
        ['Equipe', 'Metas e comissão por categoria', ['Em Ferramentas › Metas e comissões, preencha a meta do mês e a comissão de cada categoria.', 'Comissão em branco usa a do vendedor.', 'Cada vendedor acompanha tudo em Minhas vendas.']],
        ['Aplicativo', 'Instalar o Meu Cash no celular', ['Android (Chrome): menu do seu nome › Instalar o app, ou menu do Chrome › Instalar app.', 'iPhone (Safari): botão Compartilhar › Adicionar à Tela de Início.', 'O ícone abre direto, sem a barra do navegador.']],
        ['Aplicativo', 'Se a internet cair', ['As telas que você já abriu neste aparelho continuam abrindo.', 'Se confirmar uma venda sem internet, ela fica guardada neste aparelho.', 'Quando a conexão voltar, as vendas guardadas sobem sozinhas.']],
        ['Aplicativo', 'Atalhos de teclado', ['Aperte ? para ver todos os atalhos.', 'Em "Seus atalhos", escolha o que F2 a F9 abrem.', 'Ex.: F2 Nova venda, F4 Buscar, F8 Etiquetas.']],
    ];

    public function index(Request $request): View
    {
        return view('help.index', [
            'articles' => self::ARTICLES,
            'tickets' => Feedback::where('company_id', tenant_id())->where('user_id', $request->user()->id)->latest()->limit(20)->get(),
        ]);
    }
}
