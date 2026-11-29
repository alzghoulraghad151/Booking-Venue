(() => {
    const editor = document.querySelector('[data-venue-photos]');
    if (!editor || editor.dataset.ready) return;
    editor.dataset.ready = 'true';

    const picker = editor.querySelector('#venue-photos');
    const gallery = editor.querySelector('[data-photo-cards]');
    const status = editor.querySelector('[data-photo-status]');
    const photos = Array.from(gallery.querySelectorAll('[data-saved-photo]'), (card) => ({
        id: card.dataset.savedPhoto,
        url: card.querySelector('img').src,
        primary: card.querySelector('input').checked,
    }));

    let primary = photos.find((photo) => photo.primary) || photos[0];
    const formDataFiles = () => {
        const files = new DataTransfer();
        photos.filter((photo) => photo.file).forEach((photo) => files.items.add(photo.file));
        picker.files = files.files;
    };

    function notify(message) {
        status.textContent = message;
        status.hidden = !message;
    }

    function valid(file) {
        return ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) &&
            file.size <= 2 * 1024 * 1024;
    }

    function remove(photo) {
        if (photo.id) {
            const marker = document.createElement('input');
            marker.type = 'hidden';
            marker.name = 'removed_images[]';
            marker.value = photo.id;
            editor.append(marker);
        } else {
            URL.revokeObjectURL(photo.url);
        }
        photos.splice(photos.indexOf(photo), 1);
        if (primary === photo) primary = photos[0];
    }

    function render(focusPrimary = false) {
        formDataFiles();
        const uploads = photos.filter((photo) => photo.file);
        gallery.replaceChildren(...photos.map((photo, index) => {
            const photoLabel = 'venue photo ' + (index + 1);
            const card = document.createElement('figure');
            const image = document.createElement('img');
            image.src = photo.url;
            image.alt = 'Venue photo ' + (index + 1);
            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'venue-photo-remove';
            removeButton.setAttribute('aria-label', window.conveneTranslate('Remove :photo', { photo: photoLabel }));
            removeButton.textContent = '×';
            removeButton.addEventListener('click', () => {
                if (photos.length <= 1) return;
                remove(photo);
                notify('');
                render(true);
            });
            removeButton.disabled = photos.length <= 1;
            removeButton.title = removeButton.disabled ? 'Keep at least one photo' : 'Remove photo';

            const label = document.createElement('label');
            label.className = 'venue-photo-choice';
            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'primary_image';
            radio.setAttribute('aria-label', window.conveneTranslate('Make :photo primary', { photo: photoLabel }));
            radio.value = photo.id ? 'saved:' + photo.id : 'new:' + uploads.indexOf(photo);
            radio.checked = primary === photo;
            radio.addEventListener('change', () => { primary = photo; });
            const badge = document.createElement('span');
            badge.className = 'venue-photo-badge';
            badge.setAttribute('aria-hidden', 'true');
            const choose = document.createElement('span');
            choose.textContent = window.conveneTranslate('Make primary');
            const selected = document.createElement('span');
            selected.textContent = window.conveneTranslate('✓ Primary');
            badge.append(choose, selected);
            label.append(radio, image, badge);
            card.append(label, removeButton);
            return card;
        }));
        if (focusPrimary) gallery.querySelector('input:checked')?.focus();
    }

    picker.addEventListener('click', () => { picker.value = ''; });
    picker.addEventListener('cancel', formDataFiles);
    editor.closest('form').addEventListener('submit', formDataFiles);
    picker.addEventListener('change', () => {
        const files = Array.from(picker.files);
        if (photos.length + files.length > 3) {
            notify('A venue can have up to three photos. Remove a photo to make room.');
        } else if (!files.every(valid)) {
            notify('Choose JPEG, PNG or WebP photos up to 2 MB each.');
        } else {
            photos.push(...files.map((file) => ({ file, url: URL.createObjectURL(file) })));
            primary ||= photos[0];
            notify('');
        }
        render();
    });

    const dialog = editor.closest('dialog');
    dialog?.addEventListener('close', () => {
        photos.filter((photo) => photo.file).forEach((photo) => URL.revokeObjectURL(photo.url));
    }, { once: true });

    render();
})();
