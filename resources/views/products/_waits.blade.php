@php
    $waiting = $waits->whereNull('notified_at');
    $inStock = $product->quantity > 0;
@endphp
<section class="panel mb-3" id="espera" x-data="{ manual: {{ old('name') ? 'true' : 'false' }} }">
    <header class="form-section-head">
        <span class="stat-icon accent-{{ $inStock && $waiting->isNotEmpty() ? 'green' : 'amber' }}"><x-icon name="bell" width="18" height="18" /></span>
        <div class="min-w-0">
            <h2 class="panel-title">Me avisa quando chegar</h2>
            <p class="form-section-desc">
                @if ($inStock && $waiting->isNotEmpty())
                    Chegou! {{ $waiting->count() === 1 ? '1 pessoa está esperando' : $waiting->count().' pessoas estão esperando' }}: avise no WhatsApp.
                @else
                    {{ $waiting->count() ? ($waiting->count() === 1 ? '1 pessoa esperando' : $waiting->count().' pessoas esperando') : 'Ninguém esperando ainda' }}. Quando o produto voltar, aparece em "Hoje na sua loja".
                @endif
            </p>
        </div>
    </header>

    @if ($waits->isNotEmpty())
        <ul class="wait-list">
            @foreach ($waits as $wait)
                <li @class(['is-done' => $wait->notified_at])>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold">{{ $wait->name }}</div>
                        <div class="small text-muted-2">
                            {{ $wait->phone() ? phone_br($wait->phone()) : 'sem WhatsApp' }} · pediu {{ $wait->created_at->format('d/m') }}@if ($wait->note) · {{ $wait->note }}@endif
                            @if ($wait->notified_at) · <strong>avisado {{ $wait->notified_at->format('d/m H:i') }}</strong>@endif
                        </div>
                    </div>
                    @if (! $wait->notified_at && $wait->phone())
                        <a href="{{ route('waits.notify', $wait) }}" target="_blank" rel="noopener" @class(['btn btn-sm', 'btn-success' => $inStock, 'btn-light' => ! $inStock]) onclick="setTimeout(() => location.reload(), 1500)"><x-icon name="whatsapp" width="15" height="15" /> Avisar</a>
                    @endif
                    <form method="POST" action="{{ route('waits.destroy', $wait) }}">@csrf @method('DELETE')<button class="icon-btn border-0 bg-transparent" title="Tirar da lista" aria-label="Tirar {{ $wait->name }} da lista"><x-icon name="x" width="15" height="15" /></button></form>
                </li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('waits.store', $product) }}" class="panel-body inset-form">
        @csrf
        <div class="row g-2 align-items-end">
            <div class="col-md-5" x-show="!manual">
                <label class="form-label small" for="wait-customer">Cliente</label>
                <select name="customer_id" id="wait-customer" class="form-select form-select-sm" :disabled="manual">
                    <option value="">Escolha o cliente</option>
                    @foreach ($waitCustomers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}{{ $c->whatsapp ? ' · '.phone_br($c->whatsapp) : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3" x-show="manual" x-cloak>
                <label class="form-label small" for="wait-name">Nome</label>
                <input type="text" name="name" id="wait-name" class="form-control form-control-sm" maxlength="120" value="{{ old('name') }}" :disabled="!manual">
            </div>
            <div class="col-md-2" x-show="manual" x-cloak>
                <label class="form-label small" for="wait-phone">WhatsApp</label>
                <input type="tel" name="phone" id="wait-phone" class="form-control form-control-sm" placeholder="(99) 99999-9999" value="{{ old('phone') }}" :disabled="!manual">
            </div>
            <div class="col-md-4">
                <label class="form-label small" for="wait-note">Observação</label>
                <input type="text" name="note" id="wait-note" class="form-control form-control-sm" maxlength="200" placeholder="Ex.: quer na cor preta">
            </div>
            <div class="col-md-3"><button class="btn btn-primary btn-sm w-100">Anotar</button></div>
        </div>
        @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        <button type="button" class="btn btn-link btn-sm px-0 mt-1" @click="manual = !manual" x-text="manual ? 'Escolher cliente cadastrado' : 'Não tem cadastro? Escrever nome e WhatsApp'"></button>
    </form>
</section>
@once
@push('scripts')
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
@endpush
@endonce
