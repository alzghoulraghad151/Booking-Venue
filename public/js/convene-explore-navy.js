/* Convene · Explore spaces C
   Lucide icons, sort-on-change, and the "All filters" side panel with a live result count. */
(() => {
    const root = document.querySelector('[data-explore]');
    if (!root) return;

    window.lucide?.createIcons({ attrs: { 'stroke-width': 1.8 } });

    /* Leave empty fields out of the URL (cleaner links; the controller treats both the same). */
    root.querySelectorAll('form[method="GET"], form:not([method])').forEach((f) => f.addEventListener('submit', () => {
        f.querySelectorAll('input, select').forEach((el) => { if (el.name && String(el.value).trim() === '') el.disabled = true; });
        setTimeout(() => f.querySelectorAll(':disabled').forEach((el) => { el.disabled = false; }), 0);
    }));

    /* Sort: submit as soon as it changes. */
    root.querySelector('[data-sort]')?.addEventListener('change', (e) => e.target.form.requestSubmit());

    /* All filters panel */
    const panel = root.querySelector('[data-panel]');
    const form = root.querySelector('[data-panel-form]');
    const count = root.querySelector('[data-panel-count]');
    if (!panel || !form) return;
    let opener = null;

    root.querySelectorAll('[data-panel-open]').forEach((b) => b.addEventListener('click', () => {
        opener = b;
        panel.showModal();
        panel.querySelector('input:not([type="hidden"]), select')?.focus();
    }));
    panel.querySelectorAll('[data-panel-close]').forEach((b) => b.addEventListener('click', () => panel.close()));
    panel.addEventListener('click', (e) => {
        if (e.target !== panel) return;
        const r = panel.getBoundingClientRect();
        if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) panel.close();
    });
    panel.addEventListener('keydown', (e) => {
        if (e.key !== 'Tab') return;
        const f = [...panel.querySelectorAll('button, input:not([type="hidden"]), select')].filter((el) => el.offsetParent !== null);
        if (!f.length) return;
        if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    });
    panel.addEventListener('close', () => opener?.focus());

    // "Clear" empties the panel's own filters (the header search stays as it is).
    root.querySelector('[data-panel-clear]')?.addEventListener('click', () => {
        form.querySelectorAll('input:not([type="hidden"])').forEach((i) => { i.value = ''; });
        form.querySelectorAll('select').forEach((s) => { s.value = ''; });
        refreshCount();
    });

    // Live "Show N spaces": ask the same search page for the count with the panel's values.
    let timer = null;
    let controller = null;
    function refreshCount() {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            controller?.abort();
            controller = new AbortController();
            const params = new URLSearchParams();
            new FormData(form).forEach((v, k) => { if (String(v).trim() !== '') params.append(k, v); });
            try {
                const res = await fetch(`${form.action}?${params}`, { signal: controller.signal, headers: { Accept: 'text/html' } });
                if (!res.ok) return;
                const html = await res.text();
                const n = html.match(/data-explore data-total="(\d+)"/)?.[1];
                if (n !== undefined && count) count.textContent = n;
            } catch { /* keep the last number */ }
        }, 350);
    }
    form.addEventListener('input', refreshCount);
    form.addEventListener('change', refreshCount);
})();
