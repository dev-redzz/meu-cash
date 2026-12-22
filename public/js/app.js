/* Janela de confirmação no visual do sistema (substitui a caixa cinza do navegador) */
window.mcConfirm = function (message, form) {
    return new Promise(function (resolve) {
        var button = form && form.querySelector('[type="submit"], button:not([type])');
        var label = button ? button.textContent.trim() : 'Confirmar';
        var danger = /excluir|cancelar|remover|desativar|suspender|apagar/i.test(label + ' ' + message);
        var overlay = document.createElement('div');
        overlay.className = 'confirm-overlay';
        overlay.innerHTML =
            '<div class="confirm-box" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title">' +
            '<span class="confirm-icon ' + (danger ? 'is-danger' : '') + '">' +
            (danger ? '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17.5v.5"/></svg>'
                    : '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/></svg>') +
            '</span><h3 id="confirm-title" class="confirm-title"></h3><p class="confirm-text"></p>' +
            '<div class="confirm-actions"><button type="button" class="btn btn-light" data-no>Voltar</button>' +
            '<button type="button" class="btn ' + (danger ? 'btn-danger' : 'btn-primary') + '" data-yes></button></div></div>';
        var parts = message.split(/\?\s+/);
        var title = message.indexOf('?') > 0 ? message.slice(0, message.indexOf('?') + 1) : 'Confirmar ação';
        var text = message.indexOf('?') > 0 ? message.slice(message.indexOf('?') + 1).trim() : message;
        overlay.querySelector('.confirm-title').textContent = title;
        overlay.querySelector('.confirm-text').textContent = text;
        overlay.querySelector('[data-yes]').textContent = label.length > 2 && label.length < 30 ? label : 'Confirmar';
        if (!text) overlay.querySelector('.confirm-text').remove();
        document.body.appendChild(overlay);
        requestAnimationFrame(function () { overlay.classList.add('is-open'); });
        var done = function (value) {
            overlay.classList.remove('is-open');
            document.removeEventListener('keydown', onKey);
            setTimeout(function () { overlay.remove(); }, 150);
            resolve(value);
        };
        var onKey = function (e) { if (e.key === 'Escape') done(false); };
        document.addEventListener('keydown', onKey);
        overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) done(false); });
        overlay.querySelector('[data-no]').addEventListener('click', function () { done(false); });
        overlay.querySelector('[data-yes]').addEventListener('click', function () { done(true); });
        setTimeout(function () { overlay.querySelector('[data-yes]').focus(); }, 30);
    });
};

document.addEventListener('submit', function (event) {
    const form = event.target;
    const message = form.getAttribute('data-confirm');
    if (message && form.dataset.confirmed !== '1') {
        event.preventDefault();
        window.mcConfirm(message, form).then(function (ok) {
            if (!ok) return;
            form.dataset.confirmed = '1';
            if (form.requestSubmit) form.requestSubmit(); else form.submit();
            setTimeout(function () { delete form.dataset.confirmed; }, 0);
        });
        return;
    }
    // Trava o botão (inclusive <button> sem type, que também envia) para não salvar duas vezes, e mostra que está carregando.
    const button = event.submitter || form.querySelector('button:not([type]), [type="submit"]');
    if (button && !form.hasAttribute('data-no-lock') && !event.defaultPrevented && form.target !== '_blank') {
        setTimeout(function () { button.disabled = true; button.classList.add('is-busy'); button.setAttribute('aria-busy', 'true'); }, 0);
    }
});

// Voltar pelo navegador (cache da página): solta os botões que ficaram travados.
window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return;
    document.querySelectorAll('.is-busy').forEach(function (b) { b.disabled = false; b.classList.remove('is-busy'); b.removeAttribute('aria-busy'); });
});

// Navegação mais rápida: ao passar o mouse (ou tocar) num link interno, o navegador já começa a baixar a página.
(function () {
    const done = new Set();
    const ok = function (a) {
        if (!a || !a.href || a.target || a.hasAttribute('download') || a.hasAttribute('data-no-prefetch')) return false;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin || url.hash && url.pathname === location.pathname) return false;
        return !/\/(logout|sair|exportar|notas|etiquetas\/imprimir|relatorios\/pdf|plataforma\/backup|recibo|whatsapp|auth)/.test(url.pathname);
    };
    const prefetch = function (event) {
        const a = event.target.closest && event.target.closest('a[href]');
        if (!ok(a) || done.has(a.href) || done.size > 40) return;
        if (navigator.connection && (navigator.connection.saveData || /2g/.test(navigator.connection.effectiveType || ''))) return;
        // Uma de cada vez: passar o mouse pelo menu inteiro não pode disparar dez páginas ao mesmo tempo no servidor.
        if (busy) return;
        busy = true;
        done.add(a.href);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = a.href;
        link.onload = link.onerror = function () { busy = false; };
        setTimeout(function () { busy = false; }, 4000);
        document.head.appendChild(link);
    };
    let timer;
    let busy = false;
    document.addEventListener('mouseover', function (event) { clearTimeout(timer); timer = setTimeout(function () { prefetch(event); }, 150); }, { passive: true });
    document.addEventListener('touchstart', prefetch, { passive: true });
})();

