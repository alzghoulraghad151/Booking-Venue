/* ==========================================================================
   Convene date picker
   Enhances <input type="date" data-datepicker> into a Convene-styled calendar.
   - The same input keeps its name and submits the same Y-m-d value; it only
     becomes type="hidden". Without JavaScript the native date field stays.
   - Respects min / max; "today" comes from data-today (the server's Amman date).
   - Keyboard: arrows (day / week), PageUp/PageDown (month, +Shift: year),
     Home/End (start / end of week), Enter/Space (select), Esc (close).
   ========================================================================== */
(function () {
    'use strict';

    var WEEK_START = 6; // Saturday, as in Jordan
    var DAY_NAMES = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    var rtl = document.documentElement.dir === 'rtl';
    var arabic = document.documentElement.lang === 'ar';
    var dateFormat = new Intl.DateTimeFormat('ar-JO', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    var shortDateFormat = new Intl.DateTimeFormat('ar-JO', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
    var monthFormat = new Intl.DateTimeFormat('ar-JO', { month: 'long', year: 'numeric' });
    var weekdayFormat = new Intl.DateTimeFormat('ar-JO', { weekday: 'long' });
    var narrowWeekdayFormat = new Intl.DateTimeFormat('ar-JO', { weekday: 'narrow' });
    var dayFormat = new Intl.NumberFormat('ar-JO');

    function parse(value) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
        if (!m) return null;
        var d = new Date(+m[1], +m[2] - 1, +m[3], 12);
        return d.getMonth() === +m[2] - 1 ? d : null;
    }
    function ymd(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    function addDays(d, n) { return new Date(d.getFullYear(), d.getMonth(), d.getDate() + n, 12); }
    function addMonths(d, n) {
        var last = new Date(d.getFullYear(), d.getMonth() + n + 1, 0, 12).getDate();
        return new Date(d.getFullYear(), d.getMonth() + n, Math.min(d.getDate(), last), 12);
    }
    function sameDay(a, b) { return !!a && !!b && ymd(a) === ymd(b); }
    function longLabel(d) { return arabic ? dateFormat.format(d) : DAY_NAMES[d.getDay()] + ', ' + d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear(); }
    function shortLabel(d) { return arabic ? shortDateFormat.format(d) : DAY_NAMES[d.getDay()].slice(0, 3) + ', ' + d.getDate() + ' ' + MONTHS[d.getMonth()].slice(0, 3) + ' ' + d.getFullYear(); }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text != null) node.textContent = text;
        return node;
    }
    var ICON = {
        calendar: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>',
        prev: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m14.5 6-6 6 6 6"/></svg>',
        next: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9.5 6 6 6-6 6"/></svg>'
    };

    function enhance(input) {
        var min = parse(input.min);
        var max = parse(input.max);
        var today = parse(input.dataset.today) || min || parse(ymd(new Date()));
        var selected = parse(input.value);
        var view = selected || today;           // any day inside the shown month
        var focusDay = selected || today;       // the day holding the roving tabindex
        var baseId = input.id || 'date';
        var popId = baseId + '-calendar';
        var titleId = baseId + '-calendar-title';

        function isDisabled(d) { return (min && d < min && !sameDay(d, min)) || (max && d > max && !sameDay(d, max)); }
        function clampToRange(d) {
            if (min && d < min) return min;
            if (max && d > max) return max;
            return d;
        }

        // ---- Trigger (takes over the input's id so its <label for> keeps working) ----
        var wrap = el('div', 'dp');
        var trigger = el('button', 'dp-trigger');
        trigger.type = 'button';
        trigger.id = baseId;
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', popId);
        if (input.getAttribute('aria-invalid')) trigger.setAttribute('aria-invalid', input.getAttribute('aria-invalid'));
        var triggerText = el('span', 'dp-trigger__text');
        trigger.appendChild(triggerText);
        trigger.insertAdjacentHTML('beforeend', '<span class="dp-trigger__icon">' + ICON.calendar + '</span>');

        input.id = baseId + '-value';
        input.type = 'hidden';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(trigger);
        wrap.appendChild(input);

        // ---- Popover ----
        var pop = el('div', 'dp-pop');
        pop.id = popId;
        pop.hidden = true;
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-modal', 'false');
        pop.setAttribute('aria-labelledby', titleId);

        var head = el('div', 'dp-head');
        var prevBtn = el('button', 'dp-nav');
        prevBtn.type = 'button';
        prevBtn.setAttribute('aria-label', window.conveneTranslate('Previous month'));
        prevBtn.innerHTML = ICON.prev;
        var title = el('h3', 'dp-title');
        title.id = titleId;
        title.setAttribute('aria-live', 'polite');
        var nextBtn = el('button', 'dp-nav');
        nextBtn.type = 'button';
        nextBtn.setAttribute('aria-label', window.conveneTranslate('Next month'));
        nextBtn.innerHTML = ICON.next;
        head.append(prevBtn, title, nextBtn);

        var grid = el('table', 'dp-grid');
        grid.setAttribute('role', 'grid');
        grid.setAttribute('aria-labelledby', titleId);
        var thead = el('thead');
        var headRow = el('tr');
        for (var i = 0; i < 7; i++) {
            var dayIndex = (WEEK_START + i) % 7;
            var weekdayDate = new Date(2024, 0, 7 + dayIndex, 12);
            var day = arabic ? weekdayFormat.format(weekdayDate) : DAY_NAMES[dayIndex];
            var th = el('th', null, arabic ? narrowWeekdayFormat.format(weekdayDate) : day.slice(0, 2));
            th.scope = 'col';
            th.setAttribute('abbr', day);
            headRow.appendChild(th);
        }
        thead.appendChild(headRow);
        var tbody = el('tbody');
        grid.append(thead, tbody);

        var foot = el('div', 'dp-foot');
        var status = el('p', 'dp-status');
        var actions = el('div', 'dp-actions');
        var todayBtn = el('button', 'dp-link', window.conveneTranslate('Today'));
        todayBtn.type = 'button';
        var clearBtn = el('button', 'dp-link', window.conveneTranslate('Clear'));
        clearBtn.type = 'button';
        actions.append(clearBtn, todayBtn);
        foot.append(status, actions);

        pop.append(head, grid, foot);
        wrap.appendChild(pop);

        // ---- Rendering ----
        function renderTrigger() {
            triggerText.textContent = selected ? shortLabel(selected) : window.conveneTranslate('Select a date');
            trigger.classList.toggle('is-empty', !selected);
            trigger.setAttribute('aria-label', window.conveneTranslate('Date: :date. Open calendar', { date: selected ? longLabel(selected) : window.conveneTranslate('not selected') }));
            status.textContent = selected ? window.conveneTranslate('Selected: :date', { date: longLabel(selected) }) : window.conveneTranslate('No date selected');
            clearBtn.disabled = !selected;
            todayBtn.disabled = isDisabled(today);
        }

        function render(direction) {
            var year = view.getFullYear();
            var month = view.getMonth();
            title.textContent = arabic ? monthFormat.format(view) : MONTHS[month] + ' ' + year;

            var first = new Date(year, month, 1, 12);
            var lead = (first.getDay() - WEEK_START + 7) % 7;
            var start = addDays(first, -lead);
            var lastOfPrev = new Date(year, month, 0, 12);
            var firstOfNext = new Date(year, month + 1, 1, 12);
            prevBtn.disabled = !!min && lastOfPrev < min;
            nextBtn.disabled = !!max && firstOfNext > max;

            tbody.textContent = '';
            var cursor = start;
            for (var week = 0; week < 6; week++) {
                var row = el('tr');
                for (var d = 0; d < 7; d++) {
                    var cell = el('td');
                    cell.setAttribute('role', 'gridcell');
                    if (cursor.getMonth() === month) {
                        var btn = el('button', 'dp-day', arabic ? dayFormat.format(cursor.getDate()) : String(cursor.getDate()));
                        btn.type = 'button';
                        btn.dataset.date = ymd(cursor);
                        btn.tabIndex = sameDay(cursor, focusDay) ? 0 : -1;
                        var label = longLabel(cursor);
                        if (sameDay(cursor, today)) { btn.classList.add('is-today'); label += (arabic ? '، ' : ', ') + window.conveneTranslate('today'); }
                        if (sameDay(cursor, selected)) { btn.classList.add('is-selected'); btn.setAttribute('aria-pressed', 'true'); }
                        if (isDisabled(cursor)) { btn.classList.add('is-disabled'); btn.setAttribute('aria-disabled', 'true'); label += (arabic ? '، ' : ', ') + window.conveneTranslate('unavailable'); }
                        btn.setAttribute('aria-label', label);
                        cell.appendChild(btn);
                    }
                    row.appendChild(cell);
                    cursor = addDays(cursor, 1);
                }
                // Skip a trailing week that holds no day of this month.
                if (week < 5 || row.querySelector('.dp-day')) tbody.appendChild(row);
            }

            if (direction) {
                tbody.classList.remove('is-from-prev', 'is-from-next');
                void tbody.offsetWidth;
                tbody.classList.add(direction < 0 ? 'is-from-prev' : 'is-from-next');
            }
        }

        function focusCurrent() {
            var btn = tbody.querySelector('[data-date="' + ymd(focusDay) + '"]');
            if (btn) btn.focus();
        }

        function moveFocus(target) {
            target = clampToRange(target);
            var direction = (target.getFullYear() - view.getFullYear()) * 12 + target.getMonth() - view.getMonth();
            focusDay = target;
            if (direction !== 0) { view = target; render(direction); }
            else tbody.querySelectorAll('.dp-day').forEach(function (b) { b.tabIndex = b.dataset.date === ymd(target) ? 0 : -1; });
            focusCurrent();
        }

        // ---- Open / close ----
        function open() {
            if (!pop.hidden) return;
            view = selected || today;
            focusDay = clampToRange(selected || today);
            render(0);
            pop.hidden = false;
            wrap.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            focusCurrent();
        }
        function close(returnFocus) {
            if (pop.hidden) return;
            pop.hidden = true;
            wrap.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            if (returnFocus) trigger.focus();
        }
        function choose(d) {
            selected = d;
            input.value = d ? ymd(d) : '';
            trigger.removeAttribute('aria-invalid');
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            renderTrigger();
            close(true);
        }

        // ---- Events ----
        trigger.addEventListener('click', function () { pop.hidden ? open() : close(false); });
        trigger.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); open(); }
        });

        prevBtn.addEventListener('click', function () { view = addMonths(new Date(view.getFullYear(), view.getMonth(), 1, 12), -1); focusDay = clampToRange(new Date(view.getFullYear(), view.getMonth(), Math.min(focusDay.getDate(), 28), 12)); render(-1); });
        nextBtn.addEventListener('click', function () { view = addMonths(new Date(view.getFullYear(), view.getMonth(), 1, 12), 1); focusDay = clampToRange(new Date(view.getFullYear(), view.getMonth(), Math.min(focusDay.getDate(), 28), 12)); render(1); });

        tbody.addEventListener('click', function (e) {
            var btn = e.target.closest('.dp-day');
            if (!btn || btn.classList.contains('is-disabled')) return;
            choose(parse(btn.dataset.date));
        });

        tbody.addEventListener('keydown', function (e) {
            var btn = e.target.closest('.dp-day');
            if (!btn) return;
            var current = parse(btn.dataset.date);
            var col = (current.getDay() - WEEK_START + 7) % 7;
            var target = null;
            switch (e.key) {
                case 'ArrowLeft': target = addDays(current, rtl ? 1 : -1); break;
                case 'ArrowRight': target = addDays(current, rtl ? -1 : 1); break;
                case 'ArrowUp': target = addDays(current, -7); break;
                case 'ArrowDown': target = addDays(current, 7); break;
                case 'Home': target = addDays(current, -col); break;
                case 'End': target = addDays(current, 6 - col); break;
                case 'PageUp': target = addMonths(current, e.shiftKey ? -12 : -1); break;
                case 'PageDown': target = addMonths(current, e.shiftKey ? 12 : 1); break;
                case 'Enter':
                case ' ':
                    e.preventDefault();
                    if (!btn.classList.contains('is-disabled')) choose(current);
                    return;
                default: return;
            }
            e.preventDefault();
            moveFocus(target);
        });

        todayBtn.addEventListener('click', function () { if (!isDisabled(today)) choose(today); });
        clearBtn.addEventListener('click', function () { choose(null); });

        pop.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { e.preventDefault(); close(true); }
        });
        document.addEventListener('pointerdown', function (e) {
            if (!pop.hidden && !wrap.contains(e.target)) close(false);
        });
        wrap.addEventListener('focusout', function (e) {
            if (!pop.hidden && e.relatedTarget && !wrap.contains(e.relatedTarget)) close(false);
        });

        renderTrigger();
    }

    document.querySelectorAll('input[type="date"][data-datepicker]').forEach(enhance);
})();
