(() => {
    const form = document.querySelector('[data-availability-url]');
    if (!form) return;

    const date = form.querySelector('input[name="date"]');
    const start = form.querySelector('input[name="start_time"]');
    const end = form.querySelector('input[name="end_time"]');
    const status = form.querySelector('[data-availability-status]');
    const retry = form.querySelector('[data-availability-retry]');
    const submitButtons = Array.from(form.elements).filter((element) => element.type === 'submit');
    const translate = window.conveneTranslate;
    let booked = null;
    let request;

    function minutes(value) {
        if (!value) return null;
        const [hour, minute] = value.split(':').map(Number);
        return hour * 60 + minute;
    }

    function timeLabel(value) {
        return [Math.floor(value / 60), value % 60].map((part) => String(part).padStart(2, '0')).join(':');
    }

    function allowsRange(from, to) {
        return booked !== null && from !== null && to !== null && to < 1440 && to - from >= 60
            && !booked.some(([busyFrom, busyTo]) => from < busyTo && to > busyFrom);
    }

    const pickers = Array.from(form.querySelectorAll('[data-time-field]'), (field) => {
        const input = field.querySelector('input[type="time"]');
        const picker = field.querySelector('[data-time-picker]');
        const trigger = picker.querySelector('[data-time-trigger]');
        const panel = picker.querySelector('[data-time-panel]');
        const display = picker.querySelector('[data-time-display]');
        const hour = panel.querySelector('[data-time-unit="hour"]');
        const minute = panel.querySelector('[data-time-unit="minute"]');
        const hours = Array.from(hour.querySelectorAll('input'));
        const minutesOfHour = Array.from(minute.querySelectorAll('input'));
        const checked = (unit) => unit.querySelector('input:checked');
        const allowed = input === start
            ? (value) => allowsRange(value, value + 60)
            : (value) => allowsRange(minutes(start.value), value);

        function syncDisplay() {
            display.textContent = input.value || '--:--';
        }

        function close(restoreFocus = false) {
            panel.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (restoreFocus) trigger.focus();
        }

        function scrollToChoice(choice) {
            const row = choice.closest('label');
            const list = row.parentElement;
            if (row.offsetTop < list.scrollTop || row.offsetTop + row.offsetHeight > list.scrollTop + list.clientHeight) {
                list.scrollTop = row.offsetTop - (list.clientHeight - row.offsetHeight) / 2;
            }
        }

        function updateMinutes(preferred) {
            const selectedHour = Number(checked(hour).value) * 60;
            for (const choice of minutesOfHour) {
                choice.disabled = !allowed(selectedHour + Number(choice.value));
            }
            const selected = minutesOfHour.find((choice) => !choice.disabled && choice.value === preferred)
                ?? minutesOfHour.find((choice) => !choice.disabled);
            selected.checked = true;
            return selected;
        }

        trigger.addEventListener('click', () => {
            if (!panel.hidden) {
                close();
                return;
            }

            const [hours, minutes] = (input.value || '00:00').split(':');
            const hourChoice = hour.querySelector(`[value="${hours}"]:enabled`) ?? hour.querySelector('input:enabled');
            if (!hourChoice) return;
            hourChoice.checked = true;
            const minuteChoice = updateMinutes(minutes);
            panel.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            scrollToChoice(hourChoice);
            scrollToChoice(minuteChoice);
            requestAnimationFrame(() => {
                if (!panel.hidden) hourChoice.focus({ preventScroll: true });
            });
        });

        panel.addEventListener('change', (event) => {
            if (hour.contains(event.target)) scrollToChoice(updateMinutes(checked(minute)?.value));
            scrollToChoice(event.target);
        });
        panel.querySelector('[data-time-apply]').addEventListener('click', () => {
            const value = `${checked(hour).value}:${checked(minute).value}`;
            if (!allowed(minutes(value))) return;
            input.value = value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            close(true);
        });

        field.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !panel.hidden) {
                event.preventDefault();
                close(true);
            }
        });
        document.addEventListener('focusin', (event) => {
            if (!panel.hidden && event.target.tabIndex >= 0 && !field.contains(event.target)) close();
        });
        document.addEventListener('pointerdown', (event) => {
            if (!panel.hidden && !field.contains(event.target)) close();
        });
        input.addEventListener('input', syncDisplay);
        input.form.addEventListener('reset', () => requestAnimationFrame(syncDisplay));

        syncDisplay();
        input.hidden = true;
        field.querySelector('label').htmlFor = trigger.id;
        picker.hidden = false;

        return () => {
            for (const choice of hours) {
                const first = Number(choice.value) * 60;
                choice.disabled = !minutesOfHour.some((item) => allowed(first + Number(item.value)));
            }
            trigger.disabled = hours.every((choice) => choice.disabled);
            if (!panel.hidden) close();
        };
    });

    function clear(input) {
        if (!input.value) return;
        input.value = '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function syncAvailability() {
        if (booked !== null) {
            const from = minutes(start.value);
            if (!allowsRange(from, from === null ? null : from + 60)) clear(start);
            if (!allowsRange(minutes(start.value), minutes(end.value))) clear(end);
        }
        pickers.forEach((refresh) => refresh());
        const ready = allowsRange(minutes(start.value), minutes(end.value));
        submitButtons.forEach((button) => { button.disabled = !ready; });
    }

    async function loadAvailability() {
        request?.abort();
        booked = null;
        retry.hidden = true;
        status.hidden = false;
        syncAvailability();
        if (!date.value) {
            status.textContent = translate('Choose a date to see booked times.');
            return;
        }

        const current = new AbortController();
        request = current;
        status.textContent = translate('Checking booked times…');
        const url = new URL(form.dataset.availabilityUrl);
        url.searchParams.set('date', date.value);

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: current.signal,
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Availability unavailable');
            const data = await response.json();
            if (current.signal.aborted) return;

            booked = data.booked;
            const times = booked.map(([from, to]) => `${timeLabel(from)}–${timeLabel(to)}`).join(' · ');
            status.textContent = times
                ? translate('Already booked · :times', { times })
                : translate('No confirmed bookings for this date.');
            syncAvailability();
        } catch {
            if (current.signal.aborted) return;
            status.textContent = translate('Could not load booked times. Try again.');
            retry.hidden = false;
        }
    }

    date.addEventListener('change', loadAvailability);
    retry.addEventListener('click', loadAvailability);
    start.addEventListener('change', syncAvailability);
    end.addEventListener('change', syncAvailability);
    form.addEventListener('submit', (event) => {
        if (!allowsRange(minutes(start.value), minutes(end.value))) event.preventDefault();
    });
    loadAvailability();
})();
