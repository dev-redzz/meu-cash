@extends('layouts.app')

@section('title', 'Configurações')

@section('content')
@include('settings._tabs')
<div class="row g-3">
    <div class="col-xl-8">
        <form method="POST" action="{{ route('settings.warranty.update') }}">
            @csrf @method('PUT')

            <section class="panel mb-3">
                <header class="form-section-head">
                    <span class="stat-icon accent-{{ $s['enabled'] ? 'green' : 'blue' }}"><x-icon name="receipt" width="18" height="18" /></span>
                    <div class="min-w-0">
                        <h2 class="panel-title">Termo de garantia</h2>
                        <p class="form-section-desc">Documento para entregar ao cliente depois da venda, com os dados do produto e as condições da garantia. Fica no botão "Termo de garantia" de cada venda.</p>
                    </div>
                </header>
                <div class="panel-body">
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="enabled" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="enabled" id="enabled" value="1" @checked(old('enabled', $s['enabled'] ? '1' : '0') === '1')>
                        <label class="form-check-label fw-semibold" for="enabled">Usar termo de garantia nas vendas</label>
                    </div>
                    <div class="row g-3">
                        <div class="col-6 col-md-4"><x-input name="days" type="number" min="1" max="3650" label="Prazo (dias)" :value="$s['days']" required /></div>
                        <div class="col-6 col-md-8"><x-input name="city" label="Cidade no termo" :value="$s['city']" maxlength="80" placeholder="Ex.: Codó – MA" /></div>
                    </div>
                    <div class="form-check mt-1">
                        <input type="hidden" name="serial" value="0">
                        <input class="form-check-input" type="checkbox" name="serial" id="serial" value="1" @checked($s['serial'])>
                        <label class="form-check-label" for="serial">Deixar espaço para escrever IMEI / nº de série <span class="text-muted-2">(não aparece em produtos com tamanho, como roupas e calçados)</span></label>
                    </div>
                    <p class="small text-muted-2 mt-2 mb-0">Marca, modelo, cor e tamanho saem sozinhos quando estão no cadastro do produto.</p>
                </div>
            </section>

            <section class="panel mb-3">
                <header class="form-section-head">
                    <span class="stat-icon accent-violet"><x-icon name="pencil" width="18" height="18" /></span>
                    <div class="min-w-0">
                        <h2 class="panel-title">Textos do termo</h2>
                        <p class="form-section-desc">O texto padrão serve para qualquer tipo de produto. Um item por linha; escreva {loja} para o nome da loja.</p>
                    </div>
                </header>
                <div class="panel-body">
                    <x-textarea name="covers" label="A garantia cobre" rows="4" :value="implode(PHP_EOL, $s['covers'])" />
                    <x-textarea name="excludes" label="A garantia NÃO cobre" rows="7" :value="implode(PHP_EOL, $s['excludes'])" />
                    <x-textarea name="conditions" label="Condições (viram uma lista numerada)" rows="7" :value="implode(PHP_EOL, $s['conditions'])" />
                    <x-textarea name="declaration" label="Declaração do cliente" rows="3" :value="$s['declaration']" />
                    <p class="small text-muted-2 mb-0">O termo sempre traz também a frase: "Esta garantia é complementar à garantia legal prevista no Código de Defesa do Consumidor e não a substitui."</p>
                </div>
            </section>

            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Salvar termo</button>
                <button class="btn btn-light" name="reset" value="1" data-confirm="Voltar todos os textos para o padrão? O que você escreveu será substituído.">Voltar ao texto padrão</button>
            </div>
        </form>
    </div>
    <div class="col-xl-4">
        <aside class="panel">
            <div class="panel-body small">
                <h2 class="panel-title mb-2">Como usar</h2>
                <ol class="ps-3 mb-3">
                    <li class="mb-1">Ligue o termo e salve. O texto já vem pronto.</li>
                    <li class="mb-1">Depois de uma venda, abra a venda e clique em <strong>Termo de garantia</strong>.</li>
                    <li class="mb-1">Imprima. O cliente assina e fica com uma via.</li>
                </ol>
                <p class="text-muted-2 mb-0">Os textos são um ponto de partida. Para dúvidas sobre prazos e responsabilidades, vale conferir com o seu contador ou advogado.</p>
            </div>
        </aside>
    </div>
</div>
@endsection
