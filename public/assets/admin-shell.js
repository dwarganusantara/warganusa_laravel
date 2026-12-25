// Perilaku shell admin, diadaptasi dari admin-shell, admin-sidebar-menu, admin-modern, dan admin-profile-menu TPU.
(function () {
    'use strict';
    var body = document.body;
    var collapse = document.querySelector('.sidebar-collapse');
    var mobileToggle = document.querySelector('.mobile-menu-toggle');
    var mobileClose = document.querySelector('.sidebar-close');
    var backdrop = document.querySelector('.sidebar-backdrop');
    var storageKey = 'nusantara-admin-sidebar-collapsed';
    var desktop = window.matchMedia('(min-width: 768px)');

    function stored() { try { return localStorage.getItem(storageKey) === '1'; } catch (e) { return false; } }
    function setCollapsed(collapsed) {
        body.classList.toggle('sidebar-is-collapsed', collapsed);
        if (collapse) {
            collapse.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            collapse.setAttribute('aria-label', collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar');
        }
    }
    function setMobile(open) {
        body.classList.toggle('sidebar-mobile-open', open);
        if (mobileToggle) mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (backdrop) backdrop.hidden = !open;
        if (open && mobileClose) mobileClose.focus();
    }
    // Mode ciut hanya berlaku di desktop; drawer mobile selalu menampilkan label lengkap.
    function syncViewport() {
        setCollapsed(!!collapse && desktop.matches && stored());
        if (desktop.matches) setMobile(false);
    }
    syncViewport();
    if (desktop.addEventListener) desktop.addEventListener('change', syncViewport);
    if (collapse) collapse.addEventListener('click', function () {
        var next = !body.classList.contains('sidebar-is-collapsed');
        setCollapsed(next);
        try { localStorage.setItem(storageKey, next ? '1' : '0'); } catch (e) {}
    });
    if (mobileToggle) mobileToggle.addEventListener('click', function () { setMobile(!body.classList.contains('sidebar-mobile-open')); });
    if (mobileClose) mobileClose.addEventListener('click', function () { setMobile(false); if (mobileToggle) mobileToggle.focus(); });
    if (backdrop) backdrop.addEventListener('click', function () { setMobile(false); });
    document.querySelectorAll('.admin-sidebar a').forEach(function (link) {
        link.addEventListener('click', function () { if (!desktop.matches) setMobile(false); });
    });

    var groups = Array.prototype.slice.call(document.querySelectorAll('.admin-sidebar .side-menu-group'));
    groups.forEach(function (group) {
        group.addEventListener('toggle', function () {
            if (!group.open) return;
            groups.forEach(function (other) { if (other !== group) other.open = false; });
        });
    });

    // "Pengaturan Kata Sandi" ada di halaman Pengguna (#ubah-password): menu aktif mengikuti hash.
    var passwordLink = document.querySelector('.side-menu-items a[href$="#ubah-password"]');
    var usersLink = passwordLink && passwordLink.parentNode.querySelector('a[href$="/admin/pengguna"]');
    function syncHashMenu() {
        if (!usersLink || !usersLink.classList.contains('active') && !passwordLink.classList.contains('active')) return;
        var onPassword = location.hash === '#ubah-password';
        [[passwordLink, onPassword], [usersLink, !onPassword]].forEach(function (pair) {
            pair[0].classList.toggle('active', pair[1]);
            if (pair[1]) pair[0].setAttribute('aria-current', 'page'); else pair[0].removeAttribute('aria-current');
        });
    }
    syncHashMenu();
    window.addEventListener('hashchange', syncHashMenu);

    // Pencarian bar atas: bila teks cocok dengan nama menu sidebar, buka menu itu; selain itu cari di Pesan Masuk.
    var menuSearch = document.querySelector('[data-menu-search]');
    if (menuSearch) menuSearch.form.addEventListener('submit', function (event) {
        var q = menuSearch.value.trim().toLowerCase();
        if (!q) return;
        var links = Array.prototype.slice.call(document.querySelectorAll('.admin-sidebar .nsb-nav a'));
        var menus = links.map(function (link) {
            var label = link.querySelector('.nsb-label');
            return {link: link, names: [(label || link).textContent.trim().toLowerCase(), link.title.trim().toLowerCase()]};
        });
        var hit = menus.find(function (menu) { return menu.names.indexOf(q) !== -1; })
            || menus.find(function (menu) { return menu.names.some(function (name) { return name.indexOf(q) === 0; }); });
        if (hit) { event.preventDefault(); location.href = hit.link.href; }
    });

    var menu = document.querySelector('.admin-profile-menu');
    document.addEventListener('click', function (event) {
        if (menu && menu.open && !menu.contains(event.target)) menu.removeAttribute('open');
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            if (body.classList.contains('sidebar-mobile-open')) { setMobile(false); if (mobileToggle) mobileToggle.focus(); }
            if (menu && menu.open) { menu.removeAttribute('open'); menu.querySelector('summary').focus(); }
        }
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            var search = document.querySelector('.admin-search input');
            if (search) { event.preventDefault(); search.focus(); search.select(); }
        }
    });

    // Editor daftar: textarea "kolom | kolom" per baris ditampilkan sebagai baris input
    // yang bisa ditambah, dihapus, dan diurutkan. Textarea tetap yang dikirim ke server.
    function listEditor(textarea) {
        var columns = textarea.getAttribute('data-list-editor').split('|');
        var hints = (textarea.getAttribute('data-list-placeholders') || '').split('|');
        var itemName = textarea.getAttribute('data-list-item') || 'baris';
        var editor = document.createElement('div');
        var rows = document.createElement('div');
        var add = document.createElement('button');
        editor.className = 'list-editor list-editor-cols-' + columns.length;
        editor.style.setProperty('--list-cols', columns.length);
        rows.className = 'list-editor-rows';
        if (columns.length > 1) {
            var head = document.createElement('div');
            head.className = 'list-editor-row list-editor-head';
            head.setAttribute('aria-hidden', 'true');
            head.innerHTML = '<span></span>' + columns.map(function (c) { return '<span>' + c.replace(/</g, '&lt;') + '</span>'; }).join('') + '<span></span>';
            editor.appendChild(head);
        }
        editor.appendChild(rows);
        add.type = 'button';
        add.className = 'list-editor-add';
        add.textContent = '+ Tambah ' + itemName;
        editor.appendChild(add);

        function clean(value) { return value.replace(/[\r\n]+/g, ' ').replace(/\|/g, '/').trim(); }
        function renumber() {
            Array.prototype.forEach.call(rows.children, function (row, i) {
                row.querySelector('.list-editor-no').textContent = i + 1;
                row.querySelectorAll('input').forEach(function (input, c) { input.setAttribute('aria-label', columns[c] + ' ' + itemName + ' ' + (i + 1)); });
                row.querySelector('[data-move="-1"]').disabled = i === 0;
                row.querySelector('[data-move="1"]').disabled = i === rows.children.length - 1;
            });
        }
        function sync() {
            var lines = [];
            Array.prototype.forEach.call(rows.children, function (row) {
                var values = Array.prototype.map.call(row.querySelectorAll('input'), function (input) { return clean(input.value); });
                if (values.join('') !== '') lines.push(values.join(' | '));
            });
            textarea.value = lines.join('\n');
            renumber();
        }
        function addRow(values, after) {
            var row = document.createElement('div');
            row.className = 'list-editor-row';
            row.innerHTML = '<span class="list-editor-grip"><span class="list-editor-handle" title="Seret untuk mengurutkan" aria-hidden="true">⠿</span><span class="list-editor-no"></span></span>';
            columns.forEach(function (column, c) {
                var input = document.createElement('input');
                input.type = 'text';
                input.value = values[c] || '';
                input.placeholder = hints[c] || column;
                row.appendChild(input);
            });
            var tools = document.createElement('span');
            tools.className = 'list-editor-tools';
            tools.innerHTML = '<button type="button" data-move="-1" title="Naikkan" aria-label="Naikkan">↑</button><button type="button" data-move="1" title="Turunkan" aria-label="Turunkan">↓</button><button type="button" data-remove title="Hapus" aria-label="Hapus ' + itemName + '"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg></button>';
            row.appendChild(tools);
            rows.insertBefore(row, after ? after.nextSibling : null);
            return row;
        }

        textarea.value.split(/\r?\n/).forEach(function (line) {
            if (line.trim() === '') return;
            var parts = columns.length > 1 ? line.split('|').map(function (p) { return p.trim(); }) : [line.trim()];
            // Kolom terakhir menampung sisa teks agar tidak ada isi yang hilang.
            if (parts.length > columns.length) parts = parts.slice(0, columns.length - 1).concat(parts.slice(columns.length - 1).join(' / '));
            addRow(parts);
        });
        if (!rows.children.length) addRow([]);
        renumber();

        rows.addEventListener('input', sync);
        rows.addEventListener('click', function (event) {
            var button = event.target.closest('button');
            if (!button) return;
            var row = button.closest('.list-editor-row');
            if (button.hasAttribute('data-remove')) {
                var next = row.nextElementSibling || row.previousElementSibling;
                row.remove();
                if (!rows.children.length) addRow([]);
                sync();
                (next || rows.firstElementChild).querySelector('input').focus();
                return;
            }
            var move = Number(button.getAttribute('data-move'));
            if (move < 0 && row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
            if (move > 0 && row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
            sync();
            button.focus();
        });
        // Enter menambah baris baru di bawahnya, bukan mengirim formulir.
        rows.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' || event.target.tagName !== 'INPUT') return;
            event.preventDefault();
            addRow([], event.target.closest('.list-editor-row')).querySelector('input').focus();
            renumber();
        });
        add.addEventListener('click', function () { addRow([]).querySelector('input').focus(); renumber(); });
        // Seret lewat pegangan ⠿; tombol ↑/↓ tetap ada untuk keyboard.
        var dragged = null;
        rows.addEventListener('mousedown', function (event) {
            var handle = event.target.closest('.list-editor-handle');
            if (handle) handle.closest('.list-editor-row').draggable = true;
        });
        rows.addEventListener('mouseup', function (event) {
            var row = event.target.closest('.list-editor-row');
            if (row && row !== dragged) row.draggable = false;
        });
        rows.addEventListener('dragstart', function (event) {
            dragged = event.target.closest('.list-editor-row');
            if (!dragged) return;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', '');
            dragged.classList.add('is-dragging');
        });
        rows.addEventListener('dragover', function (event) {
            var over = event.target.closest('.list-editor-row');
            if (!dragged || !over || over === dragged) return;
            event.preventDefault();
            var box = over.getBoundingClientRect();
            rows.insertBefore(dragged, event.clientY > box.top + box.height / 2 ? over.nextSibling : over);
        });
        rows.addEventListener('dragend', function () {
            if (!dragged) return;
            dragged.classList.remove('is-dragging');
            dragged.draggable = false;
            dragged = null;
            sync();
        });

        textarea.hidden = true;
        textarea.style.display = 'none';
        var holder = textarea.closest('label') || textarea;
        holder.parentNode.insertBefore(editor, holder.nextSibling);
        holder.classList.add('list-editor-label');
    }
    document.querySelectorAll('textarea[data-list-editor]').forEach(listEditor);
})();

