import { createAnalyticsChart, createLoader, fillTable } from './admin/analytics-chart';
import { money, weight } from './admin/format';

const chartElement = document.querySelector('[data-chart]');
const form = document.querySelector('[data-analytics-filters]');
const errorBox = document.querySelector('[data-filter-error]');
const tableBody = document.querySelector('[data-table-body]');

const chart = createAnalyticsChart(chartElement, {
    series: [
        { key: 'sales', label: 'Sales', color: 'var(--color-navy-500)' },
        { key: 'expired_amount', label: 'Expire payment', color: 'var(--color-comb-500)' },
        { key: 'paid', label: 'Received', color: 'var(--color-emerald-600)' },
    ],
    details: [
        { label: 'Supply weight', value: (bucket) => weight(bucket.weight) },
        { label: 'Expired', value: (bucket) => weight(bucket.expired) },
        { label: 'Total less', value: (bucket) => money(bucket.less) },
    ],
});

function render(analytics) {
    form.range.value = analytics.range;
    form.from.value = analytics.from;
    form.to.value = analytics.to;
    document.querySelector('[data-period]').textContent = analytics.period;

    ['weight', 'expired'].forEach((key) => {
        document.querySelector(`[data-stat="${key}"]`).textContent = weight(analytics.totals[key]);
    });
    ['supply_amount', 'expired_amount', 'less', 'sales', 'paid'].forEach((key) => {
        document.querySelector(`[data-stat="${key}"]`).textContent = money(analytics.totals[key]);
    });
    document.querySelector('[data-stat="remaining"]').textContent = money(analytics.remaining);
    document.querySelector('[data-stat="total_remaining"]').textContent = money(analytics.total_remaining);

    fillTable(tableBody, analytics.buckets, [
        (bucket) => weight(bucket.weight),
        (bucket) => money(bucket.supply_amount),
        (bucket) => weight(bucket.expired),
        (bucket) => money(bucket.expired_amount),
        (bucket) => money(bucket.less),
        (bucket) => money(bucket.sales),
        (bucket) => money(bucket.paid),
    ]);
    chart.render(analytics);
}

const load = createLoader(chartElement, render);

async function apply(params) {
    errorBox.classList.add('hidden');

    try {
        await load(`${form.action}?${new URLSearchParams(params)}`);
    } catch (error) {
        const errors = error.data?.errors;
        errorBox.textContent = errors ? Object.values(errors)[0][0] : 'Could not load analytics. Please try again.';
        errorBox.classList.remove('hidden');
    }
}

// A preset ignores the dates, the server sends back the dates it covers
form.range.addEventListener('change', () => {
    if (form.range.value === 'custom') {
        form.from.focus();
        return;
    }
    apply({ range: form.range.value });
});

// Picking a date switches to date wise once both ends are set
[form.from, form.to].forEach((input) => input.addEventListener('change', () => {
    form.range.value = 'custom';
    if (form.from.value && form.to.value) apply({ from: form.from.value, to: form.to.value });
}));

form.addEventListener('submit', (event) => {
    event.preventDefault();
    if (form.from.value && form.to.value) apply({ from: form.from.value, to: form.to.value });
});

render(JSON.parse(document.querySelector('[data-analytics]').textContent));
