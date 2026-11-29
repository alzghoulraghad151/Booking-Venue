(() => {
    const list = document.querySelector('.cv-data-list');
    const form = list?.querySelector('[data-live-filters]');
    if (!form || !window.fetch || !window.AbortController) return;
    form.dataset.enhanced = 'true';
    const reset = form.querySelector('[data-filter-reset]');
    const feedback = form.querySelector('[data-filter-feedback]');
    const controls = [...form.querySelectorAll('input[name], select[name]')];
    let request;
    let sequence = 0;
    let timer;
    function syncReset() { reset.hidden = !controls.some(control => control.value.trim() !== ''); }
    function filterUrl() {
        const url = new URL(form.action);
        for (const [name, value] of new FormData(form)) {
            if (typeof value === 'string' && value.trim()) url.searchParams.set(name, value.trim());
        }
        return url;
    }
    async function update(url, historyMode = 'replace', focusPage = false) {
        clearTimeout(timer);
        request?.abort();
        request = new AbortController();
        const current = ++sequence;
        list.setAttribute('aria-busy', 'true');
        feedback.textContent = window.conveneTranslate('Updating results…');
        syncReset();
        try {
            const response = await fetch(url, {
                signal: request.signal,
                credentials: 'same-origin',
                headers: {'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest'},
            });
            if (!response.ok || response.redirected) throw new Error('Results could not be loaded.');
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const incoming = html.querySelector('.cv-data-list');
            const incomingForm = incoming?.querySelector('[data-live-filters]');
            if (!incoming || !incomingForm) throw new Error('Unexpected response.');
            if (current !== sequence) return;
            const focused = document.activeElement;
            const keepFocus = form.contains(focused);
            const caret = keepFocus && focused.type === 'search' ? [focused.selectionStart, focused.selectionEnd] : null;
            incomingForm.replaceWith(form);
            list.replaceChildren(...incoming.childNodes);
            if (keepFocus) {
                focused.focus({preventScroll: true});
                if (caret) focused.setSelectionRange(...caret);
            }
            if (historyMode === 'push') history.pushState({}, '', url);
            else if (historyMode === 'replace') history.replaceState({}, '', url);
            const summary = list.querySelector('.admin-pagination p')?.textContent;
            feedback.textContent = summary || window.conveneTranslate('Results updated.');
            list.querySelectorAll('[data-review-comment]').forEach(link => link.setAttribute('aria-haspopup', 'dialog'));
            if (focusPage) {
                const page = list.querySelector('.admin-pagination [aria-current="page"]');
                page?.setAttribute('tabindex', '-1');
                page?.focus({preventScroll: true});
            }
        } catch (error) {
            if (error.name !== 'AbortError' && current === sequence) {
                feedback.textContent = window.conveneTranslate('Could not update results. Press Enter to retry or reload the page.');
                form.dataset.failed = 'true';
            }
        } finally {
            if (current === sequence) list.setAttribute('aria-busy', 'false');
        }
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        update(filterUrl());
    });
    form.addEventListener('input', event => {
        if (!event.target.matches('input[type="search"]') || event.isComposing) return;
        // Invalidate an in-flight response as soon as the input changes.
        request?.abort();
        sequence++;
        clearTimeout(timer);
        syncReset();
        timer = setTimeout(() => update(filterUrl()), 350);
    });
    form.addEventListener('compositionend', event => {
        if (event.target.matches('input[type="search"]')) {
            clearTimeout(timer);
            timer = setTimeout(() => update(filterUrl()), 350);
        }
    });
    form.addEventListener('change', event => {
        if (event.target.matches('select, input[type="date"]')) update(filterUrl());
    });
    reset.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        controls.forEach(control => control.value = '');
        update(new URL(form.action));
    });
    list.addEventListener('click', event => {
        const link = event.target.closest('.admin-pagination a');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        update(new URL(link.href), 'push', true);
    });
    window.addEventListener('popstate', () => {
        const parameters = new URLSearchParams(location.search);
        controls.forEach(control => control.value = parameters.get(control.name) || '');
        update(new URL(location.href), 'none');
    });
    syncReset();
})();