// Dashboard: buka/tutup seluruh log di "Pusat Aktivitas".
document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('.d3-more-btn');
    if (!btn) return;
    var list = document.getElementById(btn.getAttribute('aria-controls'));
    if (!list) return;
    var open = list.classList.toggle('open');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.firstChild.nodeValue = open ? 'Tampilkan Ringkas ' : 'Lihat Semua Aktivitas ';
});

// Editor halaman bertab (Company Profile, dll.).
(function () {
    var list = document.querySelector('[data-ct3-tabs]');
    if (!list) return;
    var tabs = [].slice.call(list.querySelectorAll('[role=tab]'));
    var panels = [].slice.call(document.querySelectorAll('[data-tab-panel]'));
    var store = 'ct3-tab:' + location.pathname;
    function show(id, focus) {
        if (!panels.some(function (p) { return p.dataset.tabPanel === id; })) id = tabs[0].dataset.tab;
        tabs.forEach(function (t) {
            var on = t.dataset.tab === id;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            if (on && focus) t.focus();
        });
        panels.forEach(function (p) { p.hidden = p.dataset.tabPanel !== id; });
        try { sessionStorage.setItem(store, id); } catch (e) {}
        if (history.replaceState) history.replaceState(null, '', '#tab-' + id);
    }
    tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { show(t.dataset.tab); });
        t.addEventListener('keydown', function (e) {
            var n = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : e.key === 'Home' ? 0 : e.key === 'End' ? tabs.length - 1 : null;
            if (n === null) return;
            e.preventDefault();
            show(tabs[(n + tabs.length) % tabs.length].dataset.tab, true);
        });
    });
    // Tandai tab yang berisi isian bermasalah dan buka tab pertama yang bermasalah.
    function flagErrors() {
        var first = null;
        tabs.forEach(function (t) { t.classList.remove('ct3-has-error'); });
        panels.forEach(function (p) {
            if (p.querySelector('[aria-invalid=true]')) {
                var t = document.getElementById(p.getAttribute('aria-labelledby'));
                if (t) t.classList.add('ct3-has-error');
                if (!first) first = p.dataset.tabPanel;
            }
        });
        return first;
    }
    // Validasi browser tidak bisa memfokuskan isian di tab tersembunyi: buka tabnya dulu.
    document.addEventListener('invalid', function (e) {
        var p = e.target.closest && e.target.closest('[data-tab-panel]');
        if (p && p.hidden) show(p.dataset.tabPanel);
    }, true);
    var saved = null;
    try { saved = sessionStorage.getItem(store); } catch (e) {}
    var hash = location.hash.indexOf('#tab-') === 0 ? location.hash.slice(5) : null;
    show(flagErrors() || hash || saved || tabs[0].dataset.tab);
})();