document.addEventListener('show.bs.modal', function (event) {
    const trigger = event.relatedTarget;
    const modal = event.target;
    if (!trigger) return;
    const form = modal.querySelector('form');
    if (form && trigger.dataset.action) {
        form.setAttribute('action', trigger.dataset.action);
    }
    modal.querySelectorAll('[data-fill]').forEach(function (el) {
        const key = el.getAttribute('data-fill');
        const value = trigger.dataset[key];
        if (value === undefined) return;
        if (el._flatpickr) {
            el._flatpickr.setDate(value, false);
        } else if (el.tagName === 'INPUT' || el.tagName === 'SELECT' || el.tagName === 'TEXTAREA') {
            el.value = value;
        } else {
            el.textContent = value;
        }
    });
});



window.brl = function (value) {
    return (Number(value) || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
};

window.parseMoney = function (value) {
    if (typeof value === 'number') return value;
    let v = String(value || '').replace(/[^\d,.-]/g, '');
    if (v.indexOf(',') !== -1) v = v.replace(/\./g, '').replace(',', '.');
    else if (/^-?\d{1,3}(\.\d{3})+$/.test(v)) v = v.replace(/\./g, '');
    const n = parseFloat(v);
    return isNaN(n) ? 0 : n;
};

(function () {
    var root = document.documentElement;
    var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    var apply = function (choice) {
        var dark = choice === 'dark' || (choice === 'auto' && media && media.matches);
        root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        root.setAttribute('data-theme-choice', choice);
        document.querySelectorAll('[data-theme-set]').forEach(function (button) {
            button.setAttribute('aria-pressed', button.dataset.themeSet === choice);
        });
    };
    var current = function () { return root.getAttribute('data-theme-choice') || 'light'; };
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-theme-set]');
        if (!button) return;
        event.preventDefault();
        event.stopPropagation();
        try { localStorage.setItem('mc-theme', button.dataset.themeSet); } catch (e) {}
        apply(button.dataset.themeSet);
    });
    if (media && media.addEventListener) {
        media.addEventListener('change', function () { if (current() === 'auto') apply('auto'); });
    }
    apply(current());
})();

/* Tabelas viram cartões no celular: cada célula recebe o nome da coluna. */
document.querySelectorAll('.panel table.table:not(.no-stack)').forEach(function (table) {
    var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) { return th.querySelector('.visually-hidden') ? '' : th.textContent.trim(); });
    if (!heads.length) return;
    var titleIndex = Array.prototype.findIndex.call(table.querySelectorAll('thead th'), function (th) { return th.hasAttribute('data-stack-title'); });
    if (titleIndex < 0) titleIndex = 0;
    table.classList.add('table-stack');
    table.querySelectorAll('tbody tr').forEach(function (tr) {
        var col = 0;
        Array.prototype.forEach.call(tr.children, function (td) {
            var span = parseInt(td.getAttribute('colspan') || '1', 10);
            if (span > 1) {
                td.classList.add('stack-empty');
            } else if (col === titleIndex) {
                td.classList.add('stack-title');
            } else if (!heads[col]) {
                td.classList.add('stack-actions');
            } else if (!td.hasAttribute('data-label')) {
                td.setAttribute('data-label', heads[col]);
            }
            col += span;
        });
    });
});

/* Atalhos de teclado (lista em #shortcuts-data, ajuda com "?") */
(function () {
    var data = {};
    try { data = JSON.parse((document.getElementById('shortcuts-data') || {}).textContent || '{}'); } catch (e) {}
    var pendingG = null;
    var typing = function () {
        var el = document.activeElement;
        if (!el) return false;
        return /INPUT|TEXTAREA|SELECT/.test(el.tagName) || el.isContentEditable;
    };
    var modalOpen = function () { return !!document.querySelector('.modal.show, .confirm-overlay, .mc-select-menu.is-open'); };
    var focusSearch = function () {
        var input = document.querySelector('.topbar-search input');
        if (input && input.offsetParent !== null) { input.focus(); input.select(); return true; }
        if (data.search) { window.location.href = data.search; return true; }
        return false;
    };
    var openHelp = function () {
        var el = document.getElementById('shortcutsModal');
        if (el && window.bootstrap) bootstrap.Modal.getOrCreateInstance(el).show();
    };
    var flashKey = function (label) {
        var tip = document.createElement('div');
        tip.className = 'shortcut-tip';
        tip.textContent = label;
        document.body.appendChild(tip);
        setTimeout(function () { tip.remove(); }, 1200);
    };

    document.addEventListener('keydown', function (event) {
        var key = event.key;

        if ((event.ctrlKey || event.metaKey) && !event.shiftKey && !event.altKey && key.toLowerCase() === 'k') {
            event.preventDefault();
            focusSearch();
            return;
        }

        if ((event.ctrlKey || event.metaKey) && !event.shiftKey && key.toLowerCase() === 'z' && !typing()) {
            var undoBtn = document.querySelector('.toast-undo-btn');
            if (undoBtn) { event.preventDefault(); undoBtn.click(); }
            return;
        }

        if (event.ctrlKey || event.metaKey || event.altKey || typing() || modalOpen()) return;

        if (key === '/') { if (focusSearch()) event.preventDefault(); return; }
        if (key === '?') { event.preventDefault(); openHelp(); return; }

        var lower = key.toLowerCase();

        if (pendingG) {
            clearTimeout(pendingG);
            pendingG = null;
            var target = (data.go || {})[lower];
            if (target) { event.preventDefault(); flashKey('G ' + key.toUpperCase()); window.location.href = target; }
            return;
        }

        if (lower === 'g' && data.go) {
            pendingG = setTimeout(function () { pendingG = null; }, 1200);
            return;
        }

        var action = (data.new || {})[lower];
        if (action && !event.shiftKey) { event.preventDefault(); flashKey(key.toUpperCase()); window.location.href = action; }
    });
})();

