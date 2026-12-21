@extends('layouts.app')

@section('title', 'Ferramentas de vendas')

@section('content')
@include('tools._tabs')
<div class="row g-3">
    <div class="col-lg-6">
        <form method="POST" action="{{ route('tools.fees.update') }}" class="panel">
            @csrf @method('PUT')
            <div class="form-section-head"><span class="stat-icon accent-green"><x-icon name="dollar" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Quanto a maquininha cobra</h2><p class="form-section-desc">Confira no app da sua maquininha. Vale para a venda, o produto e o financeiro.</p></div></div>
            <div class="panel-body">
                <div class="row gx-3">
                    <div class="col-sm-4"><x-input name="card_fee_debit" label="Débito (%)" :value="number_format((float) $fees['debit'], 2, ',', '.')" inputmode="decimal" data-no-prefix /></div>
                    <div class="col-sm-4"><x-input name="card_fee_credit" label="Crédito à vista (%)" :value="number_format((float) $fees['credit'], 2, ',', '.')" inputmode="decimal" data-no-prefix /></div>
                    <div class="col-sm-4"><x-input name="card_fee_installment" label="A mais por parcela (%)" :value="number_format((float) $fees['perInstallment'], 2, ',', '.')" inputmode="decimal" data-no-prefix help="Soma a cada parcela depois da 1ª." /></div>
                </div>
                <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Salvar taxas</button>
            </div>
        </form>
    </div>
    <div class="col-lg-6">
        <section class="panel">
            <div class="panel-header"><h2 class="panel-title">Numa venda de R$ 100,00</h2><span class="small text-muted-2">com as taxas salvas</span></div>
            @foreach (\App\Support\CardFees::simulate(100) as $row)
                <div class="list-row"><span>{{ $row['label'] }}</span><span class="text-end"><strong class="num">{{ money($row['net']) }}</strong> <span class="small text-muted-2">taxa {{ money($row['fee']) }}</span></span></div>
            @endforeach
            <div class="panel-body pt-2 small text-muted-2">Onde aparece: Simular cartão e Quanto sobra (Nova venda), Lucro líquido (produto e Financeiro) e Taxas do cartão (Financeiro).</div>
        </section>
    </div>
</div>
@endsection
