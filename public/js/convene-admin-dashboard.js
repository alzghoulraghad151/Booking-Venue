(() => {
    const dashboard = document.querySelector('[data-dashboard]');

    if (!dashboard) return;

    const financialLabel = dashboard.dataset.financialLabel;
    const financialNoun = financialLabel.toLowerCase();
    const map = dashboard.querySelector('[data-venue-map]');
    const regions = Array.from(map.querySelectorAll('[data-region]'));
    const figure = map.querySelector('.convene-map-figure');
    const select = map.querySelector('[data-map-select]');
    const summary = map.querySelector('[data-map-summary]');
    const summaryName = summary.querySelector('[data-map-name]');
    const summaryCount = summary.querySelector('[data-map-count]');
    const summaryAmount = summary.querySelector('[data-map-financial]');
    const tooltip = map.querySelector('[data-map-tooltip]');
    const tooltipName = tooltip.querySelector('[data-tooltip-name]');
    const tooltipCount = tooltip.querySelector('[data-tooltip-count]');
    const tooltipAmount = tooltip.querySelector('[data-tooltip-amount]');
    const locale = document.documentElement.lang || 'en';
    const formatter = new Intl.NumberFormat(locale);
    const financialData = JSON.parse(dashboard.querySelector('[data-financial-data]').textContent);
    const rangeSelect = dashboard.querySelector('[data-revenue-range]');
    const financialScopes = dashboard.querySelectorAll('[data-revenue-scope]');
    const currentPeriods = dashboard.querySelectorAll('[data-current-period]');
    const currentDates = dashboard.querySelectorAll('[data-current-dates]');
    const previousDates = dashboard.querySelectorAll('[data-previous-dates]');
    const currentTotal = dashboard.querySelector('[data-financial-current]');
    const previousTotal = dashboard.querySelector('[data-financial-previous]');
    const paidAmount = dashboard.querySelector('[data-payments-paid-amount]');
    const paymentsAmount = dashboard.querySelector('[data-payments-financial]');
    const paymentCounts = dashboard.querySelectorAll('[data-payment-count]');
    const chart = dashboard.querySelector('[data-revenue-chart]');
    const chartTitle = dashboard.querySelector('[data-revenue-chart-title]');
    const groupingNote = dashboard.querySelector('[data-revenue-grouping]');
    const axisLabels = dashboard.querySelectorAll('[data-revenue-axis-tick]');
    const chartDays = dashboard.querySelectorAll('[data-revenue-day]');
    const unassignedTotal = dashboard.querySelector('[data-unassigned-financial]');
    const unassignedAmount = unassignedTotal.querySelector('[data-unassigned-amount]');

    function formatWholeAmount(amount) {
        return formatter.format(Math.ceil(amount / 100) || 0);
    }

    function formatAmount(amount) {
        return formatWholeAmount(amount) + ' ' + window.conveneTranslate('JOD');
    }

    function venueCount(total) {
        return window.conveneTranslate(Number(total) === 1 ? ':count venue' : ':count venues', { count: formatter.format(total) });
    }

    function updateFinancials(name, totals, range) {
        financialScopes.forEach(scope => { scope.textContent = name; });
        currentPeriods.forEach(period => { period.textContent = range.label; });
        currentDates.forEach(dates => { dates.textContent = range.currentDates; });
        previousDates.forEach(dates => { dates.textContent = range.previousDates; });

        currentTotal.textContent = formatWholeAmount(totals.currentTotal);
        previousTotal.textContent = formatWholeAmount(totals.previousTotal);
        summaryAmount.textContent = formatAmount(totals.currentTotal);
        paidAmount.textContent = formatAmount(totals.paidAmount);
        paymentsAmount.textContent = formatAmount(totals.currentTotal);
        paymentCounts.forEach(count => { count.textContent = formatter.format(totals.paymentCounts[count.dataset.paymentCount]); });
        unassignedTotal.hidden = range.unassignedTotal === 0;
        unassignedAmount.textContent = formatAmount(range.unassignedTotal);

        const daily = range.bucketSize === 1;
        chartTitle.textContent = window.conveneTranslate(daily ? 'Daily :label' : ':label by Date', { label: financialLabel });
        groupingNote.hidden = daily;
        chart.setAttribute('aria-label', window.conveneTranslate(daily ? 'Daily :label in JOD, Jordan time' : ':label in JOD by five-day group, Jordan time', { label: daily ? financialNoun : financialLabel }));
        chart.style.setProperty('--revenue-columns', totals.current.length);
        const axisMaximum = totals.axisTicks[0];
        axisLabels.forEach((label, index) => {
            label.textContent = formatAmount(totals.axisTicks[index]);
        });

        chartDays.forEach((element, index) => {
            const current = totals.current[index];
            element.hidden = !current;
            if (!current) return;

            const previous = totals.previous[index];
            const currentAmount = formatAmount(current.amount);
            const previousAmount = previous ? formatAmount(previous.amount) : null;
            const currentBar = element.querySelector('[data-revenue-bar="current"]');
            const previousBar = element.querySelector('[data-revenue-bar="previous"]');

            currentBar.style.setProperty('--bar-height', Math.max(0, current.amount / axisMaximum * 100) + '%');
            previousBar.style.setProperty('--bar-height', Math.max(0, (previous?.amount ?? 0) / axisMaximum * 100) + '%');
            element.querySelector('[data-revenue-day-label]').textContent = current.label;
            element.querySelector('[data-revenue-tooltip="current"]').textContent = current.date + ' · ' + currentAmount;
            element.querySelector('[data-revenue-tooltip="previous"]').textContent = previous ? previous.date + ' · ' + previousAmount : window.conveneTranslate('No matching dates in prior period.');
            element.setAttribute('aria-label', current.date + ', ' + currentAmount + '. ' + (previous ? previous.date + ', ' + previousAmount + '.' : window.conveneTranslate('No matching dates in prior period.')));
        });
    }

    function selectRegion(code) {
        const selected = regions.find(region => region.dataset.region === code);
        const name = selected?.dataset.name ?? window.conveneTranslate('All governorates');
        const range = financialData[rangeSelect.value];

        for (const region of regions) {
            region.setAttribute('aria-pressed', String(region === selected));
            const { name, total, pending, region: regionCode } = region.dataset;
            const amount = range.regions[regionCode].currentTotal;
            region.dataset.hasAmount = String(amount !== 0);
            region.setAttribute('aria-label', name + ', ' + venueCount(total) + ', ' + window.conveneTranslate(':count awaiting review', { count: formatter.format(pending) }) + ', '
                + formatAmount(amount) + ' ' + financialNoun + ' · ' + range.label);
        }

        select.value = selected?.dataset.region ?? '';
        summaryName.textContent = name;

        const counts = selected?.dataset ?? summary.dataset;
        summaryCount.textContent = venueCount(counts.total) + ' · ' + window.conveneTranslate(':count awaiting review', { count: formatter.format(counts.pending) });
        updateFinancials(name, selected ? range.regions[code] : range.overall, range);
    }

    function showTooltip(region, x, y) {
        tooltipName.textContent = region.dataset.name;
        tooltipCount.textContent = venueCount(region.dataset.total);
        const amount = financialData[rangeSelect.value].regions[region.dataset.region].currentTotal;
        tooltipAmount.textContent = formatAmount(amount) + ' ' + financialNoun;
        tooltip.hidden = false;

        const bounds = figure.getBoundingClientRect();
        const left = Math.max(5, Math.min(x - bounds.left + 12, bounds.width - tooltip.offsetWidth - 7));
        const top = Math.max(5, Math.min(y - bounds.top + 12, bounds.height - tooltip.offsetHeight - 7));
        tooltip.style.setProperty('--tip-x', left + 'px');
        tooltip.style.setProperty('--tip-y', top + 'px');
    }

    function hideTooltip() {
        tooltip.hidden = true;
    }

    for (const region of regions) {
        region.addEventListener('pointermove', event => {
            if (event.pointerType !== 'touch') showTooltip(region, event.clientX, event.clientY);
        });
        region.addEventListener('pointerleave', hideTooltip);
        region.addEventListener('focus', () => {
            const bounds = region.getBoundingClientRect();
            showTooltip(region, bounds.left + bounds.width / 2, bounds.top + bounds.height / 2);
        });
        region.addEventListener('blur', hideTooltip);
        function toggleRegion() {
            selectRegion(select.value === region.dataset.region ? '' : region.dataset.region);
            hideTooltip();
        }

        region.addEventListener('click', toggleRegion);
        region.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggleRegion();
            }
        });
    }

    select.addEventListener('change', () => selectRegion(select.value));
    rangeSelect.addEventListener('change', () => selectRegion(select.value));
})();

