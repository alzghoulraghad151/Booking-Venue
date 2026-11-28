document.querySelectorAll('[data-copy-reference]').forEach(button => {
    const cell = button.closest('td');
    const status = cell.querySelector('[role="status"]');
    const fallback = cell.querySelector('.ob-reference-fallback');

    button.addEventListener('click', async () => {
        status.textContent = '';
        try {
            await navigator.clipboard.writeText(fallback.value);
            fallback.hidden = true;
            status.textContent = 'Reference copied';
        } catch {
            fallback.hidden = false;
            fallback.focus();
            fallback.select();
            status.textContent = 'Select and copy the reference';
        }
    });
});