/* Copiar código */
document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-copy-button]');
    if (!button) return;
    var box = button.closest('[data-copy]');
    if (!box || !navigator.clipboard) return;
    navigator.clipboard.writeText(box.getAttribute('data-copy')).then(function () {
        box.classList.add('is-copied');
        setTimeout(function () { box.classList.remove('is-copied'); }, 1500);
    });
});

/* Calendário em português para os campos de data (no celular usa o calendário do aparelho) */
(function () {
    if (!window.flatpickr) return;
    if (flatpickr.l10ns && flatpickr.l10ns.pt) flatpickr.localize(flatpickr.l10ns.pt);

    var setup = function (input) {
        if (input._flatpickr || input.hasAttribute('data-native')) return;
        flatpickr(input, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            allowInput: true,
            monthSelectorType: 'static',
            static: !!input.closest('.dropdown-menu, .modal'),
            onReady: function (dates, str, instance) {
                if (instance.altInput) {
                    instance.altInput.classList.add('date-input');
                    instance.altInput.setAttribute('placeholder', 'dd/mm/aaaa');
                    instance.altInput.setAttribute('inputmode', 'numeric');
                }
                if (instance.mobileInput) instance.mobileInput.classList.add('date-input');
            },
            onChange: function () {
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    };

    var run = function (scope) {
        scope.querySelectorAll('input[type="date"]').forEach(function (input) {
            if (input.hasAttribute('x-model')) return;
            setup(input);
        });
    };
    run(document);

    document.addEventListener('alpine:initialized', function () {
        document.querySelectorAll('input[type="date"][x-model]').forEach(setup);
    });
    if (window.Alpine && window.Alpine.version) {
        document.querySelectorAll('input[type="date"][x-model]').forEach(setup);
    }
})();

/* ==========================================================================
   Listas de opção (select) com visual próprio.
   O <select> original continua no formulário (escondido) e recebe o valor
   escolhido, então formulários, validação e Alpine continuam funcionando.
   ========================================================================== */
(function () {
    var CHEVRON = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';
    var CHECK = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>';
    var SEARCH = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';
    var enhanced = new Set();
    var openInstance = null;
    var counter = 0;

    var splitLabel = function (option) {
        var text = (option.textContent || '').trim();
        var sub = option.getAttribute('data-sub');
        if (sub) return { title: text, sub: sub };
        var i = text.indexOf(' · ');
        return i > 0 ? { title: text.slice(0, i), sub: text.slice(i + 3) } : { title: text, sub: '' };
    };

    var normalize = function (s) {
        return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    };

    function McSelect(select) {
        var self = this;
        this.select = select;
        this.wrap = document.createElement('div');
        this.wrap.className = 'mc-select' + (select.classList.contains('form-select-sm') ? ' mc-select-sm' : '');
        this.trigger = document.createElement('button');
        this.trigger.type = 'button';
        this.trigger.className = 'mc-select-trigger';
        this.trigger.setAttribute('aria-haspopup', 'listbox');
        this.trigger.setAttribute('aria-expanded', 'false');
        if (select.id) {
            var label = document.querySelector('label[for="' + select.id + '"]');
            if (label) {
                label.addEventListener('click', function (e) { e.preventDefault(); self.trigger.focus(); });
                this.labelText = label.textContent.replace(/\s+/g, ' ').replace(/\s*\*\s*$/, '').trim();
            }
        }
        if (!this.labelText) this.labelText = select.getAttribute('aria-label') || '';
        this.uid = 'mc-select-' + (++counter);
        this.trigger.setAttribute('aria-controls', this.uid);
        this.trigger.innerHTML = '<span class="mc-select-value"></span><span class="mc-select-caret">' + CHEVRON + '</span>';
        this.menu = document.createElement('div');
        this.menu.className = 'mc-select-menu';

        select.parentNode.insertBefore(this.wrap, select);
        this.wrap.appendChild(select);
        this.wrap.appendChild(this.trigger);
        if (this.wrap.classList.contains('mc-select-sm')) this.menu.classList.add('mc-select-menu-sm');
        this.menu.addEventListener('mousedown', function (e) { if (e.target !== self.search) e.preventDefault(); });
        select.classList.add('mc-select-native');
        select.tabIndex = -1;

        this.trigger.addEventListener('click', function () { self.isOpen() ? self.close() : self.open(); });
        this.trigger.addEventListener('keydown', function (e) {
            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].indexOf(e.key) >= 0) { e.preventDefault(); self.open(); }
        });
        select.addEventListener('change', function () { self.refresh(); });
        select.addEventListener('invalid', function () { self.wrap.classList.add('is-invalid'); });
        new MutationObserver(function () { self.refresh(); }).observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'class'] });

        this.lastIndex = -2;
        this.refresh();
        enhanced.add(this);
    }

    McSelect.prototype.isOpen = function () { return this.wrap.classList.contains('is-open'); };

    McSelect.prototype.refresh = function () {
        var select = this.select;
        var option = select.options[select.selectedIndex];
        var value = this.trigger.querySelector('.mc-select-value');
        if (option) {
            var parts = splitLabel(option);
            value.innerHTML = '';
            var title = document.createElement('span');
            title.className = 'mc-select-title';
            title.textContent = parts.title;
            value.appendChild(title);
            if (parts.sub && !this.wrap.classList.contains('mc-select-sm')) {
                var sub = document.createElement('span');
                sub.className = 'mc-select-sub';
                sub.textContent = parts.sub;
                value.appendChild(sub);
            }
        } else {
            value.textContent = '';
        }
        // Leitor de tela: o nome do botão diz o campo e o que está escolhido ("Categoria: Vestidos").
        var chosen = option ? option.textContent.replace(/\s+/g, ' ').trim() : '';
        var name = [this.labelText, chosen].filter(Boolean).join(': ');
        if (select.required) name += ' (obrigatório)';
        if (select.classList.contains('is-invalid')) name += ' (com erro)';
        if (name) this.trigger.setAttribute('aria-label', name);
        this.wrap.classList.toggle('is-placeholder', !option || option.value === '');
        this.wrap.classList.toggle('is-disabled', select.disabled);
        this.wrap.classList.toggle('is-invalid', select.classList.contains('is-invalid'));
        if (select.getAttribute('aria-describedby')) this.trigger.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
        this.trigger.disabled = select.disabled;
        this.lastIndex = select.selectedIndex;
        this.lastCount = select.options.length;
    };

    McSelect.prototype.build = function () {
        var self = this;
        var select = this.select;
        var options = Array.prototype.slice.call(select.options);
        this.menu.innerHTML = '';
        this.items = [];

        if (options.length > 7) {
            var box = document.createElement('div');
            box.className = 'mc-select-search';
            box.innerHTML = SEARCH + '<input type="text" placeholder="Buscar..." autocomplete="off" spellcheck="false" role="combobox" aria-expanded="true" aria-autocomplete="list">';
            this.menu.appendChild(box);
            this.search = box.querySelector('input');
            this.search.setAttribute('aria-label', 'Buscar em ' + (this.labelText || 'opções'));
            this.search.setAttribute('aria-controls', this.uid);
            this.search.addEventListener('input', function () { self.filter(self.search.value); });
            this.search.addEventListener('keydown', function (e) { self.keys(e); });
        } else {
            this.search = null;
        }

        var list = document.createElement('div');
        list.className = 'mc-select-list';
        list.id = this.uid;
        list.setAttribute('role', 'listbox');
        if (this.labelText) list.setAttribute('aria-label', this.labelText);
        this.menu.appendChild(list);

        options.forEach(function (option, index) {
            if (option.hidden) return;
            var parts = splitLabel(option);
            var item = document.createElement('div');
            item.className = 'mc-select-option';
            item.setAttribute('role', 'option');
            item.id = self.uid + '-' + index;
            item.setAttribute('aria-selected', index === select.selectedIndex ? 'true' : 'false');
            if (index === select.selectedIndex) item.classList.add('is-selected');
            if (option.disabled) { item.classList.add('is-disabled'); item.setAttribute('aria-disabled', 'true'); }
            item.innerHTML = '<span class="mc-select-option-text"><span class="mc-select-option-title"></span>' + (parts.sub ? '<span class="mc-select-option-sub"></span>' : '') + '</span><span class="mc-select-check">' + CHECK + '</span>';
            item.querySelector('.mc-select-option-title').textContent = parts.title;
            if (parts.sub) item.querySelector('.mc-select-option-sub').textContent = parts.sub;
            item.dataset.index = index;
            item.dataset.search = normalize(option.textContent);
            item.addEventListener('mousedown', function (e) { e.preventDefault(); });
            item.addEventListener('click', function () { if (!option.disabled) self.choose(index); });
            item.addEventListener('mousemove', function () { self.highlight(self.items.indexOf(item)); });
            list.appendChild(item);
            self.items.push(item);
        });

        this.empty = document.createElement('div');
        this.empty.className = 'mc-select-empty';
        this.empty.setAttribute('role', 'status');
        this.empty.textContent = 'Nada encontrado';
        this.empty.hidden = true;
        this.menu.appendChild(this.empty);
        this.list = list;
    };

    McSelect.prototype.filter = function (term) {
        var t = normalize(term.trim());
        var first = -1;
        this.items.forEach(function (item, i) {
            var show = !t || item.dataset.search.indexOf(t) >= 0;
            item.hidden = !show;
            if (show && first < 0) first = i;
        });
        this.empty.hidden = first >= 0;
        this.highlight(first);
    };

    McSelect.prototype.visible = function () {
        return this.items.filter(function (item) { return !item.hidden && !item.classList.contains('is-disabled'); });
    };

    McSelect.prototype.highlight = function (i) {
        this.items.forEach(function (item) { item.classList.remove('is-active'); });
        this.active = i;
        var item = this.items[i];
        var focused = this.search || this.list;
        if (focused) { if (item) focused.setAttribute('aria-activedescendant', item.id); else focused.removeAttribute('aria-activedescendant'); }
        if (item) {
            item.classList.add('is-active');
            var list = this.list;
            if (item.offsetTop < list.scrollTop) list.scrollTop = item.offsetTop;
            else if (item.offsetTop + item.offsetHeight > list.scrollTop + list.clientHeight) list.scrollTop = item.offsetTop + item.offsetHeight - list.clientHeight;
        }
    };

    McSelect.prototype.keys = function (e) {
        var visible = this.visible();
        var pos = visible.indexOf(this.items[this.active]);
        if (e.key === 'ArrowDown') { e.preventDefault(); var n = visible[Math.min(visible.length - 1, pos + 1)]; if (n) this.highlight(this.items.indexOf(n)); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); var p = visible[Math.max(0, pos - 1)]; if (p) this.highlight(this.items.indexOf(p)); }
        else if (e.key === 'Home' && !this.search) { e.preventDefault(); if (visible[0]) this.highlight(this.items.indexOf(visible[0])); }
        else if (e.key === 'End' && !this.search) { e.preventDefault(); if (visible.length) this.highlight(this.items.indexOf(visible[visible.length - 1])); }
        else if (e.key === ' ' && !this.search) { e.preventDefault(); var sp = this.items[this.active]; if (sp && !sp.hidden) this.choose(Number(sp.dataset.index)); }
        else if (e.key.length === 1 && !this.search && !e.ctrlKey && !e.metaKey && !e.altKey) { this.typeahead(e.key); }
        else if (e.key === 'Enter') { e.preventDefault(); var cur = this.items[this.active]; if (cur && !cur.hidden) this.choose(Number(cur.dataset.index)); }
        else if (e.key === 'Escape') { e.preventDefault(); this.close(true); }
        else if (e.key === 'Tab') { this.close(); }
    };

    // Sem campo de busca (listas curtas): digitar a letra pula para a opção, como num select comum.
    McSelect.prototype.typeahead = function (ch) {
        var self = this;
        clearTimeout(this.typeTimer);
        this.typed = (this.typed || '') + normalize(ch);
        this.typeTimer = setTimeout(function () { self.typed = ''; }, 700);
        var hit = this.visible().filter(function (item) { return item.dataset.search.indexOf(self.typed) === 0; })[0];
        if (hit) this.highlight(this.items.indexOf(hit));
    };

    McSelect.prototype.open = function () {
        if (this.select.disabled) return;
        if (openInstance && openInstance !== this) openInstance.close();
        var self = this;
        this.build();
        this.wrap.classList.add('is-open');
        this.trigger.setAttribute('aria-expanded', 'true');
        openInstance = this;

        (this.select.closest('.modal') || document.body).appendChild(this.menu);
        this.menu.classList.add('is-open');
        this.place();

        var selected = this.items.findIndex(function (item) { return item.classList.contains('is-selected'); });
        this.highlight(selected >= 0 ? selected : 0);
        if (this.search) {
            setTimeout(function () { self.search.focus({ preventScroll: true }); }, 0);
        } else {
            this.list.tabIndex = 0;
            this.list.onkeydown = function (e) { self.keys(e); };
            setTimeout(function () { self.list.focus({ preventScroll: true }); }, 0);
        }
    };

    McSelect.prototype.place = function () {
        var rect = this.trigger.getBoundingClientRect();
        var menu = this.menu;
        var below = window.innerHeight - rect.bottom;
        var bar = document.querySelector('.tabbar');
        if (bar && bar.offsetParent !== null) below -= bar.offsetHeight;
        var width = Math.max(rect.width, 220);
        var left = Math.min(rect.left, window.innerWidth - width - 8);
        menu.style.width = width + 'px';
        menu.style.left = Math.max(8, left) + 'px';
        var height = menu.offsetHeight;
        var up = below < height + 12 && rect.top > below;
        menu.classList.toggle('is-up', up);
        menu.style.top = (up ? rect.top - height - 6 : rect.bottom + 6) + 'px';
    };

    McSelect.prototype.close = function (focus) {
        this.menu.classList.remove('is-open', 'is-up');
        this.wrap.classList.remove('is-open', 'drop-up');
        this.trigger.setAttribute('aria-expanded', 'false');
        if (openInstance === this) openInstance = null;
        if (focus) this.trigger.focus();
    };

    McSelect.prototype.choose = function (index) {
        var select = this.select;
        var changed = select.selectedIndex !== index;
        select.selectedIndex = index;
        this.wrap.classList.remove('is-invalid');
        if (changed) {
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        this.refresh();
        this.close(true);
    };

    var enhance = function (root) {
        (root.querySelectorAll ? root : document).querySelectorAll('select.form-select:not([multiple]):not([data-native]):not(.mc-select-native)').forEach(function (select) {
            if (select.closest('template')) return;
            new McSelect(select);
        });
    };

    enhance(document);

    document.addEventListener('alpine:initialized', function () { enhance(document); });

    new MutationObserver(function (mutations) {
        mutations.forEach(function (m) {
            m.addedNodes.forEach(function (node) {
                if (node.nodeType !== 1) return;
                if (node.matches && node.matches('select.form-select') && !node.classList.contains('mc-select-native')) enhance(node.parentNode);
                else if (node.querySelector && node.querySelector('select.form-select:not(.mc-select-native)')) enhance(node);
            });
        });
    }).observe(document.body, { childList: true, subtree: true });

    document.addEventListener('mousedown', function (e) {
        if (openInstance && !openInstance.wrap.contains(e.target) && !openInstance.menu.contains(e.target)) openInstance.close();
    });
    window.addEventListener('scroll', function (e) {
        if (openInstance && !openInstance.menu.contains(e.target)) openInstance.place();
    }, true);
    window.addEventListener('resize', function () { if (openInstance) openInstance.close(); });

    /* Valores trocados por código (ex.: Alpine) também atualizam o visual */
    setInterval(function () {
        enhanced.forEach(function (instance) {
            if (!instance.select.isConnected) { instance.menu.remove(); enhanced.delete(instance); if (openInstance === instance) openInstance = null; return; }
            if (instance.select.selectedIndex !== instance.lastIndex || instance.select.options.length !== instance.lastCount) instance.refresh();
        });
    }, 250);

    window.mcEnhanceSelects = enhance;
})();