(() => {
    const table = document.querySelector('[data-recent-bookings-table]');
    if (!table) return;

    const rows = Array.from(table.querySelectorAll('[data-booking-row]'), (row, position) => ({
        row,
        position,
        values: [
            table.dataset.firstColumn === 'text' ? row.cells[0].textContent.trim() : Number(row.cells[0].textContent),
            row.cells[1].textContent.trim(),
            Number(row.dataset.requestedAt),
            row.cells[3].textContent.trim(),
        ],
    }));
    const headers = Array.from(table.tHead.rows[0].cells);
    const reset = table.closest('.convene-dashboard-bookings').querySelector('[data-booking-sort-reset]');
    const collator = new Intl.Collator(document.documentElement.lang || 'en', { sensitivity: 'base', numeric: true });
    const requestedOnColumn = 2;
    let activeColumn = requestedOnColumn;
    let direction = 'descending';

    function sortBookings(column, order) {
        activeColumn = column;
        direction = order;
        const multiplier = order === 'ascending' ? 1 : -1;
        const ordered = [...rows].sort((first, second) => {
            const a = first.values[column];
            const b = second.values[column];
            const compared = typeof a === 'number' ? a - b : collator.compare(a, b);

            return compared * multiplier || first.position - second.position;
        });

        table.tBodies[0].append(...ordered.map(booking => booking.row));
        headers[activeColumn].setAttribute('aria-sort', direction);
        headers.forEach((header, index) => {
            if (index !== activeColumn) header.removeAttribute('aria-sort');
        });
        reset.hidden = activeColumn === requestedOnColumn && direction === 'descending';
    }

    table.querySelectorAll('[data-booking-sort]').forEach(button => {
        button.addEventListener('click', () => {
            const column = Number(button.dataset.bookingSort);
            const order = column === activeColumn && direction === 'ascending' ? 'descending' : 'ascending';
            sortBookings(column, order);
        });
    });

    reset.addEventListener('click', () => {
        sortBookings(requestedOnColumn, 'descending');
        headers[requestedOnColumn].querySelector('button').focus();
    });

    table.tBodies[0].addEventListener('click', event => {
        const row = event.target.closest('[data-booking-row]');
        if (!row || event.target.closest('a') || window.getSelection()?.type === 'Range') return;

        row.querySelector('a').click();
    });
})();
