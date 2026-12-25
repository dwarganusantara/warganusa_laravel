document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-product-catalog]').forEach(catalog => {
        const search = catalog.querySelector('[data-catalog-search]');
        const filters = [...catalog.querySelectorAll('[data-catalog-filter]')];
        const cards = [...catalog.querySelectorAll('[data-catalog-card]')];
        const empty = catalog.querySelector('[data-catalog-empty]');
        const more = catalog.querySelector('[data-catalog-more]');
        const summary = catalog.querySelector('[data-catalog-summary]');
        const pageSize = Math.max(1, Number(catalog.dataset.pageSize) || 9);
        let category = 'semua';
        let visibleLimit = pageSize;

        const normalized = value => value.toLocaleLowerCase('id').trim().replace(/\s+/g, ' ');
        const matching = () => {
            const query = normalized(search?.value || '');
            return cards.filter(card => (category === 'semua' || card.dataset.category === category) && (!query || normalized(card.dataset.search || '').includes(query)));
        };
        const render = () => {
            const matches = matching();
            cards.forEach(card => { card.hidden = true; });
            matches.slice(0, visibleLimit).forEach(card => { card.hidden = false; });
            empty.hidden = matches.length !== 0;
            more.hidden = matches.length <= visibleLimit;
            summary.textContent = matches.length + (matches.length === 1 ? ' aplikasi ditemukan' : ' aplikasi tersedia');
        };
        const resetLimit = () => { visibleLimit = pageSize; render(); };

        search?.addEventListener('input', resetLimit);
        filters.forEach(button => button.addEventListener('click', () => {
            category = button.dataset.catalogFilter;
            filters.forEach(item => {
                const active = item === button;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', String(active));
            });
            resetLimit();
        }));
        more?.addEventListener('click', () => { visibleLimit += pageSize; render(); });
        catalog.querySelector('[data-catalog-reset]')?.addEventListener('click', () => {
            if(search) search.value = '';
            category = 'semua';
            filters.forEach(item => {
                const active = item.dataset.catalogFilter === 'semua';
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', String(active));
            });
            resetLimit();
            search?.focus();
        });
        render();
    });
});
