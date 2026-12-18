// Catálogo em PDF: busca os produtos, desenha as fotos num canvas (vira JPEG) e monta o A4 com o jsPDF.
(() => {
    const form = document.querySelector('[data-catalog-pdf]');
    if (!form) return;

    const $ = (sel) => document.querySelector(sel);
    const result = $('[data-pdf-result]');
    const progress = $('[data-pdf-progress]');
    const bar = $('[data-pdf-bar]');
    const step = $('[data-pdf-step]');
    const makeBtn = form.querySelector('[data-pdf-make]');
    const allBox = form.querySelector('[data-cat-all]');
    const catBoxes = [...form.querySelectorAll('input[name="categories[]"]')];
    const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
    let currentFile = null;
    let currentUrl = null;
    let shareText = '';
    // Medidas do cartão no A4 (mm): 3 colunas; a foto ocupa 80% da largura do cartão.
    const CARD_W = (210 - 12 * 2 - 6 * 2) / 3;
    const FRAME_RATIO = (CARD_W - 4) / (CARD_W * 0.8 - 4);

    // "Todas" desmarca as outras e vice-versa.
    allBox?.addEventListener('change', () => { if (allBox.checked) catBoxes.forEach(b => (b.checked = false)); else if (!catBoxes.some(b => b.checked)) allBox.checked = true; });
    catBoxes.forEach(b => b.addEventListener('change', () => { allBox.checked = !catBoxes.some(x => x.checked); }));

    const hexToRgb = (hex) => { const m = /^#?([0-9a-f]{6})$/i.exec(hex || ''); const n = parseInt(m ? m[1] : '111827', 16); return [(n >> 16) & 255, (n >> 8) & 255, n & 255]; };
    const slug = (s) => (s || 'loja').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40) || 'loja';

    // Foto → JPEG recortado para caber no quadro (cover), em tamanho bom para tela de celular.
    const loadPhoto = async (url, ratio) => {
        try {
            const res = await fetch(url, { credentials: 'same-origin' });
            if (!res.ok) return null;
            const blob = await res.blob();
            const img = await new Promise((ok, fail) => { const i = new Image(); i.onload = () => ok(i); i.onerror = fail; i.src = URL.createObjectURL(blob); });
            const W = 600, H = Math.round(600 / ratio);
            const c = document.createElement('canvas'); c.width = W; c.height = H;
            const g = c.getContext('2d');
            g.fillStyle = '#ffffff'; g.fillRect(0, 0, W, H);
            const s = Math.max(W / img.naturalWidth, H / img.naturalHeight);
            const w = img.naturalWidth * s, h = img.naturalHeight * s;
            g.drawImage(img, (W - w) / 2, (H - h) / 2, w, h);
            URL.revokeObjectURL(img.src);
            return c.toDataURL('image/jpeg', 0.82);
        } catch (e) { return null; }
    };

    const limit = async (list, n, fn) => {
        const out = new Array(list.length); let i = 0;
        await Promise.all(Array.from({ length: Math.min(n, list.length) }, async () => { while (i < list.length) { const k = i++; out[k] = await fn(list[k], k); } }));
        return out;
    };

    const build = (data, photos, opts) => {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({ unit: 'mm', format: 'a4', compress: true });
        const store = data.store;
        const brand = hexToRgb(store.color);
        const onBrand = hexToRgb(store.on_color);
        const PW = 210, PH = 297, M = 12, GAP = 6, COLS = 3;
        const CW = (PW - M * 2 - GAP * (COLS - 1)) / COLS;
        const PHOTO = CW * 0.8;
        const CH = PHOTO + (opts.price ? 24 : 17);
        const FOOT = 16;
        const bottom = PH - FOOT;

        const header = (first) => {
            if (first) {
                doc.setFillColor(...brand); doc.rect(0, 0, PW, 36, 'F');
                let x = M;
                if (store.logo?.src) {
                    const bg = hexToRgb(store.logo.bg || '#ffffff');
                    doc.setFillColor(...bg); doc.roundedRect(M, 7, 22, 22, 3, 3, 'F');
                    try {
                        const p = doc.getImageProperties(store.logo.src);
                        const s = Math.min(18 / p.width, 18 / p.height);
                        doc.addImage(store.logo.src, 'JPEG', M + 11 - (p.width * s) / 2, 18 - (p.height * s) / 2, p.width * s, p.height * s);
                    } catch (e) { /* logo inválida: segue sem */ }
                    x = M + 27;
                }
                doc.setTextColor(...onBrand);
                doc.setFont('helvetica', 'bold'); doc.setFontSize(19);
                doc.text(doc.splitTextToSize(store.name, 120)[0], x, 17);
                doc.setFont('helvetica', 'normal'); doc.setFontSize(10.5);
                doc.text(`${opts.title} · ${data.date}`, x, 24.5);
                if (store.whatsapp) {
                    doc.setFont('helvetica', 'bold'); doc.setFontSize(10.5);
                    doc.text(`WhatsApp ${store.whatsapp}`, PW - M, 17, { align: 'right' });
                    if (store.whatsapp_link) doc.link(PW - M - 55, 12, 55, 7, { url: store.whatsapp_link });
                }
                if (store.instagram) {
                    doc.setFont('helvetica', 'normal'); doc.setFontSize(9.5);
                    doc.text(`@${store.instagram}`, PW - M, 24.5, { align: 'right' });
                }
                return 46;
            }
            doc.setFillColor(...brand); doc.rect(0, 0, PW, 4, 'F');
            doc.setTextColor(100, 110, 125); doc.setFont('helvetica', 'normal'); doc.setFontSize(8.5);
            doc.text(`${store.name} · ${opts.title}`, M, 11);
            return 17;
        };

        const sectionTitle = (name, y) => {
            doc.setTextColor(15, 23, 42); doc.setFont('helvetica', 'bold'); doc.setFontSize(12.5);
            doc.text(name, M, y + 5);
            doc.setDrawColor(...brand); doc.setLineWidth(0.8); doc.line(M, y + 7.6, M + 14, y + 7.6);
            return y + 12;
        };

        const card = (item, photo, x, y) => {
            doc.setDrawColor(228, 231, 236); doc.setLineWidth(0.25); doc.setFillColor(255, 255, 255);
            doc.roundedRect(x, y, CW, CH, 2.5, 2.5, 'FD');
            const px = x + 2, py = y + 2, pw = CW - 4, ph = PHOTO - 4;
            if (photo) {
                doc.addImage(photo, 'JPEG', px, py, pw, ph, undefined, 'FAST');
            } else {
                doc.setFillColor(244, 245, 247); doc.rect(px, py, pw, ph, 'F');
                doc.setTextColor(152, 162, 179); doc.setFont('helvetica', 'normal'); doc.setFontSize(8);
                doc.text('sem foto', px + pw / 2, py + ph / 2 + 1, { align: 'center' });
            }
            let ty = y + PHOTO + 3.6;
            doc.setTextColor(15, 23, 42); doc.setFont('helvetica', 'bold'); doc.setFontSize(9.2);
            const name = doc.splitTextToSize(item.name, CW - 5).slice(0, 2);
            if (doc.splitTextToSize(item.name, CW - 5).length > 2) name[1] = name[1].replace(/\s*\S*$/, '') + '…';
            doc.text(name, x + 2.5, ty, { lineHeightFactor: 1.15 });
            ty += name.length * 3.9;
            const extra = [];
            if (item.sizes.length) extra.push('Tam. ' + item.sizes.join(' · '));
            if (item.colors.length) extra.push(item.colors.join(', '));
            if (!extra.length && item.brand) extra.push(item.brand);
            if (extra.length) {
                doc.setFont('helvetica', 'normal'); doc.setFontSize(7.6); doc.setTextColor(85, 98, 122);
                doc.text(doc.splitTextToSize(extra.join(' — '), CW - 5)[0], x + 2.5, ty + 0.4);
            }
            if (opts.price) {
                const py2 = y + CH - 4;
                doc.setTextColor(...brand.map(c => Math.min(c, 140)));
                if (item.max_price > item.price) {
                    doc.setFont('helvetica', 'normal'); doc.setFontSize(7.4); doc.text('a partir de', x + 2.5, py2 - 4.4);
                }
                doc.setFont('helvetica', 'bold'); doc.setFontSize(12.5);
                doc.text(money.format(item.price), x + 2.5, py2);
            }
        };

        let y = header(true);
        let col = 0;
        let lastCat = null;
        data.items.forEach((item, i) => {
            const groupByCat = opts.groups;
            if (groupByCat && item.category !== lastCat) {
                if (col) { y += CH + GAP; col = 0; }
                if (y + 12 + CH > bottom) { doc.addPage(); y = header(false); }
                y = sectionTitle(item.category, y);
                lastCat = item.category;
            }
            if (col === 0 && y + CH > bottom) { doc.addPage(); y = header(false); }
            card(item, photos[i], M + col * (CW + GAP), y);
            col++;
            if (col === COLS) { col = 0; y += CH + GAP; }
        });

        const pages = doc.getNumberOfPages();
        for (let p = 1; p <= pages; p++) {
            doc.setPage(p);
            doc.setDrawColor(228, 231, 236); doc.setLineWidth(0.25); doc.line(M, PH - FOOT + 3, PW - M, PH - FOOT + 3);
            doc.setFont('helvetica', 'normal'); doc.setFontSize(8.5); doc.setTextColor(85, 98, 122);
            const parts = [];
            if (store.whatsapp) parts.push(`Pedidos no WhatsApp ${store.whatsapp}`);
            if (store.link) parts.push(store.link.replace(/^https?:\/\//, ''));
            parts.push('Preços sujeitos a alteração e ao estoque');
            const footY = PH - FOOT + 9;
            doc.text(parts.join('  ·  '), M, footY, { maxWidth: PW - M * 2 - 16 });
            if (store.link) doc.link(M, footY - 4, PW - M * 2 - 16, 6, { url: store.link });
            else if (store.whatsapp_link) doc.link(M, footY - 4, 70, 6, { url: store.whatsapp_link });
            doc.text(`${p}/${pages}`, PW - M, footY, { align: 'right' });
        }
        return doc;
    };

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!window.jspdf) { alert('O gerador de PDF ainda está carregando. Tente de novo em instantes.'); return; }
        const params = new URLSearchParams();
        catBoxes.filter(b => b.checked).forEach(b => params.append('categories[]', b.value));
        if (form.photo_only?.checked) params.set('photo_only', '1');
        if (form.online_only?.checked) params.set('online_only', '1');
        const opts = { price: !!form.price?.checked, title: (form.title?.value || 'Catálogo').trim() || 'Catálogo' };

        makeBtn.disabled = true; result.hidden = true; progress.hidden = false;
        step.textContent = 'Buscando os produtos…'; bar.style.width = '5%';
        try {
            const res = await fetch(`${form.dataset.url}?${params}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error('Não deu para buscar os produtos.');
            const data = await res.json();
            if (!data.items.length) throw new Error('Nenhum produto com esses filtros.');
            opts.groups = new Set(data.items.map(i => i.category)).size > 1;

            let done = 0;
            const photos = await limit(data.items, 4, async (item) => {
                const img = item.photo ? await loadPhoto(item.photo, FRAME_RATIO) : null;
                done++; step.textContent = `Preparando as fotos (${done}/${data.items.length})…`;
                bar.style.width = `${5 + (done / data.items.length) * 85}%`;
                return img;
            });
            step.textContent = 'Montando as páginas…'; bar.style.width = '95%';
            await new Promise(r => setTimeout(r, 30));
            const doc = build(data, photos, opts);

            const name = `catalogo-${slug(data.store.name)}-${data.date.replace(/\//g, '-')}.pdf`;
            const blob = doc.output('blob');
            currentFile = new File([blob], name, { type: 'application/pdf' });
            if (currentUrl) URL.revokeObjectURL(currentUrl);
            currentUrl = URL.createObjectURL(blob);

            const pages = doc.getNumberOfPages();
            $('[data-pdf-name]').textContent = name;
            $('[data-pdf-info]').textContent = `${data.items.length} ${data.items.length === 1 ? 'produto' : 'produtos'} · ${pages} ${pages === 1 ? 'página' : 'páginas'} · ${(blob.size / 1048576).toFixed(1).replace('.', ',')} MB`;
            const dl = $('[data-pdf-download]'); dl.href = currentUrl; dl.download = name;
            const canShare = !!(navigator.canShare && navigator.canShare({ files: [currentFile] }));
            $('[data-pdf-share]').hidden = !canShare;
            $('[data-pdf-tip]').hidden = canShare;
            shareText = data.store.link ? `Confira nosso catálogo! Também dá para pedir pela loja online: ${data.store.link}` : 'Confira nosso catálogo!';
            progress.hidden = true; result.hidden = false;
        } catch (err) {
            progress.hidden = true;
            alert(err.message || 'Não deu para gerar o PDF.');
        } finally {
            makeBtn.disabled = false;
        }
    });

    $('[data-pdf-share]')?.addEventListener('click', async () => {
        if (!currentFile) return;
        try { await navigator.share({ files: [currentFile], title: currentFile.name, text: shareText }); } catch (e) { /* cancelou */ }
    });
})();