/* Campos de dinheiro ganham o "R$" na frente */
(function () {
    var wrap = function (input) {
        if (input.closest('.input-group, .money-field, .range-field') || input.hasAttribute('data-no-prefix')) return;
        if ((input.getAttribute('placeholder') || '').indexOf('R$') >= 0) return;
        var box = document.createElement('div');
        box.className = 'money-field' + (input.classList.contains('form-control-sm') ? ' money-field-sm' : '');
        input.parentNode.insertBefore(box, input);
        box.appendChild(input);
        var prefix = document.createElement('span');
        prefix.className = 'money-prefix';
        prefix.textContent = 'R$';
        box.insertBefore(prefix, input);
    };
    var run = function (root) {
        (root.querySelectorAll ? root : document).querySelectorAll('input.form-control[inputmode="decimal"]').forEach(function (input) {
            if (!input.closest('template')) wrap(input);
        });
    };
    run(document);
    new MutationObserver(function (mutations) {
        mutations.forEach(function (m) {
            m.addedNodes.forEach(function (node) {
                if (node.nodeType === 1 && node.querySelector && node.querySelector('input[inputmode="decimal"]')) run(node);
            });
        });
    }).observe(document.body, { childList: true, subtree: true });
})();

/* Avisos de sucesso somem sozinhos */
document.querySelectorAll('.toast-note[data-autohide]').forEach(function (note) {
    setTimeout(function () { note.classList.add('is-leaving'); setTimeout(function () { note.remove(); }, 300); }, 5000);
});
document.addEventListener('click', function (e) {
    var close = e.target.closest('[data-toast-close]');
    if (close) close.closest('.toast-note').remove();
});

