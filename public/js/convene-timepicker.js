(() => {
    document.querySelectorAll('[data-time-field]').forEach((field) => {
        const input = field.querySelector('input[type="time"]');
        const picker = field.querySelector('[data-time-picker]');
        const trigger = picker.querySelector('[data-time-trigger]');
        const panel = picker.querySelector('[data-time-panel]');
        const display = picker.querySelector('[data-time-display]');
        const hour = panel.querySelector('[data-time-unit="hour"]');
        const minute = panel.querySelector('[data-time-unit="minute"]');
        const checked = (unit) => unit.querySelector('input:checked');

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

        trigger.addEventListener('click', () => {
            if (!panel.hidden) {
                close();
                return;
            }

            const [hours, minutes] = (input.value || '00:00').split(':');
            const hourChoice = hour.querySelector(`[value="${hours}"]`);
            const minuteChoice = minute.querySelector(`[value="${minutes}"]`);
            hourChoice.checked = true;
            minuteChoice.checked = true;
            panel.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            scrollToChoice(hourChoice);
            scrollToChoice(minuteChoice);
            requestAnimationFrame(() => {
                if (!panel.hidden) hourChoice.focus({ preventScroll: true });
            });
        });

        panel.addEventListener('change', (event) => scrollToChoice(event.target));
        panel.querySelector('[data-time-apply]').addEventListener('click', () => {
            input.value = `${checked(hour).value}:${checked(minute).value}`;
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
    });
})();
