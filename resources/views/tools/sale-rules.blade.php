@extends('layouts.app')

@section('title', 'Ferramentas de vendas')

@section('content')
@include('tools._tabs')
<form method="POST" action="{{ route('tools.sale-rules.update') }}" class="row g-3">
    @csrf @method('PUT')
    <div class="col-lg-6">
        <section class="panel h-100">
            <div class="form-section-head"><span class="stat-icon accent-amber"><x-icon name="check" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Desconto com aprovação</h2><p class="form-section-desc">Acima do limite, o funcionário pede e você aprova pelo celular.</p></div></div>
            <div class="panel-body">
                <x-input name="max_discount" type="number" min="0" max="100" label="Desconto máximo sem aprovação (%)" :value="$rules['max_discount']" help="Administradores não precisam de aprovação." />
            </div>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="panel h-100">
            <div class="form-section-head"><span class="stat-icon accent-green"><x-icon name="whatsapp" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Pós-venda</h2><p class="form-section-desc">No dia marcado, aparece em Hoje na sua loja o botão para perguntar no WhatsApp.</p></div></div>
            <div class="panel-body">
                <x-input name="followup_days" type="number" min="0" max="60" label="Mandar mensagem depois de quantos dias" :value="$rules['followup_days']" help="Deixe 0 para não usar." />
                <x-textarea name="whatsapp_template_posvenda" label="Mensagem" rows="3" :value="$rules['whatsapp_template_posvenda']" help="Use {cliente}, {produto} e {empresa}." />
            </div>
        </section>
    </div>
    <div class="col-12"><button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Salvar regras</button></div>
</form>
@endsection