/* Máscaras de telefone e CPF/CNPJ */
(function () {
    var digits = function (v) { return (v || '').replace(/\D/g, ''); };
    var phone = function (v) {
        var d = digits(v).slice(0, 11);
        if (d.length <= 2) return d.length ? '(' + d : '';
        if (d.length <= 6) return '(' + d.slice(0, 2) + ') ' + d.slice(2);
        if (d.length <= 10) return '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6);
        return '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7);
    };
    var doc = function (v) {
        var d = digits(v).slice(0, 14);
        if (d.length <= 11) {
            return d.replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})\.(\d{3})(\d)/, '$1.$2.$3').replace(/(\d{3})\.(\d{3})\.(\d{3})(\d)/, '$1.$2.$3-$4');
        }
        return d.replace(/^(\d{2})(\d)/, '$1.$2').replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3').replace(/\.(\d{3})(\d)/, '.$1/$2').replace(/(\d{4})(\d)/, '$1-$2');
    };
    document.querySelectorAll('[data-mask]').forEach(function (input) {
        var fn = input.getAttribute('data-mask') === 'phone' ? phone : doc;
        if (input.value) input.value = fn(input.value);
        input.addEventListener('input', function () { input.value = fn(input.value); });
    });
})();

/* Área de envio de fotos mostra quantos arquivos foram escolhidos */
document.querySelectorAll('[data-dropzone]').forEach(function (input) {
    var zone = input.closest('.dropzone');
    var label = zone.querySelector('[data-dropzone-label]');
    var original = label.textContent;
    input.addEventListener('change', function () {
        var n = input.files.length;
        label.textContent = n ? (n === 1 ? input.files[0].name : n + ' fotos escolhidas') : original;
        zone.classList.toggle('has-files', n > 0);
    });
    ['dragenter', 'dragover'].forEach(function (t) { zone.addEventListener(t, function () { zone.classList.add('is-drag'); }); });
    ['dragleave', 'drop'].forEach(function (t) { zone.addEventListener(t, function () { zone.classList.remove('is-drag'); }); });
});

