/* Convene · My bookings ledger
   Instant filtering, inline star rating, confirmations and .ics downloads. */
(() => {
    const root = document.querySelector('[data-ledger]');
    if (!root) return;

    window.lucide?.createIcons({ attrs: { 'stroke-width': 1.8 } });

    const rows = [...root.querySelectorAll('.nbl-row')];
    const tabs = [...root.querySelectorAll('[data-filter]')];
    const dividers = [...root.querySelectorAll('[data-divider]')];
    const empty = root.querySelector('[data-empty]');
    const emptyText = root.querySelector('[data-empty-text]');
    const labels = { all: 'No bookings yet.', pending: 'No pending bookings.', confirmed: 'No confirmed bookings.', completed: 'No completed bookings yet.', cancelled: 'No cancelled bookings.' };

    function counts() {
        const c = { all: rows.length, pending: 0, confirmed: 0, completed: 0, cancelled: 0 };
        rows.forEach((r) => { c[r.dataset.group] = (c[r.dataset.group] || 0) + 1; });
        Object.entries(c).forEach(([k, v]) => {
            const el = root.querySelector(`[data-count="${k}"]`);
            if (el) el.textContent = v;
        });
    }

    function applyFilter(key) {
        let visible = 0;
        rows.forEach((r) => {
            const show = key === 'all' || r.dataset.group === key;
            r.hidden = !show;
            if (show) visible++;
        });
        dividers.forEach((d) => {
            d.hidden = !rows.some((r) => !r.hidden && r.dataset.section === d.dataset.divider);
        });
        tabs.forEach((t) => t.setAttribute('aria-selected', String(t.dataset.filter === key)));
        if (empty) {
            empty.hidden = visible > 0;
            if (emptyText) emptyText.textContent = labels[key] || labels.all;
        }
        try { sessionStorage.setItem('convene-bookings-filter', key); } catch { /* ignore */ }
    }

    tabs.forEach((t) => t.addEventListener('click', () => applyFilter(t.dataset.filter)));
    root.querySelector('[role="tablist"]')?.addEventListener('keydown', (e) => {
        if (!['ArrowRight', 'ArrowLeft'].includes(e.key)) return;
        const i = tabs.indexOf(document.activeElement);
        if (i < 0) return;
        const rtl = document.documentElement.dir === 'rtl';
        const step = (e.key === 'ArrowRight') !== rtl ? 1 : -1;
        const next = tabs[(i + step + tabs.length) % tabs.length];
        next.focus();
        next.click();
    });

    counts();
    let saved = 'all';
    try { saved = sessionStorage.getItem('convene-bookings-filter') || 'all'; } catch { /* ignore */ }
    applyFilter(tabs.some((t) => t.dataset.filter === saved) ? saved : 'all');

    /* Confirmations for cancel and delete */
    root.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    /* Rate in the status pill */
    root.querySelectorAll('[data-rate]').forEach((form) => {
        const stars = [...form.querySelectorAll('[data-star]')];
        const input = form.querySelector('[data-rating]');
        const more = form.querySelector('[data-rate-more]');
        const paint = (n, cls) => stars.forEach((s) => s.classList.toggle(cls, Number(s.dataset.star) <= n));

        stars.forEach((star) => {
            star.addEventListener('mouseenter', () => paint(Number(star.dataset.star), 'is-hover'));
            star.addEventListener('mouseleave', () => paint(0, 'is-hover'));
            star.addEventListener('click', () => {
                const n = Number(star.dataset.star);
                input.value = String(n);
                paint(n, 'is-on');
                stars.forEach((s) => s.setAttribute('aria-checked', String(Number(s.dataset.star) === n)));
                if (more) {
                    more.hidden = false;
                    more.querySelector('input')?.focus();
                }
            });
        });
        form.addEventListener('submit', (e) => {
            if (!input.value) e.preventDefault();
        });
    });

    /* Add to calendar: a generated .ics file */
    const esc = (s) => String(s || '').replace(/([,;\\])/g, '\\$1').replace(/\n/g, '\\n');
    root.querySelectorAll('[data-ics-start]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const d = btn.dataset;
            const stamp = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, '');
            const ics = [
                'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Convene//Bookings//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
                'BEGIN:VEVENT',
                `UID:${d.icsId}@convene`,
                `DTSTAMP:${stamp}`,
                `DTSTART:${d.icsStart}`,
                `DTEND:${d.icsEnd}`,
                `SUMMARY:${esc(d.icsTitle)}`,
                `LOCATION:${esc(d.icsLocation)}`,
                'DESCRIPTION:Booked with Convene',
                'END:VEVENT', 'END:VCALENDAR',
            ].join('\r\n');
            const url = URL.createObjectURL(new Blob([ics], { type: 'text/calendar;charset=utf-8' }));
            const a = Object.assign(document.createElement('a'), { href: url, download: `${d.icsId}.ics` });
            document.body.append(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        });
    });
})();
