/* Loja online: busca, categorias, ordenação, página do produto, sacola e pedido pelo WhatsApp. */
(function () {
    'use strict';

    var dataEl = document.getElementById('shop-data');
    if (!dataEl) return;
    var SHOP = JSON.parse(dataEl.textContent);
    var byId = {};
    SHOP.products.forEach(function (p) { byId[p.id] = p; });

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
        var p = byId[id];
        var q = Math.min(parseInt(cart[id], 10) || 0, p ? p.stock : 0);
        if (q > 0) cart[id] = q; else delete cart[id];
    });

    var count = function () { return Object.keys(cart).reduce(function (s, id) { return s + cart[id]; }, 0); };
    var total = function () { return Object.keys(cart).reduce(function (s, id) { return s + cart[id] * byId[id].price; }, 0); };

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
            var p = byId[id];
            return '<li class="shop-line">' + thumb(p, 'shop-line-img') +
                '<div class="shop-line-info"><p class="shop-line-name">' + esc(p.name) + '</p><p class="shop-line-price">' + money(p.price * cart[id]) + '</p></div>' +
                '<div class="shop-qty" role="group" aria-label="Quantidade de ' + esc(p.name) + '">' +
                    '<button type="button" data-shop-dec="' + id + '" aria-label="' + (cart[id] === 1 ? 'Remover ' + esc(p.name) : 'Diminuir') + '">' + icon(cart[id] === 1 ? ICONS.trash : ICONS.minus, 16) + '</button>' +
                    '<span aria-live="polite">' + cart[id] + '</span>' +
                    '<button type="button" data-shop-inc="' + id + '" aria-label="Aumentar"' + (cart[id] >= p.stock ? ' disabled' : '') + '>' + icon(ICONS.plus, 16) + '</button>' +
                '</div></li>';
        }).join('');

        $('[data-shop-cart-empty]').hidden = ids.length > 0;
        $('[data-shop-checkout]').hidden = ids.length === 0;
        $('[data-shop-cart-foot]').hidden = ids.length === 0;

        $$('.shop-card').forEach(function (card) {
            var id = card.getAttribute('data-id');
            var btn = $('.shop-quick', card);
            var full = (cart[id] || 0) >= byId[id].stock;
            card.classList.toggle('in-cart', !!cart[id]);
            btn.disabled = full;
            btn.innerHTML = cart[id] ? '<span class="shop-quick-n">' + cart[id] + '</span>' : icon(ICONS.plus);
            btn.setAttribute('aria-label', full ? byId[id].name + ': todas as unidades já estão na sacola' : 'Adicionar ' + byId[id].name + ' à sacola' + (cart[id] ? ' (' + cart[id] + ' na sacola)' : ''));
        });
    };

    var change = function (id, delta, quiet) {
        var p = byId[id];
        if (!p) return false;
        var before = cart[id] || 0;
        var q = Math.max(0, Math.min(before + delta, p.stock));
        if (q === before) {
            if (delta > 0) toast('Só temos ' + plural(p.stock, 'unidade', 'unidades') + ' de ' + p.name + '.');
            return false;
        }
        if (q === 0) delete cart[id]; else cart[id] = q;
        store.set('-cart', cart);
        renderCart();
        if (!quiet) toast(delta > 0 ? p.name + ' na sacola.' : (q === 0 ? p.name + ' removido da sacola.' : 'Quantidade atualizada.'));
        return true;
    };

    /* ---------- Lista: busca, categoria e ordem ---------- */
    var grid = $('[data-shop-grid]');
    var cards = $$('.shop-card', grid);
    var state = { q: '', cat: '', sort: 'new' };

    var applyFilters = function () {
        var q = norm(state.q.trim());
        var shown = 0;
        cards.forEach(function (card) {
            var ok = (!state.cat || card.getAttribute('data-cat') === state.cat) && (!q || card.getAttribute('data-search').indexOf(q) !== -1);
            card.hidden = !ok;
            if (ok) shown++;
        });
        var totalEl = $('[data-shop-total]');
        if (totalEl) totalEl.textContent = plural(shown, 'produto', 'produtos') + (state.cat ? ' em ' + state.cat : '') + (q ? ' para "' + state.q.trim() + '"' : '');
        $('[data-shop-empty]').hidden = shown > 0 || cards.length === 0;
    };

    var applySort = function () {
        var num = function (c, a) { return parseFloat(c.getAttribute(a)); };
        var sorted = cards.slice().sort(function (a, b) {
            if (state.sort === 'low') return num(a, 'data-price') - num(b, 'data-price');
            if (state.sort === 'high') return num(b, 'data-price') - num(a, 'data-price');
            if (state.sort === 'az') return a.getAttribute('data-search').localeCompare(b.getAttribute('data-search'));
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

    var renderProduct = function () {
        var p = current;
        var inCart = cart[p.id] || 0;
        var left = p.stock - inCart;
        pick = Math.max(1, Math.min(pick, Math.max(1, left)));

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

        var stockLine = p.stock === 1 ? 'Última unidade' : (SHOP.showStock ? plural(p.stock, 'unidade disponível', 'unidades disponíveis') : 'Disponível');

        $('[data-shop-product-body]').innerHTML =
            '<div class="shop-gallery">' + gallery + '</div>' +
            '<div class="shop-product-info">' +
                (p.category ? '<p class="shop-card-cat">' + esc(p.category) + '</p>' : '') +
                '<h2 id="shop-product-title" class="shop-product-name" tabindex="-1">' + esc(p.name) + '</h2>' +
                '<p class="shop-product-price">' + money(p.price) + '</p>' +
                '<p class="shop-product-stock' + (p.stock === 1 ? ' is-last' : '') + '">' + stockLine + (inCart ? ' · ' + inCart + ' na sua sacola' : '') + '</p>' +
                (p.description ? '<div class="shop-product-desc">' + esc(p.description) + '</div>' : '') +
                '<div class="shop-product-buy">' +
                    '<div class="shop-qty is-lg" role="group" aria-label="Quantidade">' +
                        '<button type="button" data-shop-pick="-1" aria-label="Diminuir quantidade"' + (pick <= 1 ? ' disabled' : '') + '>' + icon(ICONS.minus, 18) + '</button>' +
                        '<span aria-live="polite">' + pick + '</span>' +
                        '<button type="button" data-shop-pick="1" aria-label="Aumentar quantidade"' + (pick >= left ? ' disabled' : '') + '>' + icon(ICONS.plus, 18) + '</button>' +
                    '</div>' +
                    '<button type="button" class="shop-btn shop-btn-accent" data-shop-add-picked' + (left <= 0 ? ' disabled' : '') + '>' + (left <= 0 ? 'Tudo na sacola' : 'Adicionar à sacola') + '</button>' +
                '</div>' +
                (SHOP.whatsapp ? '<button type="button" class="shop-btn shop-btn-outline" data-shop-ask>' + icon(ICONS.wa, 18) + 'Perguntar sobre este produto</button>' : '') +
                '<button type="button" class="shop-link" data-shop-share>' + icon(ICONS.share, 16) + 'Compartilhar</button>' +
                facts() + related(p) +
            '</div>';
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

        var lines = ['*Pedido pela loja online*', SHOP.store, ''];
        Object.keys(cart).forEach(function (id) { lines.push(cart[id] + 'x ' + byId[id].name + ' — ' + money(byId[id].price * cart[id]).replace('\u00a0', ' ')); });
        lines.push('', '*Total: ' + money(total()).replace('\u00a0', ' ') + '*', '');
        if (field('shop-name')) lines.push('Nome: ' + field('shop-name'));
        if (receive()) lines.push('Receber: ' + receive() + (receive() === 'Entrega' ? ' — ' + address : ''));
        if (field('shop-pay')) lines.push('Pagamento: ' + field('shop-pay'));
        if (field('shop-note')) lines.push('Obs.: ' + field('shop-note'));

        store.set('-who', { name: field('shop-name'), address: address });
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
        var t = e.target.closest('[data-shop-add],[data-shop-inc],[data-shop-dec],[data-shop-open],[data-shop-close],[data-shop-cat],[data-shop-detail],[data-shop-send],[data-shop-photo],[data-shop-pick],[data-shop-add-picked],[data-shop-ask],[data-shop-share],[data-shop-reset]');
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
        } else if (t.hasAttribute('data-shop-add-picked')) {
            if (change(current.id, pick, true)) {
                toast(plural(pick, 'unidade', 'unidades') + ' de ' + current.name + ' na sacola.');
                closeDialog(productDialog);
            }
        } else if (t.hasAttribute('data-shop-ask')) {
            var msg = 'Olá! Tenho interesse neste produto da loja ' + SHOP.store + ':\n\n' + current.name + ' — ' + money(current.price).replace('\u00a0', ' ') + '\n' + productUrl(current);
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
    $('[data-shop-sort]').addEventListener('change', function (e) { state.sort = e.target.value; applySort(); });
    document.addEventListener('change', function (e) {
        if (e.target.name === 'shop-receive') syncAddress();
        if (e.target.id === 'shop-address') e.target.removeAttribute('aria-invalid');
    });

    /* ---------- Início ---------- */
    var who = store.get('-who', {});
    if (who.name && document.getElementById('shop-name')) document.getElementById('shop-name').value = who.name;
    if (who.address && document.getElementById('shop-address')) document.getElementById('shop-address').value = who.address;

    syncAddress();
    renderCart();
    if (SHOP.open && byId[SHOP.open]) openProduct(SHOP.open);
})();
