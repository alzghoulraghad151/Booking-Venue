// Owner venue form: helpers for the map location (owner/venues/_fields).
// The latitude / longitude inputs stay the real form fields; this script only fills them
// from a pasted Google Maps link, pasted coordinates or the browser's location, and shows
// a live preview of what guests will see. Runs once per form (also inside the edit dialog).
(() => {
    const box = document.querySelector('[data-venue-location]');
    if (!box || box.dataset.ready) return;
    box.dataset.ready = 'true';

    const form = box.closest('form');
    const lat = box.querySelector('#latitude');
    const lng = box.querySelector('#longitude');
    const street = box.querySelector('#street_address');
    const city = form?.querySelector('#address');
    const paste = box.querySelector('[data-location-paste]');
    const preview = box.querySelector('[data-location-preview]');
    const map = box.querySelector('[data-location-map]');
    const status = box.querySelector('[data-location-status]');
    const finder = box.querySelector('[data-location-finder]');

    finder.hidden = false;
    preview.hidden = false;

    // Roughly the borders of Jordan, used only for a warning.
    const JORDAN = { minLat: 29.1, maxLat: 33.4, minLng: 34.8, maxLng: 39.4 };
    const round = (value) => String(Math.round(value * 1e7) / 1e7);

    function readPair(text) {
        const value = decodeURIComponent((text || '').trim());
        if (!value) return null;

        const patterns = [
            /!3d(-?\d{1,2}(?:\.\d+)?)!4d(-?\d{1,3}(?:\.\d+)?)/,                  // the place itself in a /maps/place/ link
            /[?&](?:q|query|ll|destination|center)=(-?\d{1,2}(?:\.\d+)?),\s*(-?\d{1,3}(?:\.\d+)?)/,
            /@(-?\d{1,2}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)/,                       // the map centre
            /^\s*\(?\s*(-?\d{1,2}(?:\.\d+)?)\s*[,\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*\)?\s*$/, // "31.96, 35.90"
        ];
        for (const pattern of patterns) {
            const match = value.match(pattern);
            if (match) {
                const pair = [parseFloat(match[1]), parseFloat(match[2])];
                if (Math.abs(pair[0]) <= 90 && Math.abs(pair[1]) <= 180) return pair;
            }
        }
        return null;
    }

    function setPin(pair) {
        lat.value = pair ? round(pair[0]) : '';
        lng.value = pair ? round(pair[1]) : '';
        [lat, lng].forEach((input) => {
            input.removeAttribute('aria-invalid');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    let timer;
    function render() {
        const la = parseFloat(lat.value);
        const ln = parseFloat(lng.value);
        const hasPin = Number.isFinite(la) && Number.isFinite(ln);
        const place = [street.value.trim(), city?.value, 'Jordan'].filter(Boolean).join(', ');
        const query = hasPin ? `${la},${ln}` : place;
        const zoom = hasPin ? 16 : (street.value.trim() ? 14 : 11);

        if (!hasPin && (lat.value || lng.value)) {
            status.textContent = window.conveneTranslate('Enter both latitude and longitude to place the pin.');
        } else if (hasPin && (la < JORDAN.minLat || la > JORDAN.maxLat || ln < JORDAN.minLng || ln > JORDAN.maxLng)) {
            status.textContent = window.conveneTranslate('This pin is outside Jordan. Check that latitude and longitude are not swapped.');
        } else if (hasPin) {
            status.textContent = window.conveneTranslate('Guests will see a pin at :latitude, :longitude.', { latitude: la.toFixed(5), longitude: ln.toFixed(5) });
        } else {
            status.textContent = city?.value
                ? window.conveneTranslate('No pin yet. Guests will see an approximate area around this address.')
                : window.conveneTranslate('Choose the city or set a pin to preview the map.');
        }
        box.classList.toggle('has-pin', hasPin);

        const src = query && query !== 'Jordan'
            ? `https://maps.google.com/maps?q=${encodeURIComponent(query)}&z=${zoom}&output=embed`
            : '';
        if (map.dataset.src !== src) {
            map.dataset.src = src;
            if (src) map.src = src; else map.removeAttribute('src');
        }
    }
    const later = () => { clearTimeout(timer); timer = setTimeout(render, 500); };

    box.querySelector('[data-location-apply]').addEventListener('click', () => {
        const text = paste.value.trim();
        if (/^https?:\/\/(maps\.app\.goo\.gl|goo\.gl)\//i.test(text)) {
            status.textContent = window.conveneTranslate('Short share links can\'t be read. Open the link, then copy the full address bar link or the coordinates.');
            return;
        }
        const pair = readPair(text);
        if (!pair) {
            status.textContent = window.conveneTranslate('No coordinates found. Paste a Google Maps link or numbers like 31.9686, 35.9010.');
            paste.focus();
            return;
        }
        setPin(pair);
        paste.value = '';
        render();
    });
    paste.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            box.querySelector('[data-location-apply]').click();
        }
    });

    const here = box.querySelector('[data-location-here]');
    if (!('geolocation' in navigator)) here.hidden = true;
    here.addEventListener('click', () => {
        status.textContent = window.conveneTranslate('Finding your location…');
        here.disabled = true;
        navigator.geolocation.getCurrentPosition((position) => {
            here.disabled = false;
            setPin([position.coords.latitude, position.coords.longitude]);
            render();
        }, () => {
            here.disabled = false;
            status.textContent = window.conveneTranslate('Your location is not available. Allow location access or paste the coordinates.');
        }, { enableHighAccuracy: true, timeout: 10000 });
    });

    box.querySelector('[data-location-clear]').addEventListener('click', () => {
        setPin(null);
        render();
    });

    [lat, lng, street].forEach((input) => input.addEventListener('input', later));
    city?.addEventListener('change', render);
    render();
})();
