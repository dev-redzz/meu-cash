@extends('layouts.app')

@section('title', 'Inventário')

@section('subtitle')
    <a href="{{ route('stock.index') }}" class="back-link"><x-icon name="arrow-left" width="15" height="15" /> Estoque</a>
@endsection

@section('content')
<div x-data="inventory(@js($products))" x-init="load()">
    <div class="row g-3">
        <div class="col-xl-5">
            <section class="panel mb-3">
                <header class="form-section-head">
                    <span class="stat-icon accent-violet"><x-icon name="barcode" width="18" height="18" /></span>
                    <div class="min-w-0">
                        <h2 class="panel-title">Contar pelo leitor</h2>
                        <p class="form-section-desc">Bipe cada unidade que está na loja. A contagem fica salva neste aparelho até você aplicar.</p>
                    </div>
                </header>
                <div class="panel-body">
                    <label class="form-label" for="inv_scan">Código de barras</label>
                    <div class="input-group">
                        <input type="text" id="inv_scan" class="form-control" placeholder="Bipe ou digite o código + Enter" autocomplete="off" autofocus
                               x-model="code" @keydown.enter.prevent="scan(code)">
                        <button type="button" class="btn btn-light" x-show="cameraSupported" @click="openCamera()">Câmera</button>
                    </div>
                    <div class="form-text" role="status" aria-live="polite" :class="error ? 'text-negative' : 'text-positive'" x-show="message" x-text="message"></div>
                    <div class="scan-camera mt-2" x-show="cameraOpen">
                        <video x-ref="video" playsinline muted></video>
                        <button type="button" class="btn btn-sm btn-light mt-2" @click="closeCamera()">Fechar câmera</button>
                    </div>

                    <div class="inv-summary mt-3">
                        <div><span>Produtos contados</span><strong x-text="countedIds().length + ' de ' + products.length"></strong></div>
                        <div><span>Conferem</span><strong class="text-positive" x-text="rows().filter(r => r.diff === 0).length"></strong></div>
                        <div><span>Com diferença</span><strong class="text-negative" x-text="rows().filter(r => r.diff !== 0).length"></strong></div>
                    </div>
                </div>
            </section>

            <section class="panel">
                <header class="form-section-head">
                    <span class="stat-icon accent-slate"><x-icon name="list" width="18" height="18" /></span>
                    <div class="min-w-0">
                        <h2 class="panel-title">Contar sem código</h2>
                        <p class="form-section-desc">Para o que não tem etiqueta: busque e digite a quantidade.</p>
                    </div>
                </header>
                <div class="panel-body">
                    <input type="search" class="form-control mb-2" placeholder="Buscar produto" x-model="search" aria-label="Buscar produto">
                    <ul class="entry-list inv-pick">
                        <template x-for="p in filtered()" :key="p.id">
                            <li>
                                <span class="min-w-0 flex-grow-1 text-truncate" x-text="p.name"></span>
                                <input type="number" min="0" class="form-control form-control-sm inv-qty" :aria-label="'Quantidade contada de ' + p.name"
                                       :value="counts[p.id] ?? ''" @input="set(p.id, $event.target.value)" placeholder="—">
                            </li>
                        </template>
                    </ul>
                </div>
            </section>
        </div>

        <div class="col-xl-7">
            <section class="panel">
                <header class="form-section-head">
                    <span class="stat-icon accent-blue"><x-icon name="layers" width="18" height="18" /></span>
                    <div class="min-w-0">
                        <h2 class="panel-title">Contado × sistema</h2>
                        <p class="form-section-desc">Só os produtos contados entram no ajuste. O que ninguém contou fica como está.</p>
                    </div>
                </header>
                <template x-if="!rows().length">
                    <x-empty icon="barcode" message="Bipe o primeiro produto para começar." />
                </template>
                <div class="table-responsive" x-show="rows().length">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Produto</th><th class="num">Sistema</th><th class="num">Contado</th><th class="num">Diferença</th><th></th></tr></thead>
                        <tbody>
                            <template x-for="r in rows()" :key="r.id">
                                <tr>
                                    <td x-text="r.name"></td>
                                    <td class="num" x-text="r.expected"></td>
                                    <td class="num fw-semibold" x-text="r.counted"></td>
                                    <td class="num">
                                        <span class="pill" :class="r.diff === 0 ? 'pill-success' : 'pill-danger'" x-text="r.diff === 0 ? 'confere' : (r.diff > 0 ? '+' + r.diff : r.diff)"></span>
                                    </td>
                                    <td class="text-end"><button type="button" class="icon-btn" @click="remove(r.id)" :aria-label="'Tirar ' + r.name + ' da contagem'"><x-icon name="x" width="14" height="14" /></button></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <form method="POST" action="{{ route('stock.inventory.apply') }}" class="panel-body d-flex flex-wrap gap-2 justify-content-end border-top" x-show="rows().length" @submit="clear()">
                    @csrf
                    <template x-for="r in rows()" :key="'f' + r.id"><input type="hidden" :name="'counts[' + r.id + ']'" :value="r.counted"></template>
                    <button type="button" class="btn btn-light" @click="if (confirm('Apagar a contagem deste aparelho?')) reset()">Recomeçar</button>
                    <button type="submit" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Aplicar no estoque</button>
                </form>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function inventory(products) {
    const KEY = 'mc-inventario-{{ tenant_id() }}';
    return {
        products, counts: {}, code: '', message: '', error: false, search: '',
        cameraOpen: false, stream: null,
        cameraSupported: 'BarcodeDetector' in window && !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia),
        load() { try { this.counts = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { this.counts = {}; } },
        save() { try { localStorage.setItem(KEY, JSON.stringify(this.counts)); } catch (e) {} },
        clear() { try { localStorage.removeItem(KEY); } catch (e) {} },
        reset() { this.counts = {}; this.clear(); this.message = ''; },
        countedIds() { return Object.keys(this.counts).filter(id => this.counts[id] !== '' && this.counts[id] !== null); },
        rows() {
            return this.countedIds().map(id => {
                const p = this.products.find(x => String(x.id) === String(id));
                if (!p) return null;
                const counted = parseInt(this.counts[id], 10) || 0;
                return { id: p.id, name: p.name, expected: p.expected, counted, diff: counted - p.expected };
            }).filter(Boolean).sort((a, b) => Math.abs(b.diff) - Math.abs(a.diff));
        },
        filtered() {
            const q = this.search.trim().toLowerCase();
            return (q ? this.products.filter(p => p.name.toLowerCase().includes(q)) : this.products).slice(0, 40);
        },
        set(id, value) {
            if (value === '') { delete this.counts[id]; } else { this.counts[id] = Math.max(0, parseInt(value, 10) || 0); }
            this.counts = { ...this.counts }; this.save();
        },
        remove(id) { delete this.counts[id]; this.counts = { ...this.counts }; this.save(); },
        scan(code) {
            code = String(code || '').trim();
            this.code = '';
            if (!code) return;
            const clean = code.replace(/\s+/g, '');
            const p = this.products.find(x => x.barcode && x.barcode === code) || this.products.find(x => (x.codes || []).includes(clean));
            if (!p) { this.error = true; this.message = `Nenhum produto em estoque com o código ${code}.`; return; }
            this.counts[p.id] = (parseInt(this.counts[p.id], 10) || 0) + 1;
            this.counts = { ...this.counts }; this.save();
            this.error = false;
            this.message = `${p.name}: ${this.counts[p.id]} de ${p.expected} no sistema.`;
        },
        async openCamera() {
            try {
                const detector = new BarcodeDetector();
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                this.cameraOpen = true;
                const video = this.$refs.video;
                video.srcObject = this.stream;
                await video.play();
                let last = '';
                const loop = async () => {
                    if (!this.cameraOpen) return;
                    try {
                        const found = await detector.detect(video);
                        if (found.length && found[0].rawValue !== last) {
                            last = found[0].rawValue;
                            this.scan(last);
                            setTimeout(() => { last = ''; }, 1500);
                        }
                    } catch (e) {}
                    requestAnimationFrame(loop);
                };
                loop();
            } catch (e) {
                this.error = true;
                this.message = 'Não foi possível abrir a câmera. Verifique a permissão do navegador.';
                this.closeCamera();
            }
        },
        closeCamera() {
            this.cameraOpen = false;
            if (this.stream) { this.stream.getTracks().forEach(t => t.stop()); this.stream = null; }
        },
    };
}
</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
@endpush
