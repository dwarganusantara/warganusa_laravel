/* Video Demo Produk: carousel ringan (CSS scroll-snap) + modal pemutar.
 * Dipakai di Beranda dan pratinjau Admin > Video Demo. Player baru dibuat saat modal dibuka
 * dan dilepas saat ditutup, jadi tidak ada video/iframe yang dimuat di awal. */
(function () {
    'use strict';
    var dialog, body, titleEl, productEl, actions, opener = null;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; return n; }
    function safeHttps(url) { return /^https:\/\/[^\s"'<>]+$/i.test(url || '') ? url : ''; }

    function build() {
        dialog = el('dialog', 'vd-modal');
        dialog.setAttribute('aria-labelledby', 'vd-modal-title');
        var box = el('div', 'vd-modal-box');
        var head = el('div', 'vd-modal-head');
        var copy = el('div');
        productEl = el('span', 'vd-modal-product');
        titleEl = el('h2', 'vd-modal-title'); titleEl.id = 'vd-modal-title';
        copy.appendChild(productEl); copy.appendChild(titleEl);
        var close = el('button', 'vd-modal-close'); close.type = 'button'; close.setAttribute('aria-label', 'Tutup video');
        close.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';
        close.addEventListener('click', function () { dialog.close(); });
        head.appendChild(copy); head.appendChild(close);
        body = el('div', 'vd-modal-player');
        actions = el('div', 'vd-modal-actions');
        box.appendChild(head); box.appendChild(body); box.appendChild(actions);
        dialog.appendChild(box);
        // Klik di luar kotak (backdrop) menutup modal.
        dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });
        // Escape ditangani <dialog>; saat ditutup player dihentikan & dilepas, fokus kembali ke kartu asal.
        dialog.addEventListener('close', function () {
            var v = body.querySelector('video'); if (v) { try { v.pause(); v.removeAttribute('src'); v.load(); } catch (e) {} }
            body.innerHTML = ''; actions.innerHTML = '';
            document.documentElement.classList.remove('vd-lock');
            if (opener && document.contains(opener)) opener.focus();
            opener = null;
        });
        document.body.appendChild(dialog);
    }

    function failure(data) {
        body.innerHTML = '';
        var msg = el('div', 'vd-modal-error');
        msg.appendChild(el('b', '', 'Maaf, video belum bisa diputar.'));
        msg.appendChild(el('span', '', 'Periksa koneksi Anda lalu coba lagi.'));
        var alt = data.youtube ? 'https://www.youtube.com/watch?v=' + data.youtube : '';
        if (alt) { var a = el('a', '', 'Buka di YouTube'); a.href = alt; a.target = '_blank'; a.rel = 'noopener'; msg.appendChild(a); }
        body.appendChild(msg);
    }

    function open(data, from) {
        if (!dialog) build();
        if (typeof dialog.showModal !== 'function') { // Browser lama: buka sumbernya langsung.
            var direct = data.youtube ? 'https://www.youtube.com/watch?v=' + data.youtube : data.src;
            if (direct) window.open(direct, '_blank', 'noopener');
            return;
        }
        opener = from || null;
        titleEl.textContent = data.title || 'Video demo';
        productEl.textContent = data.product || '';
        productEl.hidden = !data.product;
        body.innerHTML = '';
        if (data.youtube && /^[A-Za-z0-9_-]{11}$/.test(data.youtube)) {
            var f = document.createElement('iframe');
            f.src = 'https://www.youtube-nocookie.com/embed/' + data.youtube + '?autoplay=1&rel=0&playsinline=1&modestbranding=1';
            f.title = 'Video: ' + (data.title || 'demo produk');
            f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            f.allowFullscreen = true;
            f.referrerPolicy = 'strict-origin-when-cross-origin';
            body.appendChild(f);
        } else if (data.src) {
            var v = document.createElement('video');
            v.controls = true; v.playsInline = true; v.setAttribute('playsinline', ''); v.preload = 'metadata';
            if (data.poster) v.poster = data.poster;
            v.addEventListener('error', function () { failure(data); });
            v.src = data.src;
            body.appendChild(v);
            var p = v.play(); if (p && p.catch) p.catch(function () {}); // Diizinkan karena dipicu klik pengguna.
        } else { failure(data); }
        actions.innerHTML = '';
        var demo = safeHttps(data.demo);
        if (demo) { var a = el('a', 'vd-btn vd-btn-primary', 'Coba Aplikasi'); a.href = demo; a.target = '_blank'; a.rel = 'noopener'; actions.appendChild(a); }
        var consult = safeHttps(data.consult);
        if (consult) {
            var c = el('a', 'vd-btn vd-btn-gold', 'Konsultasi Produk');
            c.href = consult + (consult.indexOf('?') === -1 ? '?' : '&') + 'text=' + encodeURIComponent('Halo, saya ingin konsultasi tentang ' + (data.product || 'produk Digital Warga Nusantara') + '.');
            c.target = '_blank'; c.rel = 'noopener'; actions.appendChild(c);
        }
        actions.hidden = !actions.children.length;
        document.documentElement.classList.add('vd-lock');
        dialog.showModal();
        dialog.querySelector('.vd-modal-close').focus();
    }

    function fromButton(btn) {
        var root = btn.closest('[data-consult]');
        return { title: btn.dataset.title, product: btn.dataset.product, src: btn.dataset.src, youtube: btn.dataset.youtube,
            poster: btn.dataset.poster, demo: btn.dataset.demo, consult: root ? root.dataset.consult : '' };
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('[data-video-open]');
        if (!btn || btn.disabled) return;
        e.preventDefault();
        open(fromButton(btn), btn);
    });

    // Carousel: panah hanya muncul bila ada yang bisa digeser; progress kecil di bawah.
    [].forEach.call(document.querySelectorAll('[data-video-carousel]'), function (root) {
        var track = root.querySelector('[data-track]');
        var prev = root.querySelector('.hv-prev'), next = root.querySelector('.hv-next');
        var bar = root.querySelector('[data-progress]'), empty = root.querySelector('[data-empty]');
        var cards = [].slice.call(track.children);
        function update() {
            var max = track.scrollWidth - track.clientWidth;
            var scrollable = max > 4;
            prev.hidden = !scrollable || track.scrollLeft <= 4;
            next.hidden = !scrollable || track.scrollLeft >= max - 4;
            bar.parentNode.hidden = !scrollable;
            bar.style.width = (scrollable ? Math.min(100, (track.scrollLeft + track.clientWidth) / track.scrollWidth * 100) : 100) + '%';
        }
        function step(dir) {
            var card = cards.filter(function (c) { return !c.hidden; })[0];
            var w = card ? card.getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || 0) : track.clientWidth;
            var per = Math.max(1, Math.floor(track.clientWidth / w));
            track.scrollBy({ left: dir * w * per, behavior: reduce ? 'auto' : 'smooth' });
        }
        prev.addEventListener('click', function () { step(-1); });
        next.addEventListener('click', function () { step(1); });
        track.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
        track.addEventListener('keydown', function (e) {
            if (e.target !== track) return;
            if (e.key === 'ArrowRight') { e.preventDefault(); step(1); }
            if (e.key === 'ArrowLeft') { e.preventDefault(); step(-1); }
        });
        window.addEventListener('resize', update);
        [].forEach.call(root.querySelectorAll('[data-filter]'), function (b, _, all) {
            b.addEventListener('click', function () {
                var key = b.dataset.filter, shown = 0;
                [].forEach.call(root.querySelectorAll('[data-filter]'), function (o) { o.setAttribute('aria-pressed', String(o === b)); });
                cards.forEach(function (c) { var ok = !key || c.dataset.category === key; c.hidden = !ok; if (ok) shown++; });
                empty.hidden = shown > 0;
                track.scrollLeft = 0;
                update();
            });
        });
        update();
    });

    window.DWNVideoDemo = { open: function (data, from) { var d = data || {}; if (!d.consult) { var r = document.querySelector('[data-consult]'); d.consult = r ? r.dataset.consult : ''; } open(d, from); } };
})();
