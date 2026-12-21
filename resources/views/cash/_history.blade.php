<section class="panel">
    <div class="panel-header"><h2 class="panel-title">Fechamentos anteriores</h2></div>
    @forelse ($history as $h)
        @php $diff = $h->difference(); @endphp
        <div class="list-row small">
            <span class="min-w-0">{{ $h->closed_at->format('d/m H:i') }} · {{ $h->closer?->firstName() }}<span class="text-muted-2"> · esperado {{ money($h->expected_amount) }}, contado {{ money($h->counted_amount) }}</span></span>
            <span @class(['pill', 'pill-success' => abs($diff) < 0.01, 'pill-danger' => abs($diff) >= 0.01])>{{ abs($diff) < 0.01 ? 'bateu' : ($diff > 0 ? '+ ' : '− ').money(abs($diff)) }}</span>
        </div>
    @empty
        <div class="panel-body small text-muted-2">Nenhum caixa fechado ainda.</div>
    @endforelse
</section>
