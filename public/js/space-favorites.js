function showFavoriteError() {
    let region = document.querySelector('.convene-toasts');
    if (!region) {
        region = document.createElement('aside');
        region.className = 'convene-toasts';
        region.setAttribute('aria-label', 'Notifications');
        document.body.append(region);
    }
    if (region.querySelector('[data-favorite-error]')) return;

    const toast = document.createElement('div');
    toast.className = 'convene-toast convene-toast--error';
    toast.setAttribute('role', 'alert');
    toast.setAttribute('data-favorite-error', '');

    const message = document.createElement('span');
    message.textContent = 'Could not update your favorites. Please try again.';
    const dismiss = document.createElement('button');
    dismiss.type = 'button';
    dismiss.textContent = '×';
    dismiss.setAttribute('aria-label', 'Dismiss notification');
    dismiss.addEventListener('click', () => toast.remove());
    toast.append(message, dismiss);
    region.append(toast);
}

document.querySelectorAll('.place-card__favorite-form').forEach((form) => {
    const button = form.querySelector('button[type="submit"]');
    let pending = false;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (pending) return;

        pending = true;
        button.setAttribute('aria-disabled', 'true');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
            });

            if (!response.ok) throw new Error('Favorite request failed');
            const { is_favorite: isFavorite } = await response.json();
            if (typeof isFavorite !== 'boolean') throw new Error('Missing favorite state');

            button.classList.toggle('is-active', isFavorite);
            button.setAttribute('aria-pressed', String(isFavorite));
            button.setAttribute('aria-label', isFavorite ? 'Remove from favorites' : 'Add to favorites');
        } catch {
            showFavoriteError();
        } finally {
            pending = false;
            button.removeAttribute('aria-disabled');
        }
    });
});
