/* Convene · My profile (account overview)
   In-place editing of the real profile fields, the inline password form and toasts.
   Requests go to the existing account routes; JSON is asked for so validation errors
   come back as 422 and can be shown under the row without a reload. */
(() => {
    const root = document.querySelector('[data-profile]');
    if (!root) return;

    window.lucide?.createIcons({ attrs: { 'stroke-width': 1.8 } });

    const toast = root.querySelector('[data-toast]');
    let toastTimer = null;
    function showToast(text) {
        if (!toast) return;
        toast.textContent = text;
        toast.hidden = false;
        requestAnimationFrame(() => toast.classList.add('is-on'));
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.remove('is-on');
            setTimeout(() => { toast.hidden = true; }, 300);
        }, 2600);
    }
    const flash = root.querySelector('[data-toast-source]');
    if (flash) showToast(flash.textContent.trim());

    async function send(form) {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (response.ok) {
            // The password route regenerates the session; take the fresh CSRF token from the
            // page the redirect returned so the next save on this page still works.
            try {
                const html = await response.text();
                const token = html.match(/name="_token" value="([^"]+)"/)?.[1];
                if (token) root.querySelectorAll('input[name="_token"]').forEach((i) => { i.value = token; });
            } catch { /* keep the current token */ }
            return { ok: true };
        }
        let message = 'Something went wrong. Please try again.';
        if (response.status === 429) message = 'Too many attempts. Please wait a minute and try again.';
        if (response.status === 419) message = 'Your session expired. Please reload the page.';
        try {
            const data = await response.json();
            const first = data.errors ? Object.values(data.errors)[0] : null;
            message = (Array.isArray(first) ? first[0] : first) || data.message || message;
        } catch { /* not JSON */ }
        return { ok: false, message };
    }

    /* ---------- In-place edit rows ---------- */
    const rows = [...root.querySelectorAll('[data-edit-row]')];

    function setEditing(form, on) {
        form.classList.toggle('is-editing', on);
        form.querySelector('[data-value]').hidden = on;
        form.querySelector('[data-field]').hidden = !on;
        form.querySelector('[data-edit]').hidden = on;
        form.querySelector('[data-save]').hidden = !on;
        if (!on) {
            const err = form.querySelector('[data-error]');
            err.hidden = true;
            err.textContent = '';
        }
    }

    rows.forEach((form) => {
        const value = form.querySelector('[data-value]');
        const inputs = [...form.querySelectorAll('[data-field] input')];
        const original = inputs.map((i) => i.value);

        form.querySelector('[data-edit]').addEventListener('click', () => {
            rows.filter((r) => r !== form && r.classList.contains('is-editing')).forEach((r) => setEditing(r, false));
            setEditing(form, true);
            inputs[0].focus();
            inputs[0].select?.();
        });

        form.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            inputs.forEach((i, k) => { if (i.type !== 'password') i.value = original[k]; else i.value = ''; });
            setEditing(form, false);
            form.querySelector('[data-edit]').focus();
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const save = form.querySelector('[data-save]');
            const err = form.querySelector('[data-error]');
            save.disabled = true;
            const result = await send(form);
            save.disabled = false;
            if (!result.ok) {
                err.textContent = result.message;
                err.hidden = false;
                inputs[0].focus();
                return;
            }

            const main = inputs[0];
            value.textContent = main.value.trim() || value.dataset.empty || '—';
            inputs.forEach((i, k) => { if (i.type === 'password') i.value = ''; else original[k] = i.value; });

            // Keep the hidden copies in the other "details" row in sync (name and phone share one route).
            if (form.dataset.editRow === 'details') {
                root.querySelectorAll(`[data-edit-row="details"] input[data-keep][name="${main.name}"]`).forEach((k) => { k.value = main.value; });
            }
            if (main.name === 'name') root.querySelector('[data-display-name]').textContent = main.value.trim();
            if (main.name === 'email') root.querySelector('[data-display-email]').textContent = main.value.trim();

            setEditing(form, false);
            form.querySelector('[data-edit]').focus();
            showToast('Saved');
        });
    });

    /* ---------- Inline password form ---------- */
    const pwForm = root.querySelector('[data-password-form]');
    const pwToggles = [...root.querySelectorAll('[data-password-toggle]')];
    function togglePassword(open) {
        pwForm.hidden = !open;
        pwToggles[0].setAttribute('aria-expanded', String(open));
        pwToggles[0].hidden = open;
        if (open) pwForm.querySelector('input').focus();
        else { pwForm.reset(); pwForm.querySelector('[data-error]').hidden = true; pwToggles[0].focus(); }
    }
    pwToggles.forEach((b) => b.addEventListener('click', () => togglePassword(pwForm.hidden)));
    if (pwForm && !pwForm.hidden) pwToggles[0].hidden = true;
    pwForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const err = pwForm.querySelector('[data-error]');
        const submit = pwForm.querySelector('button[type="submit"]');
        submit.disabled = true;
        const result = await send(pwForm);
        submit.disabled = false;
        if (!result.ok) {
            err.textContent = result.message;
            err.hidden = false;
            return;
        }
        togglePassword(false);
        showToast('Password changed');
    });

    /* ---------- Delete account (normal post, with a confirm) ---------- */
    const delForm = root.querySelector('#npf-delete-form');
    const delToggles = [...root.querySelectorAll('[data-delete-toggle]')];
    delToggles.forEach((b) => b.addEventListener('click', () => {
        const open = delForm.hidden;
        delForm.hidden = !open;
        delToggles[0].hidden = open;
        delToggles[0].setAttribute('aria-expanded', String(open));
        if (open) delForm.querySelector('input').focus(); else delToggles[0].focus();
    }));
    if (delForm && !delForm.hidden) delToggles[0].hidden = true;
    delForm?.addEventListener('submit', (e) => {
        if (!window.confirm(delForm.dataset.confirm)) e.preventDefault();
    });
})();
