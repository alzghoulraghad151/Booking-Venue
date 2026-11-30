/* Convene · My bookings ledger
   A details dialog per row, inline star rating,
   confirmations and .ics downloads. */
(() => {
    const root = document.querySelector('[data-ledger]');
    if (!root) return;

    const icons = (scope) => window.lucide?.createIcons({ attrs: { 'stroke-width': 1.8 }, ...(scope ? { root: scope } : {}) });
    icons();

    const rows = [...root.querySelectorAll('.nbl-row')];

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

    /* Confirmations for cancel and delete use the shared convene-dialog.js (forms with data-confirm). */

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
