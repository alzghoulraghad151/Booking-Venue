/* Convene · Sign in / Sign up B
   Show/hide password, password rules, pending button labels and the two sign-up steps.
   The sign-up stays ONE form posted to the existing register route. */
(() => {
    const root = document.querySelector('[data-auth]');
    if (!root) return;

    window.lucide?.createIcons({ attrs: { 'stroke-width': 1.8 } });

    /* Show / hide password */
    root.querySelectorAll('[data-eye]').forEach((btn) => {
        const input = document.getElementById(btn.dataset.eye);
        if (!input) return;
        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? window.conveneTranslate('Hide password') : window.conveneTranslate('Show password'));
            btn.innerHTML = `<i data-lucide="${show ? 'eye-off' : 'eye'}"></i>`;
            window.lucide?.createIcons({ attrs: { 'stroke-width': 1.8 } });
        });
    });

    /* Password rules (same checks as the server: 8+, upper, lower, symbol) */
    const rules = root.querySelector('[data-rules]');
    const pw = root.querySelector('#password');
    const checks = {
        length: (v) => Array.from(v).length >= 8,
        uppercase: (v) => /\p{Lu}/u.test(v),
        lowercase: (v) => /\p{Ll}/u.test(v),
        symbol: (v) => /[\p{P}\p{S}]/u.test(v),
    };
    const paintRules = () => rules?.querySelectorAll('[data-rule]').forEach((li) => li.classList.toggle('is-met', checks[li.dataset.rule](pw.value)));
    if (rules && pw) { pw.addEventListener('input', paintRules); paintRules(); }

    /* Inline errors */
    function setError(input, message) {
        const field = input.closest('.nau-field');
        const id = input.getAttribute('aria-describedby')?.split(' ').find((x) => x.endsWith('-error'));
        const el = id ? document.getElementById(id) : field?.querySelector('.nau-error');
        field?.classList.toggle('has-error', !!message);
        if (message) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid');
        if (el) { el.textContent = message || ''; el.hidden = !message; }
    }
    function validate(input) {
        const v = input.value.trim();
        let msg = '';
        if (input.required && !v) msg = window.conveneTranslate('This field is required.');
        else if (input.type === 'email' && v && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) msg = window.conveneTranslate('Enter a valid email address.');
        else if (input.pattern && v && !new RegExp(`^(?:${input.pattern})$`).test(v)) msg = input.dataset.patternMessage || window.conveneTranslate('Check this value.');
        else if (input.id === 'password' && v && rules && !Object.values(checks).every((c) => c(input.value))) msg = window.conveneTranslate('Use at least 8 characters with an uppercase letter, a lowercase letter and a symbol.');
        else if (input.id === 'password_confirmation' && v && pw && input.value !== pw.value) msg = window.conveneTranslate('The passwords do not match.');
        setError(input, msg);
        return !msg;
    }
    root.querySelectorAll('.nau-input input').forEach((i) => i.addEventListener('blur', () => { if (i.value || i.closest('.has-error')) validate(i); }));

    /* Two-step sign-up */
    const form = root.querySelector('[data-steps]');
    if (form) {
        const steps = [...form.querySelectorAll('[data-step]')];
        const bar = root.querySelector('[data-progress]');
        const label = root.querySelector('[data-step-label]');
        const names = { 1: window.conveneTranslate('Step 1 of 2 · Your details'), 2: window.conveneTranslate('Step 2 of 2 · Account') };
        const show = (n, focus = true) => {
            steps.forEach((s) => { s.hidden = s.dataset.step !== String(n); });
            if (bar) bar.style.width = n === 2 ? '100%' : '50%';
            if (label) label.textContent = names[n];
            if (focus) (form.querySelector(`[data-step="${n}"] [aria-invalid="true"]`) || form.querySelector(`[data-step="${n}"] input`))?.focus();
        };
        const stepValid = (n) => [...form.querySelectorAll(`[data-step="${n}"] .nau-input input`)].map(validate).every(Boolean);

        form.querySelector('[data-next]')?.addEventListener('click', () => {
            if (stepValid(1)) show(2);
            else form.querySelector('[data-step="1"] [aria-invalid="true"]')?.focus();
        });
        form.querySelector('[data-back]')?.addEventListener('click', () => show(1));
        // Enter on step 1 moves to step 2 instead of submitting.
        form.querySelector('[data-step="1"]')?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); form.querySelector('[data-next]').click(); }
        });
        form.addEventListener('submit', (e) => {
            if (!stepValid(1)) { e.preventDefault(); show(1); return; }
            if (!stepValid(2)) { e.preventDefault(); form.querySelector('[data-step="2"] [aria-invalid="true"]')?.focus(); }
        });
        show(Number(form.dataset.startStep) || 1, !!form.querySelector('[aria-invalid="true"]'));
    }

    /* Pending label on submit (after validation) */
    root.querySelectorAll('[data-auth-form]').forEach((f) => {
        f.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const btn = f.querySelector('[data-pending-label]:not([hidden])');
            if (!btn) return;
            if (btn.disabled) { e.preventDefault(); return; }
            btn.disabled = true;
            btn.dataset.label = btn.innerHTML;
            btn.textContent = btn.dataset.pendingLabel;
        });
    });
    addEventListener('pageshow', () => root.querySelectorAll('[data-pending-label]').forEach((b) => {
        b.disabled = false;
        if (b.dataset.label) b.innerHTML = b.dataset.label;
    }));
})();
