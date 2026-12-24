(function () {
    var root = document.documentElement;
    var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    var apply = function (choice) {
        var dark = choice === 'dark' || (choice === 'auto' && media && media.matches);
        root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        root.setAttribute('data-theme-choice', choice);
        document.querySelectorAll('[data-theme-set]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.themeSet === choice); });
    };
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-theme-set]');
        if (!b) return;
        try { localStorage.setItem('mc-theme', b.dataset.themeSet); } catch (err) {}
        apply(b.dataset.themeSet);
    });
    if (media && media.addEventListener) media.addEventListener('change', function () { if (root.getAttribute('data-theme-choice') === 'auto') apply('auto'); });
    apply(root.getAttribute('data-theme-choice') || 'light');

    var header = document.querySelector('.site-header');
    var onScroll = function () { if (header) header.classList.toggle('is-scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    var menuBtn = document.querySelector('[data-site-menu]');
    var nav = document.getElementById('site-nav');
    if (menuBtn && nav) {
        var setOpen = function (open) {
            nav.classList.toggle('is-open', open);
            document.body.classList.toggle('site-menu-open', open);
            menuBtn.setAttribute('aria-expanded', open);
            menuBtn.setAttribute('aria-label', open ? 'Fechar menu' : 'Abrir menu');
        };
        menuBtn.addEventListener('click', function () { setOpen(!nav.classList.contains('is-open')); });
        nav.addEventListener('click', function (e) { if (e.target.closest('a')) setOpen(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
    }

    var toc = document.querySelectorAll('.legal-toc a[href^="#"]');
    if (toc.length && 'IntersectionObserver' in window) {
        var links = {};
        toc.forEach(function (a) { links[a.getAttribute('href').slice(1)] = a; });
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                toc.forEach(function (a) { a.classList.remove('active'); });
                var link = links[entry.target.id];
                if (link) link.classList.add('active');
            });
        }, { rootMargin: '-80px 0px -70% 0px' });
        Object.keys(links).forEach(function (id) { var el = document.getElementById(id); if (el) observer.observe(el); });
    }

    var reveal = document.querySelectorAll('[data-reveal]');
    if (reveal.length && 'IntersectionObserver' in window && !(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) {
        root.classList.add('reveal-ready');
        var ro = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) { if (entry.isIntersecting) { entry.target.classList.add('is-visible'); ro.unobserve(entry.target); } });
        }, { rootMargin: '0px 0px -8% 0px' });
        reveal.forEach(function (el) { ro.observe(el); });
    }

    // Abertura animada do login: marca que a pessoa saiu do site para Entrar/Criar conta
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[href]');
        if (!a || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank') return;
        var path = '';
        try { path = new URL(a.href, location.href).pathname; } catch (err) { return; }
        if (path === '/login' || path === '/criar-conta') { try { sessionStorage.setItem('mc-intro', '1'); } catch (err) {} }
    });

    var tabs = document.querySelectorAll('.showcase-tab');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var shot = tab.dataset.shot;
            tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); t.setAttribute('aria-selected', t === tab); });
            document.querySelectorAll('.showcase-shot').forEach(function (p) { p.classList.toggle('is-active', p.dataset.shot === shot); });
            var url = document.querySelector('.showcase-window .mock-url');
            if (url) url.textContent = 'meucash · ' + tab.querySelector('b').textContent.toLowerCase();
        });
    });
})();
