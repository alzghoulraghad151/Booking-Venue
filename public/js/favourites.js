(() => {
    const page = document.querySelector('[data-favourites-page]');
    const dialog = page?.querySelector('[data-favourite-dialog]');

    if (!dialog || typeof dialog.showModal !== 'function') return;

    const form = dialog.querySelector('[data-favourite-form]');
    const spaceName = dialog.querySelector('[data-favourite-name]');
    const cancel = dialog.querySelector('[data-favourite-cancel]');
    const submit = form.querySelector('[type="submit"]');
    let trigger;

    page.querySelectorAll('[data-favourite-remove]').forEach((button) => {
        button.addEventListener('click', () => {
            trigger = button;
            form.action = button.dataset.removeUrl;
            spaceName.textContent = button.dataset.spaceName;
            submit.disabled = false;
            dialog.showModal();
        });
        button.hidden = false;
    });

    cancel.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        form.removeAttribute('action');
        submit.disabled = true;
        trigger?.focus();
    });

    form.addEventListener('submit', (event) => {
        if (!dialog.open || !form.hasAttribute('action') || submit.disabled) {
            event.preventDefault();
            return;
        }

        submit.disabled = true;
    });
})();