// Galeria de fotos do produto
document.querySelectorAll('[data-gallery]').forEach(function (gallery) {
    var items = gallery.querySelectorAll('[data-gallery-item]');
    var thumbs = gallery.querySelectorAll('[data-gallery-thumb]');
    thumbs.forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            var index = Number(thumb.dataset.galleryThumb);
            items.forEach(function (item, i) { item.hidden = i !== index; });
            thumbs.forEach(function (t) { t.classList.toggle('active', t === thumb); });
        });
    });
});

// Botão "Filtros" marca quando está aberto
document.querySelectorAll('.filter-toggle').forEach(function (btn) {
    var target = document.querySelector(btn.dataset.bsTarget);
    if (!target) return;
    target.addEventListener('shown.bs.collapse', function () { btn.classList.add('is-open'); });
    target.addEventListener('hidden.bs.collapse', function () { btn.classList.remove('is-open'); });
    if (target.classList.contains('show')) btn.classList.add('is-open');
});

/* Aviso com "Desfazer": some depois de 12 s; Ctrl+Z desfaz enquanto ele estiver na tela */
document.querySelectorAll('[data-undo-toast]').forEach(function (note) {
    var remove = function () { note.classList.add('is-leaving'); setTimeout(function () { note.remove(); }, 300); };
    var timer = setTimeout(remove, 12000);
    note.addEventListener('mouseenter', function () { clearTimeout(timer); note.classList.add('is-paused'); });
    note.addEventListener('mouseleave', function () { timer = setTimeout(remove, 4000); });
});

