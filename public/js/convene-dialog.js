/* Convene · shared confirm / alert dialog
   Replaces the browser's confirm(), alert() and prompt() across the site.

   API
     convene.confirm({ title, message, confirmText, cancelText, danger }) -> Promise<boolean>
     convene.alert({ title, message, buttonText }) -> Promise<void>

   Declarative use (no extra JS needed):
     <form data-confirm="Message" data-confirm-title="Title" data-confirm-button="Delete" data-confirm-danger="false">
     <button type="submit" data-confirm="…"> (for one button inside a form)
     <form data-delete-message="…" data-delete-action="Delete" data-delete-tone="primary">  (admin/owner lists)
   The form is submitted only after the person confirms. */
(() => {
    const ns = (window.convene = window.convene || {});
    let lucideLoading = null;

    function withIcons(root) {
        if (window.lucide) { window.lucide.createIcons({ root, attrs: { 'stroke-width': 1.8 } }); return; }
        if (!lucideLoading) {
            const current = document.currentScript?.src || [...document.scripts].find((s) => s.src.includes('convene-dialog.js'))?.src || '';
            const src = current.replace(/convene-dialog\.js.*$/, 'vendor/lucide.min.js');
            lucideLoading = new Promise((resolve) => {
                const s = document.createElement('script');
                s.src = src;
                s.onload = resolve;
                s.onerror = resolve;
                document.head.append(s);
            });
        }
        lucideLoading.then(() => window.lucide?.createIcons({ attrs: { 'stroke-width': 1.8 } }));
    }
    const scriptSrc = document.currentScript?.src;

    function build() {
        const dlg = document.createElement('dialog');
        dlg.className = 'cv-dialog';
        dlg.setAttribute('aria-labelledby', 'cv-dialog-title');
        dlg.setAttribute('aria-describedby', 'cv-dialog-message');
        dlg.innerHTML = `
            <div class="cv-dialog__icon" aria-hidden="true"><i data-lucide="info"></i></div>
            <h2 class="cv-dialog__title" id="cv-dialog-title"></h2>
            <p class="cv-dialog__message" id="cv-dialog-message"></p>
            <div class="cv-dialog__actions">
                <button type="button" class="cv-dialog__btn cv-dialog__btn--ghost" data-cv-cancel>Cancel</button>
                <button type="button" class="cv-dialog__btn cv-dialog__btn--primary" data-cv-ok>OK</button>
            </div>`;
        document.body.append(dlg);
        return dlg;
    }

    let dialog = null;
    let queue = Promise.resolve();

    function open({ title, message, confirmText, cancelText, danger, alertOnly }) {
        const run = () => new Promise((resolve) => {
            dialog = dialog && document.body.contains(dialog) ? dialog : build();
            const d = dialog;
            const opener = document.activeElement;
            const iconHolder = d.querySelector('.cv-dialog__icon');
            iconHolder.innerHTML = `<i data-lucide="${danger ? 'triangle-alert' : 'info'}"></i>`;
            d.classList.toggle('is-danger', !!danger);
            d.querySelector('#cv-dialog-title').textContent = title || (alertOnly ? window.conveneTranslate('Notice') : window.conveneTranslate('Are you sure?'));
            const msg = d.querySelector('#cv-dialog-message');
            msg.textContent = message || '';
            msg.hidden = !message;
            const ok = d.querySelector('[data-cv-ok]');
            const cancel = d.querySelector('[data-cv-cancel]');
            ok.textContent = confirmText || (alertOnly ? window.conveneTranslate('OK') : window.conveneTranslate('Confirm'));
            ok.className = 'cv-dialog__btn ' + (danger ? 'cv-dialog__btn--danger' : 'cv-dialog__btn--primary');
            cancel.textContent = cancelText || window.conveneTranslate('Cancel');
            cancel.hidden = !!alertOnly;
            withIcons(iconHolder);

            // Resolve right away instead of waiting for the dialog's "close" event,
            // which some browsers delay while the tab is in the background.
            let done = false;
            const finish = (value) => {
                if (done) return;
                done = true;
                ok.removeEventListener('click', onOk);
                cancel.removeEventListener('click', onCancel);
                d.removeEventListener('click', onClick);
                d.removeEventListener('keydown', onKey);
                d.removeEventListener('cancel', onEsc);
                d.removeEventListener('close', onClose);
                if (d.open) d.close();
                if (opener && document.contains(opener) && typeof opener.focus === 'function') opener.focus();
                resolve(value);
            };
            const onEsc = (e) => { e.preventDefault(); finish(false); };
            const onClose = () => finish(false);
            const onOk = () => finish(true);
            const onCancel = () => finish(false);
            const onClick = (e) => {
                if (e.target !== d) return;
                const r = d.getBoundingClientRect();
                if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) finish(false);
            };
            const onKey = (e) => {
                if (e.key !== 'Tab') return;
                const f = [...d.querySelectorAll('button:not([hidden])')];
                if (f.length < 2) { e.preventDefault(); return; }
                if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
                else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
            };
            ok.addEventListener('click', onOk);
            cancel.addEventListener('click', onCancel);
            d.addEventListener('click', onClick);
            d.addEventListener('keydown', onKey);
            d.addEventListener('cancel', onEsc);
            d.addEventListener('close', onClose);

            d.showModal();
            // Danger actions start on Cancel; everything else on the main button.
            (danger && !alertOnly ? cancel : ok).focus();
        });
        queue = queue.then(run, run);
        return queue;
    }

    ns.confirm = (opts = {}) => open({ ...(typeof opts === 'string' ? { message: opts } : opts) });
    ns.alert = (opts = {}) => open({ ...(typeof opts === 'string' ? { message: opts } : opts), alertOnly: true }).then(() => undefined);

    /* ---------- Declarative confirmations for forms and submit buttons ---------- */
    const confirmed = new WeakSet();
    const truthy = (v, dflt) => (v === undefined ? dflt : !['false', '0', 'no'].includes(String(v).toLowerCase()));

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || confirmed.has(form)) return;
        const submitter = event.submitter;
        const source = (submitter?.dataset.confirm || submitter?.dataset.deleteMessage) ? submitter
            : (form.dataset.confirm || form.dataset.deleteMessage) ? form : null;
        if (!source) return;

        event.preventDefault();
        event.stopImmediatePropagation();

        const d = source.dataset;
        const action = d.confirmButton || d.deleteAction || window.conveneTranslate('Confirm');
        const danger = d.confirmDanger !== undefined ? truthy(d.confirmDanger, true) : d.deleteTone !== 'primary';
        const ok = await ns.confirm({
            title: d.confirmTitle || (d.deleteAction ? `${d.deleteAction}?` : window.conveneTranslate('Are you sure?')),
            message: d.confirm || d.deleteMessage || '',
            confirmText: action,
            cancelText: d.confirmCancel,
            danger,
        });
        if (!ok) return;

        confirmed.add(form);
        const hasNativeConfirmation = form.getAttribute('onsubmit')?.includes('confirm(');
        const nativeConfirmation = hasNativeConfirmation ? form.onsubmit : null;
        if (hasNativeConfirmation) form.onsubmit = null;
        try {
            if (submitter && form.requestSubmit) form.requestSubmit(submitter);
            else if (form.requestSubmit) form.requestSubmit();
            else form.submit();
        } finally {
            if (hasNativeConfirmation) form.onsubmit = nativeConfirmation;
            confirmed.delete(form);
        }
    }, true);

    if (scriptSrc) ns.__src = scriptSrc;
})();
