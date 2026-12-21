@extends('layouts.app')

@section('title', 'Configurações')

@section('content')
@include('settings._tabs')
<form method="POST" action="{{ route('settings.update') }}" class="row g-3">
    @csrf @method('PUT')
    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header"><h2 class="panel-title">Dados da empresa</h2></div>
            <div class="panel-body">
                <x-input name="company_name" label="Nome da empresa" :value="$company->name" required maxlength="120" help="Aparece no sistema, nos relatórios e nas mensagens." />
                <div class="row gx-3">
                    <div class="col-sm-6"><x-input name="company_document" label="CPF/CNPJ" :value="$company->document" maxlength="20" /></div>
                    <div class="col-sm-6"><x-input name="company_phone" label="Telefone / WhatsApp" :value="$company->phone" maxlength="20" /></div>
                </div>
                <x-input name="initial_balance" label="Saldo inicial do caixa" :value="number_format((float) $settings['initial_balance'], 2, ',', '.')" inputmode="decimal" help="Dinheiro que você já tinha antes de começar a usar o Meu Cash." required />
                <x-input name="monthly_goal" label="Meta de vendas da empresa por mês" :value="number_format((float) $settings['monthly_goal'], 2, ',', '.')" inputmode="decimal" help="Deixe 0 para não usar meta." required />
                <x-input name="due_reminder_days" type="number" min="0" max="30" label="Avisar vencimentos com quantos dias de antecedência" :value="$settings['due_reminder_days']" required />
                <x-input name="target_markup" type="number" min="0" max="1000" label="Lucro desejado sobre o custo (%)" :value="$settings['target_markup']" help="Usado para sugerir o preço de venda no cadastro de produtos. Ex.: 40% sobre um custo de R$ 100 sugere R$ 140." />
            </div>
        </div>
        <div class="panel mt-3" id="taxas">
            <div class="panel-header"><h2 class="panel-title">Taxas da maquininha</h2></div>
            <div class="panel-body">
                <p class="small text-muted-2">Usadas no simulador de cartão da venda, no lucro líquido do produto e no valor que cai na conta no financeiro. Confira no app da sua maquininha.</p>
                <div class="row gx-3">
                    <div class="col-sm-4"><x-input name="card_fee_debit" label="Débito (%)" :value="number_format((float) $settings['card_fee_debit'], 2, ',', '.')" inputmode="decimal" /></div>
                    <div class="col-sm-4"><x-input name="card_fee_credit" label="Crédito à vista (%)" :value="number_format((float) $settings['card_fee_credit'], 2, ',', '.')" inputmode="decimal" /></div>
                    <div class="col-sm-4"><x-input name="card_fee_installment" label="A mais por parcela (%)" :value="number_format((float) $settings['card_fee_installment'], 2, ',', '.')" inputmode="decimal" help="Soma a cada parcela depois da 1ª." /></div>
                </div>
            </div>
        </div>
        <div class="panel mt-3" id="vendas">
            <div class="panel-header"><h2 class="panel-title">Vendas</h2></div>
            <div class="panel-body">
                <x-input name="max_discount" type="number" min="0" max="100" label="Desconto máximo sem aprovação (%)" :value="$settings['max_discount']" help="Acima disso, o funcionário pede aprovação e você aprova pelo celular. Administradores não precisam." />
                <x-input name="followup_days" type="number" min="0" max="60" label="Pós-venda: mandar mensagem depois de quantos dias" :value="$settings['followup_days']" help="Aparece em Hoje na sua loja com o botão do WhatsApp. Deixe 0 para não usar." />
                <x-textarea name="whatsapp_template_posvenda" label="Mensagem de pós-venda" rows="3" :value="$settings['whatsapp_template_posvenda']" help="Use {cliente}, {produto} e {empresa}." />
            </div>
        </div>
        @php $docLogo = \App\Support\DocumentLogo::path(); @endphp
        <div class="panel mt-3" id="logo">
            <div class="panel-header"><h2 class="panel-title">Logo no termo e no comprovante</h2></div>
            <div class="panel-body">
                <div class="doc-logo">
                    <div class="doc-logo-preview" data-logo-preview @if ($docLogo) style="background: {{ \App\Support\DocumentLogo::background() }};" @endif>
                        @if ($docLogo)
                            <img src="{{ route('settings.logo.show') }}?v={{ crc32($docLogo) }}" alt="Logo atual da loja">
                        @else
                            <img src="{{ asset('img/logo-icon.png') }}" alt="Logo do Meu Cash (padrão)" class="is-default">
                        @endif
                    </div>
                    <div class="min-w-0">
                        <label class="btn btn-light btn-sm mb-1" for="doc-logo-file"><x-icon name="upload" width="15" height="15" /> {{ $docLogo ? 'Trocar logo' : 'Escolher logo' }}</label>
                        <input type="file" id="doc-logo-file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="visually-hidden" data-logo-file>
                        <input type="hidden" name="logo" form="doc-logo-form" data-logo-data>
                        <label @class(['doc-logo-bg', 'd-none' => ! $docLogo]) data-logo-bg-wrap>
                            <input type="color" name="bg" form="doc-logo-form" value="{{ \App\Support\DocumentLogo::background() }}" data-logo-bg>
                            <span>Cor do fundo no termo</span>
                        </label>
                        @error('logo')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="submit" form="doc-logo-form" class="btn btn-primary btn-sm d-none" data-logo-save>Salvar logo</button>
                            @if ($docLogo)
                                <button type="submit" form="doc-logo-remove" class="btn btn-link btn-sm text-danger p-0" data-confirm="Remover a logo da loja? Os documentos voltam a usar a logo do Meu Cash.">Usar a logo do Meu Cash</button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="panel mt-3">
            <div class="panel-header"><h2 class="panel-title">Resumos por e-mail</h2></div>
            <div class="panel-body">
                <div class="form-check form-switch mb-2">
                    <input type="hidden" name="weekly_summary" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" name="weekly_summary" id="weekly_summary" value="1" @checked(old('weekly_summary', $settings['weekly_summary']) === '1')>
                    <label class="form-check-label fw-semibold" for="weekly_summary">Resumo da semana, toda segunda-feira</label>
                </div>
                <p class="small text-muted-2 mb-3">Os administradores recebem faturamento, lucro, parcelas atrasadas, mais vendidos e o andamento da meta da semana anterior.</p>
                <button type="submit" form="summary-preview-form" class="btn btn-light btn-sm">Enviar uma prévia para mim</button>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header"><h2 class="panel-title">Mensagens do WhatsApp</h2></div>
            <div class="panel-body">
                <p class="small text-muted-2">Use as variáveis {cliente}, {valor}, {vencimento}, {parcela} e {empresa}.</p>
                <x-textarea name="whatsapp_template_lembrete" label="Lembrete de parcela próxima" :value="$settings['whatsapp_template_lembrete']" rows="2" required />
                <x-textarea name="whatsapp_template_vence_hoje" label="Parcela vencendo hoje" :value="$settings['whatsapp_template_vence_hoje']" rows="2" required />
                <x-textarea name="whatsapp_template_atrasada" label="Parcela atrasada" :value="$settings['whatsapp_template_atrasada']" rows="2" required />
                <x-textarea name="whatsapp_template_pagamento" label="Confirmação de pagamento" :value="$settings['whatsapp_template_pagamento']" rows="2" required />
            </div>
        </div>
        <div class="panel mt-3">
            <div class="panel-header"><h2 class="panel-title">Cláusulas do comprovante de venda</h2></div>
            <div class="panel-body">
                <x-textarea name="receipt_terms" label="Uma cláusula por linha" :value="$settings['receipt_terms']" rows="7" help="Aparecem numeradas no comprovante, antes das assinaturas." />
            </div>
        </div>
    </div>
    <div class="col-12 text-end">
        <button class="btn btn-primary">Salvar configurações</button>
    </div>
