document.addEventListener('DOMContentLoaded', () => {
    const mapFrame = document.querySelector('[data-map-src]');
    const mapButton = document.querySelector('[data-load-map]');
    const loadMap = () => { if (!mapFrame || mapFrame.src) return; mapFrame.src = mapFrame.dataset.mapSrc; mapFrame.hidden = false; if (mapButton) mapButton.hidden = true; };
    mapButton?.addEventListener('click', loadMap);
    if (mapFrame && 'IntersectionObserver' in window) {
        const mapObserver = new IntersectionObserver(entries => { if (entries.some(entry => entry.isIntersecting)) { loadMap(); mapObserver.disconnect(); } }, {rootMargin: '200px'});
        mapObserver.observe(mapFrame.parentElement);
    }
    document.querySelectorAll('[data-counter]').forEach(field => {
        const counter = document.getElementById(field.dataset.counter);
        const update = () => { counter.textContent = field.value.length + '/' + field.maxLength; };
        field.addEventListener('input', update);
        update();
    });
    const menu = document.querySelector('#navigation');
    const toggle = document.querySelector('.menu-toggle');
    // Beberapa submenu (Produk, Paket Promo): satu terbuka pada satu waktu.
    const subToggles = [...document.querySelectorAll('.submenu-toggle')];
    const subMenuOf = t => document.getElementById(t.getAttribute('aria-controls'));
    let subToggle = null, subMenu = null;
    const closeSub = () => { subToggles.forEach(t => { const m = subMenuOf(t); if (m) m.hidden = true; t.setAttribute('aria-expanded', 'false'); }); };
    const closeNav = () => { menu?.classList.remove('is-open'); toggle?.setAttribute('aria-expanded', 'false'); toggle?.setAttribute('aria-label', 'Buka menu navigasi'); closeSub(); };
    toggle?.addEventListener('click', () => { const open = menu.classList.toggle('is-open'); toggle.setAttribute('aria-expanded', String(open)); toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi'); });
    subToggles.forEach(t => t.addEventListener('click', () => {
        const m = subMenuOf(t); if (!m) return;
        const open = m.hidden;
        closeSub();
        m.hidden = !open; t.setAttribute('aria-expanded', String(open));
        subToggle = open ? t : null; subMenu = open ? m : null;
    }));
    document.addEventListener('click', e => { if (!e.target.closest('.nav-product')) closeSub(); if (!e.target.closest('.header-inner')) closeNav(); });
    const navLinks = document.querySelectorAll('#navigation .nav-link');
    const initialActive = document.querySelector('#navigation .nav-link.active');
    const setActive = link => navLinks.forEach(l => l.classList.toggle('active', l === link));
    navLinks.forEach(link => link.addEventListener('click', e => { if (e.button === 0 && !e.ctrlKey && !e.metaKey && !e.shiftKey && link.href) setActive(link); }));
    window.addEventListener('pageshow', e => { if (e.persisted) setActive(initialActive); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { if (subMenu && !subMenu.hidden) { const t = subToggle; closeSub(); subToggle = subMenu = null; t?.focus(); } else if (menu?.classList.contains('is-open')) {closeNav();toggle?.focus();} } });
    const dialog = document.querySelector('#mobile-preview');
    let dialogTrigger;
    document.querySelectorAll('[data-demo-open]').forEach(button => button.addEventListener('click', () => {
        dialogTrigger = button;
        dialog.querySelector('#preview-title').textContent = button.dataset.title;
        const url = new URL(button.dataset.url, window.location.origin);
        if (!['https:', 'http:'].includes(url.protocol)) return;
        dialog.querySelector('.preview-link').href = url.href;
        dialog.querySelector('.preview-rt').hidden = button.dataset.product !== 'rt-rw';
        dialog.querySelector('.preview-tpu').hidden = button.dataset.product !== 'tpu';
        dialog.showModal();
    }));
    dialog?.querySelector('.dialog-close')?.addEventListener('click', () => dialog.close());
    dialog?.addEventListener('click', e => { if (e.target === dialog) { const r = dialog.getBoundingClientRect(); if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) dialog.close(); } });
    dialog?.addEventListener('close', () => dialogTrigger?.focus());
    let toastTimer;
    const notify = message => { const toast = document.querySelector('.toast'); if (!toast) return; toast.textContent = message; toast.classList.add('show'); clearTimeout(toastTimer); toastTimer = setTimeout(() => toast.classList.remove('show'), 3500); };
    document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => { try { await navigator.clipboard.writeText(button.dataset.copy); notify('Alamat demo berhasil disalin.'); } catch { notify('Tidak dapat menyalin otomatis. Salin alamat dari tautan demo.'); } }));
    document.querySelectorAll('form').forEach(form => form.addEventListener('submit', () => { if (form.checkValidity()) { const submit = form.querySelector('[type="submit"]'); if (submit) { submit.disabled = true; submit.setAttribute('aria-busy', 'true'); submit.textContent = 'Mengirim pesan…'; } } }));
    window.addEventListener('pageshow', () => document.querySelectorAll('[aria-busy="true"]').forEach(button => { button.disabled = false; button.removeAttribute('aria-busy'); button.textContent = 'Kirim Pesan →'; }));
    document.querySelector('#form-result')?.focus({preventScroll:false});
    // Accordion FAQ: satu panel terbuka agar minim scrolling; tanpa reload/ubah URL.
    document.querySelectorAll('[data-faq]').forEach(section => {
        const triggers = [...section.querySelectorAll('.contact-faq-trigger')];
        const setOpen = (t, open) => { t.setAttribute('aria-expanded', String(open)); const p = document.getElementById(t.getAttribute('aria-controls')); if (p) p.hidden = !open; };
        triggers.forEach(t => t.addEventListener('click', () => {
            const open = t.getAttribute('aria-expanded') !== 'true';
            triggers.forEach(other => setOpen(other, false));
            setOpen(t, open);
        }));
    });
    document.querySelectorAll('[data-product-tab]').forEach(tab => tab.addEventListener('click', () => {
        const slug = tab.dataset.productTab;
        document.querySelectorAll('.product-tab').forEach(t => t.classList.toggle('active', t === tab));
        document.querySelectorAll('.product-grid-single .product-card').forEach(card => card.classList.toggle('product-hidden', card.dataset.product !== slug));
    }));
    document.querySelectorAll('[data-demo-carousel]').forEach(carousel => {
        const viewport = carousel.querySelector('[data-demo-viewport]');
        const cards = [...carousel.querySelectorAll('[data-demo-card]')];
        const previous = carousel.querySelector('[data-demo-prev]');
        const next = carousel.querySelector('[data-demo-next]');
        const status = carousel.querySelector('[data-demo-status]');
        const dots = carousel.querySelector('[data-demo-dots]');
        let page = 0, pages = 1, perView = 2, frame, resizeTimer;
        const startIndex = index => index === pages - 1 ? Math.max(0, cards.length - perView) : Math.min(index * perView, cards.length - 1);
        const update = () => {
            if(previous) previous.disabled = page === 0;
            if(next) next.disabled = page >= pages - 1;
            if(status) {
                const first = startIndex(page) + 1;
                status.textContent = first + '–' + Math.min(first + perView - 1, cards.length) + ' dari ' + cards.length;
            }
            dots?.querySelectorAll('button').forEach((dot, index) => dot.setAttribute('aria-current', String(index === page)));
        };
        const go = (target, smooth = true) => {
            page = Math.max(0, Math.min(target, pages - 1));
            const card = cards[startIndex(page)];
            const origin = cards[0]?.offsetLeft || 0;
            viewport.scrollTo({left: card ? card.offsetLeft - origin : 0, behavior: smooth ? 'smooth' : 'auto'});
            update();
        };
        const setup = () => {
            perView = matchMedia('(max-width: 900px)').matches ? 1 : 2;
            pages = Math.max(1, Math.ceil(cards.length / perView));
            page = Math.min(page, pages - 1);
            carousel.classList.toggle('is-static', pages === 1);
            if(dots) {
                dots.replaceChildren(...Array.from({length: pages}, (_, index) => {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'demo-carousel-dot';
                    dot.setAttribute('aria-label', 'Tampilkan halaman produk ' + (index + 1));
                    dot.addEventListener('click', () => go(index));
                    return dot;
                }));
            }
            go(page, false);
        };
        previous?.addEventListener('click', () => go(page - 1));
        next?.addEventListener('click', () => go(page + 1));
        viewport?.addEventListener('scroll', () => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const origin = cards[0]?.offsetLeft || 0;
                const starts = Array.from({length: pages}, (_, index) => (cards[startIndex(index)]?.offsetLeft || origin) - origin);
                page = starts.reduce((best, left, index) => Math.abs(left - viewport.scrollLeft) < Math.abs(starts[best] - viewport.scrollLeft) ? index : best, 0);
                update();
            });
        }, {passive:true});
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(setup, 120);
        });
        setup();
    });
    document.querySelectorAll('[data-home-carousel]').forEach(carousel => {
        const viewport = carousel.querySelector('[data-home-viewport]');
        const cards = [...carousel.querySelectorAll('[data-home-card]')];
        const previous = carousel.querySelector('[data-home-prev]');
        const next = carousel.querySelector('[data-home-next]');
        const status = carousel.querySelector('[data-home-status]');
        const dots = carousel.querySelector('[data-home-dots]');
        let page = 0, pages = 1, perView = 4, frame, resizeTimer;
        const startIndex = index => index === pages - 1 ? Math.max(0, cards.length - perView) : Math.min(index * perView, cards.length - 1);
        const update = () => {
            if(previous) previous.disabled = page === 0;
            if(next) next.disabled = page >= pages - 1;
            if(status) {
                const first = startIndex(page) + 1;
                status.textContent = first + '–' + Math.min(first + perView - 1, cards.length) + ' dari ' + cards.length;
            }
            dots?.querySelectorAll('button').forEach((dot, index) => dot.setAttribute('aria-current', String(index === page)));
        };
        const go = (target, smooth = true) => {
            page = Math.max(0, Math.min(target, pages - 1));
            const card = cards[startIndex(page)];
            const origin = cards[0]?.offsetLeft || 0;
            viewport.scrollTo({left: card ? card.offsetLeft - origin : 0, behavior: smooth ? 'smooth' : 'auto'});
            update();
        };
        const setup = () => {
            perView = matchMedia('(max-width: 560px)').matches ? 1 : (matchMedia('(max-width: 1100px)').matches ? 2 : 4);
            pages = Math.max(1, Math.ceil(cards.length / perView));
            page = Math.min(page, pages - 1);
            carousel.classList.toggle('is-static', pages === 1);
            if(dots) {
                dots.replaceChildren(...Array.from({length: pages}, (_, index) => {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'home-solution-dot';
                    dot.setAttribute('aria-label', 'Tampilkan halaman solusi ' + (index + 1));
                    dot.addEventListener('click', () => go(index));
                    return dot;
                }));
            }
            go(page, false);
        };
        previous?.addEventListener('click', () => go(page - 1));
        next?.addEventListener('click', () => go(page + 1));
        viewport?.addEventListener('scroll', () => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const origin = cards[0]?.offsetLeft || 0;
                const starts = Array.from({length: pages}, (_, index) => (cards[startIndex(index)]?.offsetLeft || origin) - origin);
                page = starts.reduce((best, left, index) => Math.abs(left - viewport.scrollLeft) < Math.abs(starts[best] - viewport.scrollLeft) ? index : best, 0);
                update();
            });
        }, {passive:true});
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(setup, 120);
        });
        setup();
    });
});
