/*
 * Space details page (public/spaces/show-navy.blade.php).
 *
 * - Top layout chips <-> Capacity radios stay in sync; a chip scrolls to its radio.
 * - All layouts and packages are listed; choosing an event type disables the ones
 *   not offered for it
 *   (PublicBookingDetailsRequest: the layout and package must support it).
 * - Packages are optional ("Space only" is the default). Choosing one may set the
 *   event type to one the package offers; it never changes the layout.
 * - Package radio "package_choice" is renamed to "package_id" on submit.
 * - Reviews "Show all", photo lightbox and package detail dialogs.
 */
(() => {
    const page = document.querySelector('[data-space-page]');
    if (!page) return;

    const form = page.querySelector('[data-booking-form]');
    const eventType = page.querySelector('[data-event-type]');
    const submit = page.querySelector('[data-booking-submit]');
    const status = page.querySelector('[data-booking-status]');
    const layoutSummary = page.querySelector('[data-layout-summary]');
    const packageSummary = page.querySelector('[data-package-summary]');
    const noPackage = page.querySelector('[data-no-package]');

    const chips = [...page.querySelectorAll('[data-layout-pick]')];
    const layoutOptions = [...page.querySelectorAll('[data-layout-option]')];
    const packages = [...page.querySelectorAll('[data-package]')];

    const radioOf = (option) => option.querySelector('input[type="radio"]');
    const typesOf = (el) => (el.dataset.eventTypes || '').split(' ').filter(Boolean);
    const eventName = () => eventType?.selectedOptions[0]?.textContent.trim() || '';
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const selectedLayout = () => layoutOptions.find((option) => radioOf(option).checked) || null;
    const layoutEmpty = page.querySelector('[data-layout-empty]');
    const layoutFilterNote = page.querySelector('[data-layout-filter-note]');
    const packageEmpty = page.querySelector('[data-package-empty]');
    const packageFilterNote = page.querySelector('[data-package-filter-note]');

    /* ---------- Layouts ---------- */
    function applyEventTypeToLayouts() {
        const type = eventType?.value || '';

        // All layouts stay listed; the ones the event type doesn't support are disabled.
        for (const option of layoutOptions) {
            const radio = radioOf(option);
            const fits = type === '' || typesOf(option).includes(type);
            const warn = option.querySelector('[data-layout-warn]');

            radio.disabled = !fits;
            option.classList.toggle('is-unavailable', !fits);
            if (!fits && radio.checked) radio.checked = false;
            if (warn) {
                warn.hidden = fits;
                warn.textContent = fits ? '' : window.conveneTranslate('Not available for :event', { event: eventName() });
            }

            const chip = chips.find((c) => c.dataset.layoutPick === radio.value);
            if (chip) {
                chip.disabled = !fits;
                chip.classList.toggle('is-unavailable', !fits);
            }
        }

        // Keep a layout selected when the previous one became unavailable.
        const enabled = layoutOptions.filter((option) => !radioOf(option).disabled);
        if (!selectedLayout() && enabled.length) radioOf(enabled[0]).checked = true;

        if (layoutEmpty) {
            layoutEmpty.hidden = enabled.length > 0;
            layoutEmpty.textContent = window.conveneTranslate('No layout of this space is available for :event.', { event: eventName() });
        }
        if (layoutFilterNote) {
            layoutFilterNote.hidden = type === '';
            layoutFilterNote.textContent = type ? window.conveneTranslate(':available of :total layouts available for :event.', { available: enabled.length, total: layoutOptions.length, event: eventName() }) : '';
        }
    }

    function syncLayoutUi() {
        const current = selectedLayout();
        const currentId = current ? radioOf(current).value : null;

        for (const option of layoutOptions) {
            option.classList.toggle('is-selected', option === current);
        }
        for (const chip of chips) {
            chip.setAttribute('aria-pressed', String(chip.dataset.layoutPick === currentId));
        }
        if (layoutSummary) {
            layoutSummary.textContent = current
                ? window.conveneTranslate(':layout · up to :count guests', { layout: current.dataset.layoutLabel, count: current.dataset.layoutCapacity })
                : 'Choose a layout';
            layoutSummary.classList.toggle('is-empty', !current);
        }
    }

    function goToLayout(id) {
        const option = layoutOptions.find((o) => radioOf(o).value === id);
        if (!option) return;
        const radio = radioOf(option);

        if (!radio.disabled) {
            radio.checked = true;
            radio.dispatchEvent(new Event('change', { bubbles: true }));
        }

        option.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
        option.classList.remove('is-flash');
        void option.offsetWidth; // restart the highlight animation
        option.classList.add('is-flash');
        radio.focus({ preventScroll: true });
    }

    chips.forEach((chip) => chip.addEventListener('click', () => goToLayout(chip.dataset.layoutPick)));

    /* ---------- Packages (optional) ----------
     * A package is linked to the owner, to spaces (package_items) and to event types.
     * It has no link to layouts. The only interaction with the layout is the existing
     * booking rule: the booking's guest count (= layout capacity) must be inside the
     * package's min–max guests. Choosing a package never changes the layout.
     */
    const packageRadio = (card) => card.querySelector('input[type="radio"]');
    const chosenPackage = () => packages.find((card) => packageRadio(card).checked) || null;
    const offersType = (card, type) => typesOf(card).includes(type);

    const packageNote = page.querySelector('[data-package-note]');
    const removePackage = page.querySelector('[data-package-remove]');
    function showPackageNote(text) {
        if (!packageNote) return;
        packageNote.textContent = text;
        packageNote.hidden = text === '';
    }

    function clearPackage() {
        packages.forEach((card) => { packageRadio(card).checked = false; });
        if (noPackage) noPackage.checked = true;
    }

    // Guest-range problem of the chosen package with the chosen layout ('' = none).
    function guestMismatch(card) {
        const layout = selectedLayout();
        if (!card || !layout) return '';
        const guests = Number(layout.dataset.layoutCapacity);
        const min = Number(card.dataset.minGuests);
        const max = Number(card.dataset.maxGuests);
        return guests < min || guests > max
            ? window.conveneTranslate(':package is for :min–:max guests, and the :layout layout holds :guests. Choose another layout or book the space only.', { package: card.dataset.packageName, min, max, layout: layout.dataset.layoutLabel, guests })
            : '';
    }

    // All packages stay listed; once an event type is chosen, the ones not offered for it are disabled.
    function applyRulesToPackages() {
        const type = eventType?.value || '';
        let available = 0;
        for (const card of packages) {
            const offered = type === '' || offersType(card, type);
            const radio = packageRadio(card);
            const warn = card.querySelector('[data-package-warn]');

            radio.disabled = !offered;
            card.classList.toggle('is-unavailable', !offered);
            if (!offered && radio.checked) clearPackage();
            if (warn) {
                warn.hidden = offered;
                warn.textContent = offered ? '' : window.conveneTranslate('Not available for :event', { event: eventName() });
            }
            if (offered) available++;
        }
        if (packageEmpty) {
            packageEmpty.hidden = type === '' || available > 0;
            packageEmpty.textContent = window.conveneTranslate('No packages are offered for :event. You can book the space only.', { event: eventName() });
        }
        if (packageFilterNote) {
            packageFilterNote.hidden = type === '' || available === 0;
            packageFilterNote.textContent = type ? window.conveneTranslate(':available of :total packages available for :event.', { available, total: packages.length, event: eventName() }) : '';
        }
        syncPackageUi();
    }

    // Choosing a package before an event type: set an event type the package offers. Never changes the layout.
    function selectPackage(card) {
        const type = eventType?.value || '';
        if (eventType && !offersType(card, type)) {
            const layout = selectedLayout();
            const types = typesOf(card);
            const next = types.find((t) => layout && offersType(layout, t)) || types[0];
            if (next) {
                eventType.value = next;
                applyEventTypeToLayouts();
                syncLayoutUi();
                showPackageNote(`Event type set to ${eventName()}, which this package is offered for.`);
            }
        } else {
            showPackageNote('');
        }
        applyRulesToPackages();
        updateSubmit();
    }

    function syncPackageUi() {
        const chosen = chosenPackage();
        page.querySelectorAll('.sd-offer').forEach((row) => {
            row.classList.toggle('is-selected', packageRadio(row).checked);
        });
        if (packageSummary) {
            packageSummary.textContent = chosen ? chosen.dataset.packageName : window.conveneTranslate('Space only (no package)');
            packageSummary.classList.toggle('is-empty', !chosen);
        }
        if (removePackage) removePackage.hidden = !chosen;
    }

    removePackage?.addEventListener('click', () => {
        clearPackage();
        showPackageNote('');
        applyRulesToPackages();
        updateSubmit();
    });

    /* ---------- Booking readiness ---------- */
    function updateSubmit() {
        if (!submit) return;
        const hasType = Boolean(eventType?.value);
        const hasLayout = Boolean(selectedLayout());
        const mismatch = guestMismatch(chosenPackage());
        submit.disabled = !(hasType && hasLayout) || mismatch !== '';

        if (status) {
            status.textContent = eventType?.disabled ? '' : !hasType
                ? window.conveneTranslate('Select an event type to continue.')
                : !hasLayout
                    ? (layoutOptions.some((o) => !radioOf(o).disabled)
                        ? window.conveneTranslate('Choose a layout in the Capacity section.')
                        : window.conveneTranslate('No layout of this space is offered for :event.', { event: eventName() }))
                    : mismatch;
            status.hidden = status.textContent === '';
        }
    }

    function refresh() {
        applyEventTypeToLayouts();
        syncLayoutUi();
        applyRulesToPackages();
        updateSubmit();
    }

    eventType?.addEventListener('change', () => {
        // The user picked an event type the chosen package isn't offered for: drop the package.
        const chosen = chosenPackage();
        if (chosen && eventType.value !== '' && !offersType(chosen, eventType.value)) {
            clearPackage();
            showPackageNote(window.conveneTranslate(':package was removed: it isn\'t offered for :event.', { package: chosen.dataset.packageName, event: eventName() }));
        } else {
            showPackageNote('');
        }
        refresh();
    });

    page.addEventListener('change', (event) => {
        if (event.target.name === 'space_layout_id') {
            syncLayoutUi();
            updateSubmit();
        }
        if (event.target.name === 'package_choice') {
            const card = event.target.closest('[data-package]');
            if (card) selectPackage(card);
            else { showPackageNote(''); syncPackageUi(); updateSubmit(); }
        }
    });

    form?.addEventListener('formdata', ({ formData }) => {
        const packageId = formData.get('package_choice');
        formData.delete('package_choice');
        if (packageId) formData.set('package_id', packageId);
    });

    refresh();

    /* ---------- Reviews ---------- */
    const reviewsToggle = page.querySelector('[data-reviews-toggle]');
    reviewsToggle?.addEventListener('click', () => {
        const expand = reviewsToggle.getAttribute('aria-expanded') !== 'true';
        page.querySelectorAll('[data-review-extra]').forEach((review) => { review.hidden = !expand; });
        reviewsToggle.setAttribute('aria-expanded', String(expand));
        reviewsToggle.textContent = expand ? reviewsToggle.dataset.labelLess : reviewsToggle.dataset.labelMore;
        if (!expand) document.getElementById('reviews')?.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth' });
    });

    const mainPhoto = page.querySelector('.sd-gallery__photo img');
    page.querySelectorAll('[data-space-thumb]').forEach((thumb) => {
        thumb.addEventListener('click', () => {
            if (!mainPhoto) return;
            mainPhoto.src = thumb.dataset.spaceThumb;
            mainPhoto.alt = thumb.dataset.photoAlt;
            const opener = mainPhoto.closest('[data-gallery-open]');
            opener.dataset.galleryOpen = thumb.dataset.photoIndex;
            opener.setAttribute('aria-label', thumb.getAttribute('aria-label'));
            page.querySelectorAll('[data-space-thumb]').forEach((item) => {
                item.setAttribute('aria-pressed', String(item === thumb));
            });
        });
    });

    /* ---------- Dialogs: photos + package details ---------- */
    const gallery = page.querySelector('[data-gallery-dialog]');
    page.querySelectorAll('[data-gallery-open]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!gallery) return;
            gallery.showModal();
            document.getElementById(`sd-photo-${button.dataset.galleryOpen}`)?.scrollIntoView({ block: 'start' });
        });
    });

    page.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-dialog-open]');
        if (opener) document.getElementById(opener.dataset.dialogOpen)?.showModal();

        const closer = event.target.closest('[data-dialog-close]');
        if (closer) closer.closest('dialog')?.close();

        // Click on the backdrop closes a dialog.
        if (event.target instanceof HTMLDialogElement) {
            const box = event.target.getBoundingClientRect();
            const outside = event.clientX < box.left || event.clientX > box.right
                || event.clientY < box.top || event.clientY > box.bottom;
            if (outside) event.target.close();
        }
    });
})();