</form>
<form method="POST" action="{{ route('settings.summary.preview') }}" id="summary-preview-form" data-no-lock>@csrf</form>
<form method="POST" action="{{ route('settings.logo.store') }}" id="doc-logo-form">@csrf</form>
<form method="POST" action="{{ route('settings.logo.destroy') }}" id="doc-logo-remove">@csrf @method('DELETE')</form>

@push('scripts')
<script>
// Converte a logo para JPG no navegador (o gerador de PDF do servidor só aceita JPG).
(() => {
    const file = document.querySelector('[data-logo-file]');
    if (!file) return;
    const data = document.querySelector('[data-logo-data]');
    const preview = document.querySelector('[data-logo-preview]');
    const save = document.querySelector('[data-logo-save]');
    const bg = document.querySelector('[data-logo-bg]');
    const bgWrap = document.querySelector('[data-logo-bg-wrap]');
    bg.addEventListener('input', () => { save.classList.remove('d-none'); preview.style.background = bg.value; });
    file.addEventListener('change', () => {
        const f = file.files[0];
        if (!f) return;
        const url = URL.createObjectURL(f);
        const img = new Image();
        img.onload = () => {
            const max = 600;
            let w = img.naturalWidth || 600, h = img.naturalHeight || 600;
            const scale = Math.min(1, max / Math.max(w, h));
            w = Math.max(40, Math.round(w * scale)); h = Math.max(40, Math.round(h * scale));
            const canvas = document.createElement('canvas');
            canvas.width = w; canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, w, h);
            ctx.drawImage(img, 0, 0, w, h);
            data.value = canvas.toDataURL('image/jpeg', 0.9);
            // Cor do fundo da logo (cantos da imagem): o cabeçalho do termo usa essa cor.
            const px = [[1, 1], [w - 2, 1], [1, h - 2], [w - 2, h - 2]].map(([x, y]) => ctx.getImageData(x, y, 1, 1).data);
            const avg = i => Math.round(px.reduce((s, p) => s + p[i], 0) / px.length);
            bg.value = '#' + [0, 1, 2].map(i => avg(i).toString(16).padStart(2, '0')).join('');
            bgWrap.classList.remove('d-none');
            preview.style.background = bg.value;
            preview.innerHTML = '';
            const shown = new Image(); shown.src = data.value; shown.alt = 'Nova logo';
            preview.appendChild(shown);
            save.classList.remove('d-none');
            URL.revokeObjectURL(url);
        };
        img.onerror = () => { alert('Não consegui abrir essa imagem. Tente um PNG ou JPG.'); URL.revokeObjectURL(url); };
        img.src = url;
    });
})();
</script>
@endpush
@endsection
