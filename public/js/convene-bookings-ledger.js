/* Convene · My bookings ledger
   Instant filtering, a details dialog per row, inline star rating,
   confirmations and .ics downloads. */
(() => {
    const root = document.querySelector('[data-ledger]');
    if (!root) return;

    const icons = (scope) => window.lucide?.createIcons({ attrs: { 'stroke-width': 1.8 }, ...(scope ? { root: scope } : {}) });
    icons();

    const rows = [...root.querySelectorAll('.nbl-row')];
    const tabs = [...root.querySelectorAll('[data-filter]')];
    const empty = root.querySelector('[data-empty]');
    const emptyText = root.querySelector('[data-empty-text]');
    const labels = { all: 'No bookings yet.', pending: 'No pending bookings.', confirmed: 'No confirmed bookings.', completed: 'No completed bookings yet.', cancelled: 'No cancelled bookings.' };

    /* ---------- Filters ---------- */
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

    /* ---------- Details dialog ---------- */
    const dialog = root.querySelector('[data-dialog]');
    const body = root.querySelector('[data-dialog-body]');
    let opener = null;

    function openDetails(row) {
        const tpl = document.getElementById(row.dataset.details);
        if (!dialog || !tpl) return;
        opener = row;
        body.replaceChildren(tpl.content.cloneNode(true));
        icons(body);
        dialog.showModal();
        dialog.querySelector('[data-close]')?.focus();
    }

    // Clicks on links, buttons, forms, stars and review controls keep their own job.
    const interactive = 'a, button, input, select, textarea, label, form, [data-no-open], .nbl-status--rated';
    rows.forEach((row) => {
        row.addEventListener('click', (e) => {
            if (e.target.closest(interactive)) return;
            if (window.getSelection()?.toString()) return;
            openDetails(row);
        });
        row.addEventListener('keydown', (e) => {
            if (e.target !== row || !['Enter', ' '].includes(e.key)) return;
            e.preventDefault();
            openDetails(row);
        });
    });

    if (dialog) {
        dialog.querySelector('[data-close]')?.addEventListener('click', () => dialog.close());
        // A click on the backdrop (outside the panel) closes the dialog.
        dialog.addEventListener('click', (e) => {
            if (e.target !== dialog) return;
            const r = dialog.getBoundingClientRect();
            const inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
            if (!inside) dialog.close();
        });
        // Keep Tab inside the dialog (showModal already makes the page inert; this wraps the ends).
        dialog.addEventListener('keydown', (e) => {
            if (e.key !== 'Tab') return;
            const f = [...dialog.querySelectorAll('a[href], button:not([disabled]), input:not([type="hidden"]), [tabindex]:not([tabindex="-1"])')].filter((el) => el.offsetParent !== null);
            if (!f.length) return;
            const first = f[0];
            const last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        });
        dialog.addEventListener('close', () => {
            body.replaceChildren();
            opener?.focus();
        });
    }

    /* ---------- Confirmations for cancel and delete (rows and dialog) ---------- */
    root.addEventListener('submit', (e) => {
        const form = e.target.closest('form[data-confirm]');
        if (form && !window.confirm(form.dataset.confirm)) e.preventDefault();
    });

    /* ---------- Rate in the status pill ---------- */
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

    /* ---------- Add to calendar: a generated .ics file ---------- */
    const esc = (s) => String(s || '').replace(/([,;\\])/g, '\\$1').replace(/\n/g, '\\n');
    root.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-ics-start]');
        if (!btn) return;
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
})();
