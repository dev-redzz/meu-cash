<?php

namespace App\Support;

/**
 * Modelos de termo de garantia por tipo de loja. {loja} vira o nome da loja e {dias} o prazo.
 * A loja pode editar todos os textos em Configurações › Termo de garantia.
 */
class WarrantyTemplates
{
    public const NICHES = [
        'eletronicos' => [
            'label' => 'Celulares e eletrônicos',
            'days' => 90,
            'object' => 'aparelho',
            'fields' => ['model' => 'Nº do modelo', 'imei' => 'IMEI', 'serial' => 'Nº de série', 'color' => 'Cor', 'capacity' => 'Capacidade'],
            'covers' => [
                'Defeitos de funcionamento não ocasionados pelo uso do cliente;',
                'Problemas técnicos decorrentes de falhas naturais do aparelho;',
                'Defeitos apresentados em peças já existentes no momento da venda.',
            ],
            'excludes' => [
                'Tela quebrada, trincada ou riscada;',
                'Danos causados por quedas, impactos ou pressão;',
                'Contato com água, umidade ou qualquer tipo de líquido;',
                'Danos causados por carregadores ou acessórios de terceiros;',
                'Atualizações de software, desbloqueios, restauração ou modificações realizadas pelo cliente;',
                'Danos causados por vírus ou aplicativos;',
                'Qualquer violação do lacre técnico ou abertura do aparelho por assistência não autorizada pela {loja}.',
            ],
            'conditions' => [
                'O aparelho será submetido a uma análise técnica antes da aprovação da garantia.',
                'Caso seja constatado mau uso, danos físicos ou qualquer situação não coberta por este termo, a garantia será automaticamente cancelada, podendo ser apresentado orçamento para o reparo.',
                'O prazo para análise e eventual reparo do aparelho será de até 72 (setenta e duas) horas corridas, contadas a partir da entrega do produto à {loja}, podendo o serviço ser concluído antes desse prazo, conforme a necessidade e a complexidade do atendimento.',
                'A garantia é válida somente mediante apresentação deste termo e do comprovante de compra.',
                'A garantia refere-se exclusivamente ao aparelho descrito neste documento.',
                'A {loja} não se responsabiliza por dados, fotos, vídeos, aplicativos ou quaisquer arquivos armazenados no aparelho. Recomenda-se que o cliente realize backup antes de entregar o dispositivo para análise ou reparo.',
            ],
            'declaration' => 'Declaro que recebi o aparelho em perfeito estado de funcionamento, realizei os testes necessários no momento da compra e estou ciente de todas as condições descritas neste Termo de Garantia.',
        ],
        'roupas' => [
            'label' => 'Roupas, calçados e acessórios',
            'days' => 30,
            'object' => 'produto',
            'fields' => ['size' => 'Tamanho', 'color' => 'Cor'],
            'covers' => [
                'Defeitos de fabricação, como costura soltando, zíper ou botão com falha e descolamento de solado;',
                'Manchas, furos ou desbotamento já existentes no momento da compra;',
                'Peça entregue diferente da que foi escolhida (modelo, tamanho ou cor).',
            ],
            'excludes' => [
                'Desgaste natural pelo uso;',
                'Lavagem, secagem ou passadoria fora das instruções da etiqueta;',
                'Uso de alvejante, produtos químicos ou exposição prolongada ao sol;',
                'Rasgos, furos, puxados ou manchas causados após a compra;',
                'Ajustes, consertos ou alterações feitos por terceiros;',
                'Peças compradas em liquidação com o defeito informado no momento da venda.',
            ],
            'conditions' => [
                'A peça será avaliada pela {loja} antes da aprovação da troca ou do conserto.',
                'Constatado o defeito de fabricação, a {loja} fará o conserto, a troca por peça igual ou, se não houver, por outra de mesmo valor.',
                'Para trocas por tamanho ou gosto (sem defeito), a peça deve estar sem sinais de uso, com etiqueta, em até 7 (sete) dias da compra, conforme a política da loja.',
                'A garantia é válida somente mediante apresentação deste termo ou do comprovante de compra.',
                'A garantia refere-se exclusivamente aos produtos descritos neste documento.',
            ],
            'declaration' => 'Declaro que conferi os produtos no momento da compra, que eles estavam em perfeito estado e que estou ciente de todas as condições descritas neste Termo de Garantia.',
        ],
        'joias' => [
            'label' => 'Joias, semijoias e relógios',
            'days' => 180,
            'object' => 'peça',
            'fields' => ['material' => 'Material / banho', 'model' => 'Modelo / referência', 'serial' => 'Nº de série (relógio)'],
            'covers' => [
                'Defeitos de fabricação no fecho, soldas, pinos e encaixes;',
                'Descascamento ou escurecimento precoce do banho em condições normais de uso;',
                'Falhas no funcionamento do mecanismo do relógio (exceto bateria).',
            ],
            'excludes' => [
                'Contato com perfume, cremes, cloro, água do mar, piscina ou produtos de limpeza;',
                'Quedas, pancadas, amassados, riscos e pedras soltas por impacto;',
                'Desgaste natural do banho pelo uso contínuo;',
                'Ajustes, consertos ou aberturas feitos por terceiros;',
                'Bateria de relógio e pulseiras de couro ou tecido.',
            ],
            'conditions' => [
                'A peça será avaliada pela {loja} antes da aprovação da garantia.',
                'Constatado o defeito coberto, a {loja} fará o reparo ou a troca por peça igual ou de mesmo valor.',
                'O prazo para avaliação e reparo é de até 15 (quinze) dias úteis.',
                'A garantia é válida somente mediante apresentação deste termo ou do comprovante de compra.',
                'A garantia refere-se exclusivamente às peças descritas neste documento.',
            ],
            'declaration' => 'Declaro que conferi as peças no momento da compra, que elas estavam em perfeito estado e que estou ciente dos cuidados e de todas as condições descritas neste Termo de Garantia.',
        ],
        'geral' => [
            'label' => 'Outros produtos',
            'days' => 90,
            'object' => 'produto',
            'fields' => ['model' => 'Modelo', 'serial' => 'Nº de série', 'color' => 'Cor'],
            'covers' => [
                'Defeitos de fabricação ou de funcionamento não causados pelo uso do cliente;',
                'Defeitos já existentes no momento da venda.',
            ],
            'excludes' => [
                'Danos causados por quedas, impactos, mau uso ou uso fora das instruções do fabricante;',
                'Contato com água ou outros líquidos, quando não indicado pelo fabricante;',
                'Desgaste natural pelo uso;',
                'Consertos, aberturas ou alterações feitos por terceiros.',
            ],
            'conditions' => [
                'O produto será avaliado pela {loja} antes da aprovação da garantia.',
                'Constatado o defeito coberto, a {loja} fará o reparo, a troca ou a devolução do valor, conforme o caso.',
                'A garantia é válida somente mediante apresentação deste termo ou do comprovante de compra.',
                'A garantia refere-se exclusivamente aos produtos descritos neste documento.',
            ],
            'declaration' => 'Declaro que conferi os produtos no momento da compra, que eles estavam em perfeito estado e que estou ciente de todas as condições descritas neste Termo de Garantia.',
        ],
    ];

    public static function get(string $niche): array
    {
        return self::NICHES[$niche] ?? self::NICHES['geral'];
    }

    public static function options(): array
    {
        return array_map(fn ($n) => $n['label'], self::NICHES);
    }
}
