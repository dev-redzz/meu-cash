/* Loja online: busca, categorias, ordenação, página do produto, sacola e pedido pelo WhatsApp. */
(function () {
    'use strict';

    var dataEl = document.getElementById('shop-data');
    if (!dataEl) return;
    var SHOP = JSON.parse(dataEl.textContent);
    var byId = {};    // item da vitrine (pelo id dele ou de qualquer tamanho/cor da grade)
    var units = {};   // o que vai para a sacola: produto comum ou um tamanho/cor específico
    var vlabel = function (v) { return [v.size, v.color].filter(Boolean).join(' · '); };
    SHOP.products.forEach(function (p) {
        byId[p.id] = p;
        if (!p.variants.length) {
            units[p.id] = { id: p.id, item: p, name: p.name, variant: '', price: p.price, stock: p.stock };
            return;
        }
        p.variants.forEach(function (v) {
            byId[v.id] = p;
            if (v.stock > 0) units[v.id] = { id: v.id, item: p, name: p.name, variant: vlabel(v), price: v.price, stock: v.stock };
        });
    });
    var unitIds = function (p) { return p.variants.length ? p.variants.map(function (v) { return String(v.id); }) : [String(p.id)]; };
    var fullName = function (u) { return u.variant ? u.name + ' (' + u.variant + ')' : u.name; };

    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
    var money = function (v) { return 'R$\u00a0' + Number(v || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; };
    var norm = function (s) { return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); };
    var plural = function (n, one, many) { return n + ' ' + (n === 1 ? one : many); };
    var icon = function (path, size) {
        return '<svg width="' + (size || 20) + '" height="' + (size || 20) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>';
    };
    var ICONS = {
        plus: '<path d="M12 5v14M5 12h14"/>',
        minus: '<path d="M5 12h14"/>',
        check: '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        trash: '<path d="M4 7h16M9 7V4h6v3M6.5 7l1 13h9l1-13"/>',
        share: '<circle cx="18" cy="5" r="2.6"/><circle cx="6" cy="12" r="2.6"/><circle cx="18" cy="19" r="2.6"/><path d="m8.3 10.7 7.4-4.3M8.3 13.3l7.4 4.3"/>',
        left: '<path d="m15 6-6 6 6 6"/>',
        right: '<path d="m9 6 6 6-6 6"/>',
        card: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/>',
        truck: '<path d="M2 6h11v10H2z"/><path d="M13 9h4.5L21 12.5V16h-8"/><circle cx="6.5" cy="17.5" r="1.9"/><circle cx="17" cy="17.5" r="1.9"/>',
        pin: '<path d="M12 21s7-6.1 7-11.5A7 7 0 0 0 5 9.5C5 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        wa: '<path d="M3.5 20.5 5 16a8.5 8.5 0 1 1 3.2 3.1z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-1.8-.9-.9.9a4 4 0 0 1-2.3-2.3l.9-.9-.9-1.8z"/>',
    };

    /* ---------- Armazenamento (pode falhar em aba anônima: a loja funciona igual) ---------- */
    var store = {
        get: function (k, fallback) { try { var v = localStorage.getItem(SHOP.key + k); return v === null ? fallback : JSON.parse(v); } catch (e) { return fallback; } },
        set: function (k, v) { try { localStorage.setItem(SHOP.key + k, JSON.stringify(v)); } catch (e) { /* sem armazenamento */ } },
    };

    /* ---------- Avisos ---------- */
    var toastEl = $('[data-shop-toast]');
    var toastTimer;
    var toast = function (text) {
        // Janela aberta fica por cima de tudo: o aviso precisa estar dentro dela para aparecer.
        var host = $('dialog[open]') || document.body;
        if (toastEl.parentNode !== host) host.appendChild(toastEl);
        toastEl.textContent = text;
        toastEl.classList.add('is-on');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toastEl.classList.remove('is-on'); }, 2600);
    };

    /* ---------- Sacola ---------- */
    var cart = store.get('-cart', {});
    Object.keys(cart).forEach(function (id) {
        var u = units[id];
        var q = Math.min(parseInt(cart[id], 10) || 0, u ? u.stock : 0);
        if (q > 0) cart[id] = q; else delete cart[id];
    });

    var count = function () { return Object.keys(cart).reduce(function (s, id) { return s + cart[id]; }, 0); };
    var total = function () { return Object.keys(cart).reduce(function (s, id) { return s + cart[id] * units[id].price; }, 0); };
    var inCartOf = function (p) { return unitIds(p).reduce(function (s, id) { return s + (cart[id] || 0); }, 0); };

    var thumb = function (p, cls) {
        return p.photos.length
            ? '<img class="' + cls + '" src="' + esc(p.photos[0]) + '" alt="" loading="lazy">'
            : '<span class="' + cls + ' shop-noimg" aria-hidden="true">' + esc(p.name.charAt(0).toUpperCase()) + '</span>';
    };

    var renderCart = function () {
        var n = count();
        var ids = Object.keys(cart);

        $$('[data-shop-count]').forEach(function (el) { el.textContent = n; el.hidden = n === 0 && el.classList.contains('shop-bag-count'); });
        $$('[data-shop-sum]').forEach(function (el) { el.textContent = money(total()); });
        $('[data-shop-bar]').hidden = n === 0;
        document.body.classList.toggle('has-bar', n > 0);
        var bagBtn = $('.shop-bag-btn .shop-sr');
        if (bagBtn) bagBtn.textContent = n ? 'Abrir sacola, ' + plural(n, 'item', 'itens') : 'Abrir sacola, vazia';

        $('[data-shop-lines]').innerHTML = ids.map(function (id) {
            var u = units[id];
            var label = esc(fullName(u));
            return '<li class="shop-line">' + thumb(u.item, 'shop-line-img') +
                '<div class="shop-line-info"><p class="shop-line-name">' + esc(u.name) + '</p>' +
                    (u.variant ? '<span class="shop-line-variant">' + esc(u.variant) + '</span>' : '') +
                    '<p class="shop-line-price">' + money(u.price * cart[id]) + '</p></div>' +
                '<div class="shop-qty" role="group" aria-label="Quantidade de ' + label + '">' +
                    '<button type="button" data-shop-dec="' + id + '" aria-label="' + (cart[id] === 1 ? 'Remover ' + label : 'Diminuir') + '">' + icon(cart[id] === 1 ? ICONS.trash : ICONS.minus, 16) + '</button>' +
                    '<span aria-live="polite">' + cart[id] + '</span>' +
                    '<button type="button" data-shop-inc="' + id + '" aria-label="Aumentar"' + (cart[id] >= u.stock ? ' disabled' : '') + '>' + icon(ICONS.plus, 16) + '</button>' +
                '</div></li>';
        }).join('');

        $('[data-shop-cart-empty]').hidden = ids.length > 0;
        $('[data-shop-checkout]').hidden = ids.length === 0;
        $('[data-shop-cart-foot]').hidden = ids.length === 0;

        $$('.shop-card').forEach(function (card) {
            var p = byId[card.getAttribute('data-id')];
            var btn = $('.shop-quick', card);
            var n = inCartOf(p);
            var full = n >= p.stock;
            card.classList.toggle('in-cart', n > 0);
            btn.disabled = full;
            btn.innerHTML = n ? '<span class="shop-quick-n">' + n + '</span>' : icon(ICONS.plus);
            var what = p.variants.length ? 'Escolher tamanho de ' + p.name : 'Adicionar ' + p.name + ' à sacola';
            btn.setAttribute('aria-label', full ? p.name + ': todas as unidades já estão na sacola' : what + (n ? ' (' + n + ' na sacola)' : ''));
        });
    };

    var change = function (id, delta, quiet) {
        var u = units[id];
        if (!u) return false;
        var before = cart[id] || 0;
        var q = Math.max(0, Math.min(before + delta, u.stock));
        if (q === before) {
            if (delta > 0) toast('Só temos ' + plural(u.stock, 'unidade', 'unidades') + ' de ' + fullName(u) + '.');
            return false;
        }
        if (q === 0) delete cart[id]; else cart[id] = q;
        store.set('-cart', cart);
        renderCart();
        if (!quiet) toast(delta > 0 ? fullName(u) + ' na sacola.' : (q === 0 ? fullName(u) + ' removido da sacola.' : 'Quantidade atualizada.'));
        return true;
    };

    /* ---------- Lista: busca, categoria e ordem ---------- */
    var grid = $('[data-shop-grid]');
    var cards = $$('.shop-card', grid);
    var sortEl = $('[data-shop-sort]');
    var state = { q: '', cat: '', sort: sortEl ? sortEl.value : 'new' };

    var applyFilters = function () {
        var q = norm(state.q.trim());
        var shown = 0;
        cards.forEach(function (card) {
            var ok = (!state.cat || card.getAttribute('data-cat') === state.cat) && (!q || card.getAttribute('data-search').indexOf(q) !== -1);
            card.hidden = !ok;
            if (ok) shown++;
        });
        var totalEl = $('[data-shop-total]');
        if (totalEl) totalEl.innerHTML = '<strong>' + shown + '</strong> ' + (shown === 1 ? 'produto' : 'produtos') + (state.cat ? ' em ' + esc(state.cat) : '') + (q ? ' para "' + esc(state.q.trim()) + '"' : '');
        $('[data-shop-empty]').hidden = shown > 0 || cards.length === 0;
    };

    var applySort = function () {
        var num = function (c, a) { return parseFloat(c.getAttribute(a)); };
        var sorted = cards.slice().sort(function (a, b) {
            if (state.sort === 'low') return num(a, 'data-price') - num(b, 'data-price');
            if (state.sort === 'high') return num(b, 'data-price') - num(a, 'data-price');
            if (state.sort === 'az') return a.getAttribute('data-search').localeCompare(b.getAttribute('data-search'));
            if (state.sort === 'featured') return (num(b, 'data-featured') - num(a, 'data-featured')) || (num(a, 'data-order') - num(b, 'data-order'));
            return num(a, 'data-order') - num(b, 'data-order');
        });
        sorted.forEach(function (card) { grid.appendChild(card); });
    };

    var setCategory = function (cat) {
        state.cat = cat;
        $$('[data-shop-cat]').forEach(function (b) {
            var on = b.getAttribute('data-shop-cat') === cat;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        applyFilters();
    };

    /* ---------- Janelas (sacola e produto) ---------- */
    var cartDialog = $('[data-shop-cart]');
    var productDialog = $('[data-shop-product]');
    var lastFocus = null;
    var pushed = false;

    var openDialog = function (dialog) {
        if (dialog.open) return;
        lastFocus = document.activeElement;
        if (typeof dialog.showModal === 'function') dialog.showModal(); else dialog.setAttribute('open', '');
        document.documentElement.classList.add('shop-lock');
    };
    var closeDialog = function (dialog) {
        if (!dialog.open) return;
        if (typeof dialog.close === 'function') dialog.close(); else dialog.removeAttribute('open');
    };
    [cartDialog, productDialog].forEach(function (dialog) {
        dialog.addEventListener('close', function () {
            if (!cartDialog.open && !productDialog.open) document.documentElement.classList.remove('shop-lock');
            if (dialog === productDialog && pushed) { pushed = false; history.back(); }
            if (lastFocus && document.contains(lastFocus)) lastFocus.focus();
        });
        // Clique fora do conteúdo fecha.
        dialog.addEventListener('click', function (e) { if (e.target === dialog) closeDialog(dialog); });
    });

    /* ---------- Página do produto ---------- */
    var current = null;
    var photoIndex = 0;
    var pick = 1;
    var sel = { size: null, color: null };

    var same = function (a, b) { return String(a || '').toLowerCase() === String(b || '').toLowerCase(); };
    /* Tamanho/cor escolhidos: devolve a combinação (ou null se ainda falta escolher). */
    var chosen = function (p) {
        if (!p.variants.length) return units[p.id];
        if (p.sizes.length && !sel.size) return null;
        if (p.colors.length && !sel.color) return null;
        var v = p.variants.filter(function (x) { return (!p.sizes.length || same(x.size, sel.size)) && (!p.colors.length || same(x.color, sel.color)); })[0];
        return v ? (units[v.id] || { id: v.id, item: p, name: p.name, variant: vlabel(v), price: v.price, stock: 0 }) : null;
    };
    var hasStock = function (p, size, color) {
        return p.variants.some(function (v) { return v.stock > 0 && (size === null || same(v.size, size)) && (color === null || same(v.color, color)); });
    };
    var variantPicker = function (p) {
        if (!p.variants.length) return '';
        var html = '';
        if (p.colors.length) {
            html += '<fieldset class="shop-variant"><legend>Cor' + (sel.color ? ': <span>' + esc(sel.color) + '</span>' : '') + '</legend><div class="shop-options">' +
                p.colors.map(function (c) {
                    var ok = hasStock(p, null, c);
                    return '<button type="button" class="shop-option" data-shop-color="' + esc(c) + '" aria-pressed="' + (same(sel.color, c) ? 'true' : 'false') + '"' + (ok ? '' : ' disabled aria-label="' + esc(c) + ', esgotado"') + '>' + esc(c) + '</button>';
                }).join('') + '</div></fieldset>';
        }
        if (p.sizes.length) {
            html += '<fieldset class="shop-variant"><legend>Tamanho' + (sel.size ? ': <span>' + esc(sel.size) + '</span>' : '') + '</legend><div class="shop-options">' +
                p.sizes.map(function (sz) {
                    var ok = hasStock(p, sz, p.colors.length && sel.color ? sel.color : null);
                    return '<button type="button" class="shop-option" data-shop-size="' + esc(sz) + '" aria-pressed="' + (same(sel.size, sz) ? 'true' : 'false') + '"' + (ok ? '' : ' disabled aria-label="' + esc(sz) + ', esgotado' + (sel.color ? ' nesta cor' : '') + '"') + '>' + esc(sz) + '</button>';
                }).join('') + '</div></fieldset>';
        }
        return html;
    };
    var missing = function (p) {
        if (p.colors.length && !sel.color) return 'Escolha a cor';
        if (p.sizes.length && !sel.size) return 'Escolha o tamanho';
        return '';
    };

    var renderProduct = function () {
        var p = current;
        var u = chosen(p);
        var stock = u ? u.stock : p.stock;
        var inCart = u ? (cart[u.id] || 0) : inCartOf(p);
        var left = stock - inCart;
        var need = missing(p);
        pick = Math.max(1, Math.min(pick, Math.max(1, left)));
        var priceText = u ? money(u.price) : (p.max_price > p.price ? '<small>a partir de</small> ' + money(p.price) : money(p.price));

        var gallery = p.photos.length
            ? '<div class="shop-gallery-main"><img src="' + esc(p.photos[photoIndex]) + '" alt="' + esc(p.name) + (p.photos.length > 1 ? ', foto ' + (photoIndex + 1) + ' de ' + p.photos.length : '') + '">' +
                (p.photos.length > 1
                    ? '<button type="button" class="shop-gallery-nav is-prev" data-shop-photo="' + ((photoIndex - 1 + p.photos.length) % p.photos.length) + '" aria-label="Foto anterior">' + icon(ICONS.left) + '</button>' +
                      '<button type="button" class="shop-gallery-nav is-next" data-shop-photo="' + ((photoIndex + 1) % p.photos.length) + '" aria-label="Próxima foto">' + icon(ICONS.right) + '</button>'
                    : '') + '</div>' +
              (p.photos.length > 1
                    ? '<div class="shop-thumbs">' + p.photos.map(function (src, i) {
                        return '<button type="button" data-shop-photo="' + i + '" aria-label="Ver foto ' + (i + 1) + '"' + (i === photoIndex ? ' aria-current="true"' : '') + '><img src="' + esc(src) + '" alt=""></button>';
                    }).join('') + '</div>'
                    : '')
            : '<div class="shop-gallery-main"><span class="shop-noimg" aria-hidden="true">' + esc(p.name.charAt(0).toUpperCase()) + '</span></div>';

        var stockLine = u && u.stock === 0 ? 'Esgotado nesta combinação'
            : (stock === 1 ? 'Última unidade' : (SHOP.showStock ? plural(stock, 'unidade disponível', 'unidades disponíveis') : 'Disponível'));
        var addLabel = need || (u && u.stock === 0 ? 'Esgotado' : (left <= 0 ? 'Tudo na sacola' : 'Adicionar à sacola'));
        var canAdd = !need && u && left > 0;

        $('[data-shop-product-body]').innerHTML =
            '<div class="shop-gallery">' + gallery + '</div>' +
            '<div class="shop-product-info">' +
                (p.category ? '<p class="shop-card-cat">' + esc(p.category) + '</p>' : '') +
                '<h2 id="shop-product-title" class="shop-product-name" tabindex="-1">' + esc(p.name) + '</h2>' +
                '<p class="shop-product-price">' + priceText + '</p>' +
                '<p class="shop-product-stock' + (stock === 1 ? ' is-last' : '') + '" aria-live="polite">' + (need ? (p.variants.length > 1 ? plural(p.variants.filter(function (v) { return v.stock > 0; }).length, 'opção disponível', 'opções disponíveis') : 'Disponível') : stockLine) + (inCart ? ' · ' + inCart + ' na sua sacola' : '') + '</p>' +
                variantPicker(p) +
                specs(p, u) +
                (p.description ? '<div class="shop-product-desc">' + esc(p.description) + '</div>' : '') +
                '<div class="shop-product-buy">' +
                    '<div class="shop-qty is-lg" role="group" aria-label="Quantidade">' +
                        '<button type="button" data-shop-pick="-1" aria-label="Diminuir quantidade"' + (pick <= 1 || !canAdd ? ' disabled' : '') + '>' + icon(ICONS.minus, 18) + '</button>' +
                        '<span aria-live="polite">' + pick + '</span>' +
                        '<button type="button" data-shop-pick="1" aria-label="Aumentar quantidade"' + (pick >= left || !canAdd ? ' disabled' : '') + '>' + icon(ICONS.plus, 18) + '</button>' +
                    '</div>' +
                    '<button type="button" class="shop-btn shop-btn-accent" data-shop-add-picked' + (canAdd ? '' : ' aria-disabled="true"') + '>' + addLabel + '</button>' +
                '</div>' +
                (need ? '<p class="shop-variant-hint" data-shop-need>' + need + ' para adicionar à sacola.</p>' : '') +
                (SHOP.whatsapp ? '<button type="button" class="shop-btn shop-btn-outline" data-shop-ask>' + icon(ICONS.wa, 18) + 'Perguntar sobre este produto</button>' : '') +
                '<button type="button" class="shop-link" data-shop-share>' + icon(ICONS.share, 16) + 'Compartilhar</button>' +
                facts() + related(p) +
            '</div>';
    };

    /* Ficha do produto: código, marca, categoria e o tamanho/cor escolhido. */
    var specs = function (p, u) {
        var v = u && u.variant ? p.variants.filter(function (x) { return String(x.id) === String(u.id); })[0] : null;
        var rows = [];
        if (p.code) rows.push(['Código', p.code]);
        if (p.brand) rows.push(['Marca', p.brand]);
        if (p.category) rows.push(['Categoria', p.category]);
        if (v && v.size) rows.push(['Tamanho', v.size]);
        if (v && v.color) rows.push(['Cor', v.color]);
        if (!rows.length) return '';
        return '<dl class="shop-specs">' + rows.map(function (r) { return '<div><dt>' + r[0] + '</dt><dd>' + esc(r[1]) + '</dd></div>'; }).join('') + '</dl>';
    };

    /* Como pagar e receber: responde as duas dúvidas de quem está decidindo. */
    var facts = function () {
        var rows = [];
        if (SHOP.payments.length) rows.push(icon(ICONS.card, 18) + '<span><strong>Pagamento</strong>' + esc(SHOP.payments.join(' · ')) + '</span>');
        rows.push(icon(SHOP.delivery ? ICONS.truck : ICONS.pin, 18) + '<span><strong>' + (SHOP.delivery ? 'Entrega ou retirada' : 'Retirada na loja') + '</strong>' +
            (SHOP.delivery ? 'Você escolhe na sacola e combina com a loja.' : 'Você combina o horário com a loja.') + '</span>');
        return '<ul class="shop-facts">' + rows.map(function (r) { return '<li>' + r + '</li>'; }).join('') + '</ul>';
    };

    var related = function (p) {
        var same = SHOP.products.filter(function (o) { return o.id !== p.id && p.category && o.category === p.category; });
        var rest = SHOP.products.filter(function (o) { return o.id !== p.id && same.indexOf(o) === -1; });
        var withPhoto = function (a, b) { return (b.photos.length ? 1 : 0) - (a.photos.length ? 1 : 0); };
        var list = same.sort(withPhoto).concat(rest.sort(withPhoto)).slice(0, 4);
        if (!list.length) return '';
        return '<section class="shop-related" aria-labelledby="shop-related-title"><h3 id="shop-related-title">Você também pode gostar</h3><ul>' +
            list.map(function (o) {
                return '<li><a href="' + esc(productUrl(o)) + '" data-shop-detail="' + o.id + '">' + thumb(o, 'shop-related-img') +
                    '<span class="shop-related-name">' + esc(o.name) + '</span><span class="shop-related-price">' + money(o.price) + '</span></a></li>';
            }).join('') + '</ul></section>';
    };

    var productUrl = function (p) { return SHOP.url + '?p=' + p.id; };

    var openProduct = function (id, fromHistory) {
        var p = byId[id];
        if (!p) return;
        var wasOpen = productDialog.open;
        current = p; photoIndex = 0; pick = 1;
        // Link de um tamanho/cor específico já abre com ele escolhido; opção única já vem marcada.
        var direct = p.variants.filter(function (v) { return String(v.id) === String(id) && String(id) !== String(p.id); })[0];
        sel = { size: direct ? direct.size : null, color: direct ? direct.color : null };
        var openSizes = p.sizes.filter(function (sz) { return hasStock(p, sz, null); });
        var openColors = p.colors.filter(function (c) { return hasStock(p, null, c); });
        if (!sel.size && p.sizes.length === 1) sel.size = p.sizes[0];
        if (!sel.color && p.colors.length === 1) sel.color = p.colors[0];
        if (!sel.color && openColors.length === 1 && p.colors.length) sel.color = openColors[0];
        if (!sel.size && openSizes.length === 1 && p.sizes.length && (!p.colors.length || sel.color)) sel.size = hasStock(p, openSizes[0], sel.color) ? openSizes[0] : null;
        renderProduct();
        openDialog(productDialog);
        $$('.shop-product-in, .shop-product-info', productDialog).forEach(function (el) { el.scrollTop = 0; });
        var title = $('#shop-product-title');
        if (title) title.focus();
        if (!fromHistory) {
            // Trocar de produto com a janela aberta não empilha histórico: "voltar" fecha a janela de uma vez.
            if (wasOpen || new URLSearchParams(location.search).get('p') === String(p.id)) history.replaceState({ p: p.id }, '', productUrl(p));
            else { history.pushState({ p: p.id }, '', productUrl(p)); pushed = true; }
        }
    };

    window.addEventListener('popstate', function () {
        var id = new URLSearchParams(location.search).get('p');
        pushed = false;
        if (id && byId[id]) openProduct(id, true); else closeDialog(productDialog);
    });

    /* ---------- Pedido ---------- */
    var field = function (id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; };
    var receive = function () { var r = $('input[name="shop-receive"]:checked'); return r ? r.value : ''; };

    var syncAddress = function () {
        var box = $('[data-shop-address]');
        if (box) box.hidden = receive() !== 'Entrega';
    };

    var send = function () {
        if (!SHOP.whatsapp || !count()) return;
        var address = field('shop-address');
        if (receive() === 'Entrega' && !address) {
            var el = document.getElementById('shop-address');
            el.setAttribute('aria-invalid', 'true');
            el.focus();
            toast('Informe o endereço de entrega.');
            return;
        }

        // Código curto do pedido: aparece na mensagem e no sistema da loja, para os dois baterem.
        var ref = '';
        var abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        for (var r = 0; r < 5; r++) ref += abc.charAt(Math.floor(Math.random() * abc.length));

        var lines = ['*Pedido #' + ref + ' pela loja online*', SHOP.store, ''];
        Object.keys(cart).forEach(function (id) { var u = units[id]; lines.push(cart[id] + 'x ' + fullName(u) + ' — ' + money(u.price * cart[id]).replace('\u00a0', ' ')); });
        lines.push('', '*Total: ' + money(total()).replace('\u00a0', ' ') + '*', '');
        if (field('shop-name')) lines.push('Nome: ' + field('shop-name'));
        if (receive()) lines.push('Receber: ' + receive() + (receive() === 'Entrega' ? ' — ' + address : ''));
        if (field('shop-pay')) lines.push('Pagamento: ' + field('shop-pay'));
        if (field('shop-note')) lines.push('Obs.: ' + field('shop-note'));

        store.set('-who', { name: field('shop-name'), address: address, phone: field('shop-phone') });

        // O pedido também fica guardado no sistema da loja (em segundo plano: o WhatsApp abre na hora, sem esperar).
        if (SHOP.orderUrl && window.fetch) {
            try {
                fetch(SHOP.orderUrl, {
                    method: 'POST',
                    keepalive: true,
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': SHOP.csrf },
                    body: JSON.stringify({
                        ref: ref, name: field('shop-name'), phone: field('shop-phone'), delivery: receive(), address: address,
                        payment: field('shop-pay'), note: field('shop-note'),
                        items: Object.keys(cart).map(function (id) { return { id: Number(id), qty: cart[id] }; })
                    })
                }).catch(function () { /* o pedido já foi pelo WhatsApp */ });
            } catch (e) { /* idem */ }
        }

        window.open('https://wa.me/' + SHOP.whatsapp + '?text=' + encodeURIComponent(lines.join('\n').trim()), '_blank', 'noopener');
    };

    var share = function () {
        var p = current;
        var data = { title: p.name, text: p.name + ' — ' + money(p.price).replace('\u00a0', ' ') + ' na ' + SHOP.store, url: productUrl(p) };
        if (navigator.share) { navigator.share(data).catch(function () { /* cancelado */ }); return; }
        var done = function () { toast('Link copiado.'); };
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(data.url).then(done, function () { toast(data.url); });
        else toast(data.url);
    };

    /* ---------- Eventos ---------- */
    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-shop-add],[data-shop-inc],[data-shop-dec],[data-shop-open],[data-shop-close],[data-shop-cat],[data-shop-detail],[data-shop-send],[data-shop-photo],[data-shop-pick],[data-shop-add-picked],[data-shop-ask],[data-shop-share],[data-shop-reset],[data-shop-size],[data-shop-color]');
        if (!t) return;

        if (t.hasAttribute('data-shop-detail')) {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) return;
            e.preventDefault();
            openProduct(t.getAttribute('data-shop-detail'));
        } else if (t.hasAttribute('data-shop-add')) {
            change(t.getAttribute('data-shop-add'), 1);
        } else if (t.hasAttribute('data-shop-inc')) {
            var incId = t.getAttribute('data-shop-inc');
            change(incId, 1, true);
            var again = $('[data-shop-inc="' + incId + '"]');
            if (again && !again.disabled) again.focus();
        } else if (t.hasAttribute('data-shop-dec')) {
            var decId = t.getAttribute('data-shop-dec');
            change(decId, -1, true);
            var back = $('[data-shop-dec="' + decId + '"]') || $('[data-shop-close]', cartDialog);
            if (back) back.focus();
        } else if (t.hasAttribute('data-shop-open')) {
            closeDialog(productDialog);
            openDialog(cartDialog);
        } else if (t.hasAttribute('data-shop-close')) {
            closeDialog(t.closest('dialog'));
        } else if (t.hasAttribute('data-shop-cat')) {
            setCategory(t.getAttribute('data-shop-cat'));
        } else if (t.hasAttribute('data-shop-reset')) {
            state.q = ''; $('[data-shop-search]').value = ''; setCategory('');
        } else if (t.hasAttribute('data-shop-send')) {
            send();
        } else if (t.hasAttribute('data-shop-photo')) {
            photoIndex = parseInt(t.getAttribute('data-shop-photo'), 10) || 0;
            var wasNav = t.classList.contains('shop-gallery-nav') ? (t.classList.contains('is-prev') ? '.is-prev' : '.is-next') : null;
            renderProduct();
            var focusBack = wasNav ? $('.shop-gallery-nav' + wasNav) : $('.shop-thumbs [aria-current]');
            if (focusBack) focusBack.focus();
        } else if (t.hasAttribute('data-shop-pick')) {
            var dir = parseInt(t.getAttribute('data-shop-pick'), 10);
            pick += dir;
            renderProduct();
            var pickBtn = $('[data-shop-pick="' + dir + '"]');
            (pickBtn && !pickBtn.disabled ? pickBtn : $('[data-shop-add-picked]')).focus();
        } else if (t.hasAttribute('data-shop-size') || t.hasAttribute('data-shop-color')) {
            var isSize = t.hasAttribute('data-shop-size');
            var val = t.getAttribute(isSize ? 'data-shop-size' : 'data-shop-color');
            if (isSize) sel.size = val;
            else {
                sel.color = val;
                // Trocou a cor e o tamanho escolhido não existe nela: desmarca o tamanho.
                if (sel.size && !hasStock(current, sel.size, val)) sel.size = null;
            }
            pick = 1;
            renderProduct();
            var again2 = $('[data-shop-' + (isSize ? 'size' : 'color') + '="' + val.replace(/"/g, '\\"') + '"]');
            if (again2) again2.focus();
        } else if (t.hasAttribute('data-shop-add-picked')) {
            var u = chosen(current);
            if (!u || missing(current)) {
                var hint = $('[data-shop-need]');
                if (hint) { hint.classList.add('is-warn'); }
                var firstOpt = $('.shop-variant .shop-option:not(:disabled)');
                if (firstOpt) firstOpt.focus();
                toast(missing(current) + '.');
                return;
            }
            if (change(u.id, pick, true)) {
                toast(plural(pick, 'unidade', 'unidades') + ' de ' + fullName(u) + ' na sacola.');
                closeDialog(productDialog);
            }
        } else if (t.hasAttribute('data-shop-ask')) {
            var cu = chosen(current);
            var asked = cu ? fullName(cu) : current.name;
            var msg = 'Olá! Tenho interesse neste produto da loja ' + SHOP.store + ':\n\n' + asked + ' — ' + money(cu ? cu.price : current.price).replace('\u00a0', ' ') + '\n' + productUrl(current);
            window.open('https://wa.me/' + SHOP.whatsapp + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
        } else if (t.hasAttribute('data-shop-share')) {
            share();
        }
    });

    var search = $('[data-shop-search]');
    search.addEventListener('input', function () { state.q = search.value; applyFilters(); });
    $('[data-shop-search-form]').addEventListener('submit', function (e) {
        e.preventDefault();
        search.blur();
        $('#produtos').scrollIntoView({ block: 'start' });
    });
    if (sortEl) sortEl.addEventListener('change', function (e) { state.sort = e.target.value; applySort(); });
    applySort();
    document.addEventListener('change', function (e) {
        if (e.target.name === 'shop-receive') syncAddress();
        if (e.target.id === 'shop-address') e.target.removeAttribute('aria-invalid');
    });

    /* ---------- Início ---------- */
    var who = store.get('-who', {});
    if (who.name && document.getElementById('shop-name')) document.getElementById('shop-name').value = who.name;
    if (who.address && document.getElementById('shop-address')) document.getElementById('shop-address').value = who.address;
    if (who.phone && document.getElementById('shop-phone')) document.getElementById('shop-phone').value = who.phone;

    syncAddress();
    renderCart();
    if (SHOP.open && byId[SHOP.open]) openProduct(SHOP.open);
})();
