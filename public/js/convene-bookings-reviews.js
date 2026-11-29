/* Convene · My bookings reviews
   "Waiting for your review" bar + a side panel to write (or read) a review.
   Publishing posts to the existing my-bookings.reviews.store route; the page reloads
   with the result, so the bar moves on to the next booking that waits for a review. */
(() => {
    const root = document.querySelector('[data-ledger]');
    const dataEl = document.getElementById('nbr-data');
    const panel = root?.querySelector('[data-review-panel]');
    if (!root || !dataEl || !panel) return;

    let data;
    try { data = JSON.parse(dataEl.textContent); } catch { return; }
    const reviews = data.reviews || {};
    const words = data.words || {};
    const waiting = (data.waiting || []).map(String);

    const $ = (s, el = panel) => el.querySelector(s);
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
        }, 3200);
    }

    // A success flash from the server (review published or deleted) is shown as a toast.
    const flash = root.querySelector('[data-toast-source]');
    if (flash) {
        flash.hidden = true;
        showToast(flash.textContent.trim());
    }

    /* ---------------- Side panel ---------------- */
    const form = $('[data-rp-form]');
    const read = $('[data-rp-read]');
    const stars = [...panel.querySelectorAll('[data-rp-star]')];
    const ratingInput = $('[data-rp-rating]');
    const word = $('[data-rp-word]');
    const comment = $('[data-rp-comment]');
    const count = $('[data-rp-count]');
    const publish = $('[data-rp-publish]');
    let opener = null;

    function paint(n, cls) {
        stars.forEach((s) => s.classList.toggle(cls, Number(s.dataset.rpStar) <= n));
    }
    function setRating(n) {
        ratingInput.value = n ? String(n) : '';
        paint(n, 'is-on');
        stars.forEach((s) => s.setAttribute('aria-checked', String(Number(s.dataset.rpStar) === n)));
        word.textContent = n ? words[n] : window.conveneTranslate('Choose a rating');
        publish.disabled = !n;
    }
    stars.forEach((s) => {
        s.addEventListener('mouseenter', () => { paint(Number(s.dataset.rpStar), 'is-hover'); word.textContent = words[s.dataset.rpStar]; });
        s.addEventListener('mouseleave', () => { paint(0, 'is-hover'); word.textContent = ratingInput.value ? words[ratingInput.value] : window.conveneTranslate('Choose a rating'); });
        s.addEventListener('click', () => setRating(Number(s.dataset.rpStar)));
    });
    // Arrow keys move the rating like a radio group.
    panel.querySelector('.nbr-stars')?.addEventListener('keydown', (e) => {
        if (!['ArrowRight', 'ArrowLeft', 'ArrowUp', 'ArrowDown'].includes(e.key)) return;
        e.preventDefault();
        const rtl = document.documentElement.dir === 'rtl';
        const up = e.key === 'ArrowUp' || (e.key === 'ArrowRight') !== rtl;
        const n = Math.min(5, Math.max(1, Number(ratingInput.value || 0) + (up ? 1 : -1)));
        setRating(n);
        stars[n - 1].focus();
    });
    comment.addEventListener('input', () => { count.textContent = String(comment.value.length); });

    function fillHeader(item) {
        $('[data-rp-meta]').textContent = [item.date, item.city].filter(Boolean).join(' · ');
        $('[data-rp-space]').textContent = item.space || '';
        $('[data-rp-venue]').textContent = item.venue || '';
    }

    function openWrite(id, star) {
        const item = reviews[id];
        if (!item) return;
        opener = document.activeElement;
        fillHeader(item);
        form.hidden = false;
        read.hidden = true;
        form.action = item.storeUrl;
        comment.value = '';
        count.textContent = '0';
        setRating(star || 0);
        panel.showModal();
        (star ? comment : stars[0]).focus();
    }

    function openRead(id) {
        const item = reviews[id];
        if (!item?.review) return;
        opener = document.activeElement;
        fillHeader(item);
        form.hidden = true;
        read.hidden = false;
        const r = item.review;
        panel.querySelectorAll('[data-rp-read-star]').forEach((el) => {
            el.classList.toggle('is-on', Number(el.dataset.rpReadStar) <= r.rating);
        });
        $('[data-rp-read-stars]').setAttribute('aria-label', window.conveneTranslate('Rated :r out of 5', { r: r.rating }));
        $('[data-rp-read-word]').textContent = words[r.rating] || '';
        const quote = $('[data-rp-read-comment]');
        quote.textContent = r.comment || '';
        quote.hidden = !r.comment;
        $('[data-rp-read-date]').textContent = r.published ? `Published ${r.published}` : '';
        $('[data-rp-delete]').action = item.deleteUrl;
        panel.showModal();
        $('.nbr-done').focus();
    }

    panel.querySelectorAll('[data-rp-close]').forEach((b) => b.addEventListener('click', () => panel.close()));
    // Click on the scrim (outside the panel box) closes it.
    panel.addEventListener('click', (e) => {
        if (e.target !== panel) return;
        const r = panel.getBoundingClientRect();
        if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) panel.close();
    });
    // Keep Tab inside the panel.
    panel.addEventListener('keydown', (e) => {
        if (e.key !== 'Tab') return;
        const f = [...panel.querySelectorAll('button:not([disabled]), textarea, a[href], input:not([type="hidden"])')].filter((el) => el.offsetParent !== null);
        if (!f.length) return;
        if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    });
    panel.addEventListener('close', () => {
        paint(0, 'is-hover');
        if (opener && document.contains(opener)) opener.focus();
    });
    form.addEventListener('submit', (e) => {
        if (!ratingInput.value) { e.preventDefault(); return; }
        publish.disabled = true;
    });

    // Row buttons (and the same buttons inside the details dialog).
    root.addEventListener('click', (e) => {
        const write = e.target.closest('[data-review-open]');
        const view = e.target.closest('[data-review-view]');
        if (write) { e.stopPropagation(); openWrite(write.dataset.reviewOpen); }
        if (view) { e.stopPropagation(); openRead(view.dataset.reviewView); }
    });

    /* ---------------- Waiting bar ---------------- */
    const bar = root.querySelector('[data-review-bar]');
    if (!bar || !waiting.length) return;

    const laterKey = 'convene-review-later';
    let later = false;
    try { later = sessionStorage.getItem(laterKey) === '1'; } catch { /* ignore */ }
    const current = waiting[0];
    const item = reviews[current];
    if (item) {
        bar.querySelector('[data-review-bar-sub]').textContent = [item.space, [item.venue, item.city].filter(Boolean).join(', '), item.date].filter(Boolean).join(' · ');
    }

    const barStars = [...bar.querySelectorAll('[data-bar-star]')];
    barStars.forEach((s) => {
        s.addEventListener('mouseenter', () => barStars.forEach((x) => x.classList.toggle('is-hover', Number(x.dataset.barStar) <= Number(s.dataset.barStar))));
        s.addEventListener('mouseleave', () => barStars.forEach((x) => x.classList.remove('is-hover')));
        s.addEventListener('click', () => openWrite(current, Number(s.dataset.barStar)));
    });
    bar.querySelector('[data-review-bar-open]')?.addEventListener('click', () => openWrite(current, 0));
    bar.querySelector('[data-review-later]')?.addEventListener('click', () => {
        later = true;
        try { sessionStorage.setItem(laterKey, '1'); } catch { /* ignore */ }
        update();
        showToast("We'll remind you next time");
    });

    // Shown on the All and Completed filters only.
    const tabs = [...root.querySelectorAll('[data-filter]')];
    function update() {
        const active = tabs.find((t) => t.getAttribute('aria-selected') === 'true')?.dataset.filter || 'all';
        bar.hidden = later || !item || !['all', 'completed'].includes(active);
    }
    tabs.forEach((t) => t.addEventListener('click', () => setTimeout(update, 0)));
    update();
})();