// "Hoje na sua loja": marcar como feito sem recarregar a página (sem JS, o formulário funciona igual).
(function () {
    const board = document.querySelector('[data-today]');
    if (!board) return;
    const token = document.querySelector('meta[name="csrf-token"]');
    const time = function () { return new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }); };
    const refresh = function () {
        const items = board.querySelectorAll('[data-today-item]');
        const done = board.querySelectorAll('[data-today-item].is-done').length;
        const sub = board.querySelector('[data-today-sub]');
        if (sub && items.length) sub.textContent = done === items.length ? 'Tudo feito por hoje.' : done + ' de ' + items.length + (items.length === 1 ? ' feita' : ' feitas');
        board.classList.toggle('is-clear', done === items.length);
    };
    const mark = function (item, isDone, label) {
        const btn = item.querySelector('.today-check');
        const form = item.querySelector('.today-check-form');
        item.classList.toggle('is-done', isDone);
        btn.setAttribute('aria-pressed', isDone ? 'true' : 'false');
        const title = item.querySelector('.today-item-title').textContent;
        btn.setAttribute('aria-label', (isDone ? 'Desmarcar: ' : 'Marcar como feito: ') + title);
        form.querySelector('[name="done"]').value = isDone ? '0' : '1';
        let chip = item.querySelector('.today-chip.is-done');
        const action = item.querySelector('a.today-chip');
        if (isDone) {
            if (!chip) { chip = document.createElement('span'); chip.className = 'today-chip is-done'; item.appendChild(chip); }
            chip.textContent = (label || 'Feito') + ' ' + time();
            if (action) action.hidden = true;
        } else {
            if (chip) chip.remove();
            if (action) action.hidden = false;
        }
        refresh();
    };
    board.addEventListener('submit', function (event) {
        const form = event.target.closest('.today-check-form');
        if (!form || !window.fetch) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        const item = form.closest('[data-today-item]');
        const willBeDone = form.querySelector('[name="done"]').value === '1';
        mark(item, willBeDone);
        fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' }, body: new FormData(form) })
            .then(function (r) { if (!r.ok) throw new Error(); })
            .catch(function () { mark(item, !willBeDone); });
    }, true);
    // Lembrete enviado pelo WhatsApp: já aparece como "Lembrado" (o sistema registra o envio).
    board.addEventListener('click', function (event) {
        const link = event.target.closest('[data-today-remind]');
        if (!link) return;
        const item = link.closest('[data-today-item]');
        setTimeout(function () { mark(item, true, 'Lembrado'); item.querySelector('.today-check').disabled = true; }, 300);
    });
})();

