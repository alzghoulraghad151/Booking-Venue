(() => {
    const icon = direction => `<svg aria-hidden="true" viewBox="0 0 20 20"><path d="${direction === 'prev' ? 'm12 5-5 5 5 5' : 'm8 5 5 5-5 5'}"/></svg>`;
    document.querySelectorAll('[data-owner-table-pagination]').forEach(footer => {
        const table = footer.closest('section')?.querySelector('table');
        if (!table) return;
        const rows = [...table.querySelectorAll('tbody > tr')].filter(row => !row.querySelector('[colspan]'));
        const summary = footer.querySelector('[data-owner-page-summary]');
        const navigation = footer.querySelector('[data-owner-page-controls]');
        let page = 1;
        const size = 6;
        const pages = Math.max(1, Math.ceil(rows.length / size));
        function render(focus = false) {
            rows.forEach((row, index) => { row.hidden = index < (page - 1) * size || index >= page * size; });
            summary.innerHTML = `Showing <strong>${rows.length ? (page - 1) * size + 1 : 0}–${Math.min(page * size, rows.length)}</strong> of <strong>${rows.length}</strong>`;
            navigation.replaceChildren();
            function add(label, target, direction, disabled = false) {
                const button = document.createElement('button');
                button.type = 'button';
                button.disabled = disabled;
                button.setAttribute('aria-label', direction ? `${direction === 'prev' ? 'Previous' : 'Next'} page` : `Page ${label}`);
                if (direction) { button.className = 'cv-page-arrow'; button.innerHTML = icon(direction); }
                else { button.textContent = label; if (target === page) button.setAttribute('aria-current', 'page'); }
                button.addEventListener('click', () => { page = target; render(true); });
                navigation.append(button);
            }
            add('', page - 1, 'prev', page === 1);
            for (let i = 1; i <= pages; i++) {
                if (i === 1 || i === pages || Math.abs(i - page) <= 1) add(String(i), i);
                else if (i === page - 2 || i === page + 2) {
                    const gap = document.createElement('span'); gap.textContent = '…'; gap.setAttribute('aria-hidden', 'true'); navigation.append(gap);
                }
            }
            add('', page + 1, 'next', page === pages);
            if (focus) navigation.querySelector('[aria-current="page"]')?.focus({preventScroll: true});
        }
        render();
    });
})();
