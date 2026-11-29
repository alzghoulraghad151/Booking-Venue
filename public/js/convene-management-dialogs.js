(() => {
    const reviewComment = document.querySelector('#admin-review-comment-dialog');
    if (typeof reviewComment?.showModal === 'function') {
        const commentBody = reviewComment.querySelector('[data-review-comment-body]');
        document.addEventListener('click', (event) => {
            const preview = event.target.closest('[data-review-comment]');
            if (!preview || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            commentBody.textContent = preview.dataset.reviewComment;
            reviewComment.showModal();
        });
    }

    const edit = document.querySelector('#management-edit-dialog');
    // Delete/confirm prompts are handled by the shared convene-dialog.js (forms with data-delete-message).
    if (typeof edit?.showModal !== 'function') return;

    const editBody = edit.querySelector('[data-edit-body]');
    const editTitle = edit.querySelector('h2');
    const content = document.querySelector('#admin-content');
    let editTrigger;
    let editRequest;
    let originalUrl;
    let directReturnUrl;

    content.addEventListener('change', ({ target }) => {
        const dropdown = target.closest('[data-selection-dropdown]');
        if (!dropdown || !target.matches('input[type="checkbox"]')) return;
        const selected = Array.from(dropdown.querySelectorAll('input:checked'), input => input.labels[0].textContent.trim());
        dropdown.querySelector('[data-selection-summary]').textContent = selected.join(', ') || window.conveneTranslate('Select event types');
    });

    content.addEventListener('keydown', (event) => {
        const dropdown = event.target.closest('[data-selection-dropdown][open]');
        if (event.key !== 'Escape' || !dropdown) return;
        event.preventDefault();
        dropdown.open = false;
        dropdown.querySelector('summary').focus();
    });

    for (const dialog of [edit]) {
        dialog.querySelectorAll('[data-dialog-close]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });
    }

    function renderEdit(page) {
        editTitle.textContent = page.dataset.title;
        page.querySelectorAll('form:has(.admin-locale-switch)').forEach((form) => form.remove());
        editBody.replaceChildren(page);
        editBody.scrollTop = 0;
        editBody.setAttribute('aria-busy', 'false');
        page.querySelector('[aria-invalid="true"]')?.focus();
    }

    const directPage = content.querySelector('[data-edit-page]');
    if (directPage) {
        directReturnUrl = directPage.dataset.returnUrl;
        renderEdit(directPage);
        edit.showModal();
        directPage.querySelector('[aria-invalid="true"]')?.focus();
    }

    document.addEventListener('click', async (event) => {
        const link = event.target.closest('a[data-edit-dialog]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ||
            link.origin !== location.origin) return;

        event.preventDefault();
        if (edit.open) return;

        editTrigger = link;
        const drawer = link.closest('#admin-nav-drawer');
        if (drawer?.open) drawer.close();

        const request = new AbortController();
        editRequest = request;
        editTitle.textContent = window.conveneTranslate('Edit');
        editBody.setAttribute('aria-busy', 'true');
        const status = document.createElement('p');
        status.setAttribute('role', 'status');
        status.textContent = window.conveneTranslate('Loading…');
        editBody.replaceChildren(status);
        edit.showModal();

        try {
            const response = await fetch(link.href, { signal: request.signal });
            if (!response.ok || response.redirected) throw new Error('Edit page unavailable');
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const page = html.querySelector('[data-edit-page]');
            if (!page) throw new Error('Missing edit form');
            if (request.signal.aborted || !edit.open) return;

            // Keep normal Laravel form submission and validation redirects on the edit URL.
            originalUrl = location.href;
            history.replaceState(history.state, '', link.href);
            renderEdit(document.adoptNode(page));

            // Re-create the form's helper scripts (photos, map location) so they run inside the dialog.
            page.querySelectorAll('script[data-venue-preview]').forEach((preview) => {
                const script = document.createElement('script');
                script.src = preview.src;
                preview.replaceWith(script);
            });
        } catch {
            if (!request.signal.aborted) location.assign(link.href);
        }
    });

    edit.addEventListener('close', () => {
        editRequest?.abort();
        if (directReturnUrl) {
            location.assign(directReturnUrl);
            return;
        }
        if (originalUrl) history.replaceState(history.state, '', originalUrl);
        originalUrl = undefined;
        editBody.replaceChildren();
        const fallback = document.querySelector('.admin-nav-toggle:not([hidden])');
        if (editTrigger?.getClientRects().length) editTrigger.focus();
        else fallback?.focus();
    });

})();