/* App instalável: service worker e botão "Instalar o app" quando o navegador oferece. */
(function () {
    if ('serviceWorker' in navigator && location.protocol !== 'file:') {
        window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js').catch(function () {}); });
    }
    var deferred = null;
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferred = e;
        document.querySelectorAll('[data-install-app]').forEach(function (el) { el.hidden = false; });
    });
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-install-app]');
        if (!btn || !deferred) return;
        deferred.prompt();
        deferred.userChoice.finally(function () { deferred = null; btn.hidden = true; });
    });
})();

/* Sem internet: a venda fica guardada neste aparelho e sobe sozinha quando a conexão volta. */
(function () {
    var KEY = 'mc-fila-vendas';
    var read = function () { try { return JSON.parse(localStorage.getItem(KEY) || '[]') || []; } catch (e) { return []; } };
    var write = function (list) { try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {} };
    var bar = null;
    var render = function () {
        var list = read();
        var offline = !navigator.onLine;
        if (!offline && !list.length) { if (bar) { bar.remove(); bar = null; } return; }
        if (!bar) { bar = document.createElement('div'); bar.className = 'offline-bar'; bar.setAttribute('role', 'status'); document.body.appendChild(bar); }
        bar.classList.toggle('is-offline', offline);
        bar.textContent = (offline ? 'Sem internet' : 'Enviando') + (list.length ? ' · ' + list.length + (list.length === 1 ? ' venda guardada' : ' vendas guardadas') : ' · as vendas ficam guardadas neste aparelho');
    };
    var syncing = false;
    var sync = function () {
        var list = read();
        if (syncing || !navigator.onLine || !list.length) { render(); return; }
        syncing = true;
        render();
        fetch('/sales/create', { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
            var m = html.match(/name="csrf-token" content="([^"]+)"/);
            if (!m) throw new Error('sem sessão');
            var token = m[1];
            return list.reduce(function (chain, item) {
                return chain.then(function (done) {
                    var body = new FormData();
                    item.fields.forEach(function (f) { body.append(f[0], f[1]); });
                    body.set('_token', token);
                    return fetch(item.action, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (res) {
                        var ok = res.ok && !/\/sales\/create/.test(res.url);
                        if (ok) done.push(item.id);
                        return done;
                    }).catch(function () { return done; });
                });
            }, Promise.resolve([]));
        }).then(function (done) {
            write(read().filter(function (i) { return done.indexOf(i.id) === -1; }));
            if (done.length) {
                var t = document.createElement('div');
                t.className = 'offline-bar is-done'; t.setAttribute('role', 'status');
                t.textContent = done.length + (done.length === 1 ? ' venda guardada foi enviada.' : ' vendas guardadas foram enviadas.');
                document.body.appendChild(t);
                setTimeout(function () { t.remove(); }, 4000);
            }
        }).catch(function () {}).finally(function () { syncing = false; render(); });
    };

    document.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-offline-queue]');
        if (!form || navigator.onLine) return;
        e.preventDefault();
        var fields = [];
        new FormData(form).forEach(function (v, k) { if (k !== '_token' && typeof v === 'string') fields.push([k, v]); });
        var list = read();
        list.push({ id: Date.now(), action: form.action, fields: fields, label: form.getAttribute('data-offline-queue'), at: new Date().toISOString() });
        write(list);
        alert('Sem internet: a venda ficou guardada neste aparelho e será enviada quando a conexão voltar.');
        window.location.reload();
    }, true);

    window.addEventListener('online', sync);
    window.addEventListener('offline', render);
    document.addEventListener('DOMContentLoaded', sync);
})();

/* Atalhos F2 a F9 escolhidos pela pessoa (guardados neste aparelho). */
(function () {
    var KEY = 'mc-atalhos-f';
    var data = {};
    try { data = JSON.parse((document.getElementById('shortcuts-data') || {}).textContent || '{}'); } catch (e) {}
    var pages = data.pages || {};
    var defaults = { F2: 'nova_venda', F4: 'buscar', F8: 'etiquetas' };
    var load = function () { try { return Object.assign({}, defaults, JSON.parse(localStorage.getItem(KEY) || '{}')); } catch (e) { return defaults; } };
    document.addEventListener('keydown', function (e) {
        if (!/^F[2-9]$/.test(e.key) || e.ctrlKey || e.altKey || e.metaKey) return;
        var target = load()[e.key];
        if (!target || !pages[target]) return;
        e.preventDefault();
        window.location.href = pages[target].url;
    });
    document.addEventListener('DOMContentLoaded', function () {
        var box = document.querySelector('[data-fkeys]');
        if (!box) return;
        var map = load();
        box.querySelectorAll('select[data-fkey]').forEach(function (sel) {
            sel.value = map[sel.getAttribute('data-fkey')] || '';
            sel.addEventListener('change', function () {
                var current = load();
                current[sel.getAttribute('data-fkey')] = sel.value;
                try { localStorage.setItem(KEY, JSON.stringify(current)); } catch (e) {}
            });
        });
    });
})();