// Pratinjau Ajakan Konsultasi pada editor Company Profile.
(function () {
    var preview = document.querySelector('[data-about-cta-preview]');
    if (!preview) return;
    var panel = preview.closest('[data-tab-panel]');
    var title = panel.querySelector('[name="about_cta_title"]');
    var description = panel.querySelector('[name="about_cta_text"]');
    var previewTitle = preview.querySelector('[data-preview-title]');
    var previewDescription = preview.querySelector('[data-preview-text]');

    function renderPreview() {
        previewTitle.textContent = title.value.trim() || 'Judul bawaan Company Profile';
        previewDescription.textContent = description.value.trim();
        previewDescription.hidden = previewDescription.textContent === '';
    }
    title.addEventListener('input', renderPreview);
    description.addEventListener('input', renderPreview);
    renderPreview();
})();

// Chip "Nilai Utama": ikuti isi editor daftar secara langsung.
(function () {
    document.querySelectorAll('[data-chips-for]').forEach(function (chips) {
        var field = chips.closest('.ct3-chips-field');
        var textarea = field && field.querySelector('textarea[name="' + chips.getAttribute('data-chips-for') + '"]');
        if (!textarea) return;
        // Aturan ikon dari server (value_icon_rules): sama persis dengan halaman publik.
        var cfg = {rules: [], fallback: [], svgs: {}, empty: 'Belum ada nilai'};
        try { cfg = JSON.parse(chips.getAttribute('data-chip-rules') || '') || cfg; } catch (e) {}
        function pick(titles) {
            var used = {};
            return titles.map(function (title) {
                var t = title.toLowerCase(), icon = null;
                cfg.rules.some(function (r) {
                    if (used[r[1]]) return false;
                    if (r[0].some(function (n) { return t.indexOf(n) !== -1; })) { icon = r[1]; return true; }
                    return false;
                });
                if (!icon) cfg.fallback.some(function (f) { if (!used[f]) { icon = f; return true; } return false; });
                icon = icon || 'star';
                used[icon] = true;
                return cfg.svgs[icon] || '';
            });
        }
        function render() {
            var titles = textarea.value.split(/\r?\n/).map(function (l) { return l.split('|')[0].trim(); }).filter(Boolean);
            var icons = pick(titles);
            chips.innerHTML = titles.length ? titles.map(function (t, i) {
                var span = document.createElement('span'); span.textContent = t;
                return '<li>' + icons[i] + span.outerHTML + '</li>';
            }).join('') : '<li class="ct3-chip-empty"></li>';
            if (!titles.length) chips.firstChild.textContent = cfg.empty;
        }
        ['input', 'click', 'dragend', 'keyup'].forEach(function (ev) {
            field.addEventListener(ev, function () { setTimeout(render, 0); });
        });
    });
})();
